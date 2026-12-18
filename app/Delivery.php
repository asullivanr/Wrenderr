<?php

namespace App;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\HeaderUtils;

final class Delivery
{
    private function allowed(object $item, array $prefs): bool
    {
        if ($item->pending || $item->missing || $item->trashed ||
            !in_array($item->visibility,['unlisted','password'],true) ||
            ($item->expires !== null && $item->expires <= time()) ||
            ($item->cap !== null && $item->downloads >= $item->cap)) {
            return false;
        }
        $mode = $prefs['maintenance'] ? 'maintenance' : ($prefs['mode']==='coming-soon' ? 'soon' : null);
        return !$mode || !$prefs['disable_'.$mode] || in_array($item->override,[$mode,'both'],true);
    }

    public function cards(array $codes): array
    {
        if (!$codes || !FileStore::ready()) {
            return [];
        }
        $prefs = Appearance::settings();
        $cards = [];
        foreach (array_chunk(array_unique($codes), 400) as $batch) {
            $items = DB::table('shares')->where('kind', 'file')
                ->where(fn ($q) => $q->whereIn('code', $batch)->orWhereIn('alias', $batch))->get();
            foreach ($items as $item) {
                if (!$this->allowed($item, $prefs)) {
                    continue;
                }
                $label = $item->visibility === 'password'
                    ? 'Unlock password-protected file'
                    : 'View file · '.$item->name.' · '.number_format($item->bytes).' bytes';
                $cards[$item->code] = $label;
                if ($item->alias !== null) {
                    $cards[$item->alias] = $label;
                }
            }
        }
        return $cards;
    }

    private function granted(Request $request, object $item): bool
    {
        return $item->visibility==='unlisted' || ($item->password_hash &&
            $request->session()->get("grant.$item->id") === hash('sha256',$item->password_hash));
    }

    private function resolve(string $code, ?int $member, array $prefs): array
    {
        $root = DB::table('shares')->where('code',$code)->orWhere('alias',$code)->first();
        abort_unless($root && $this->allowed($root,$prefs) && FileStore::ready(),404);
        if ($member === null) {
            return [$root];
        }
        abort_unless($root->kind==='collection' && DB::table('members')
            ->where(['collection'=>$root->id,'file'=>$member])->exists(),404);
        $file = DB::table('shares')->find($member);
        abort_unless($file && $file->kind==='file' && $this->allowed($file,$prefs),404);
        return [$root,$file];
    }

    public function handle(Request $request, string $action, string $code, ?int $member = null)
    {
        $prefs = Appearance::settings();
        $chain = $this->resolve($code,$member,$prefs);
        $item = end($chain);
        $suffix = $code.($member === null ? '' : "/$member");
        $limited = collect($chain)->contains(fn ($entry)=>$entry->cap !== null);
        $single = collect($chain)->contains(fn ($entry)=>$entry->cap === 1);
        $preview = !$limited && in_array($item->mime,FileStore::IMAGES,true);
        abort_if(($action !== 'f' && $item->kind!=='file')
            || ($action==='preview' && !$preview) || ($action==='raw' && $single)
            || ($action==='d' && $single && !$request->isMethod('post')),404);
        foreach ($chain as $entry) {
            if ($this->granted($request,$entry)) {
                continue;
            }
            abort_unless($action==='f',404);
            $error = false;
            if ($request->isMethod('post')) {
                $key = 'share-unlock:'.$entry->id;
                abort_if(RateLimiter::tooManyAttempts($key,10),429);
                $password = $request->post('password');
                if (is_string($password) && strlen($password)<=72 && !str_contains($password,"\0")
                    && $entry->password_hash && Hash::check($password,$entry->password_hash)) {
                    RateLimiter::clear($key);
                    $request->session()->put("grant.$entry->id",hash('sha256',$entry->password_hash));
                    return redirect("/f/$suffix");
                }
                RateLimiter::hit($key,300);
                $error = true;
            }
            return response()->view('share',['locked'=>true,'suffix'=>$suffix,'error'=>$error,'prefs'=>$prefs],$error ? 403 : 200);
        }

        if ($action==='f') {
            if ($item->kind==='file' && $item->delivery==='download' && !$limited) {
                return redirect("/d/$suffix");
            }
            $children = $item->kind==='collection'
                ? DB::table('shares')->join('members','members.file','=','shares.id')
                    ->where('members.collection',$item->id)->orderBy('name')->get(['shares.*'])
                    ->filter(fn ($entry)=>$this->allowed($entry,$prefs))
                    ->map(fn ($entry)=>['id'=>$entry->id,'label'=>$this->granted($request,$entry) ? $entry->name : 'Password-protected file'])
                : [];
            return view('share',compact('suffix','item','children','preview','single','prefs')+['locked'=>false]);
        }

        $stream = FileStore::open($item);
        // Serialize the final authorization and both quota claims. Never hold
        // SQLite's writer lock while hashing or streaming a large file.
        DB::transaction(function () use ($request,$action,$code,$member,$chain) {
            $fresh = $this->resolve($code,$member,Appearance::settings());
            foreach ($fresh as $index=>$entry) {
                abort_unless($entry->id===$chain[$index]->id && $this->granted($request,$entry)
                    && $entry->cap===$chain[$index]->cap && $entry->digest===$chain[$index]->digest,404);
                if (!$request->isMethod('head') && $action!=='preview') {
                    DB::table('shares')->where('id',$entry->id)->increment('downloads');
                }
            }
            if (!$request->isMethod('head') && $action!=='preview') {
                Activity::count('downloads',end($fresh)->bytes);
                Activity::record('File downloaded');
            }
        });
        return self::stream($item,$stream,$action);
    }

    public static function stream(object $item, $stream, string $action)
    {
        $image = in_array($item->mime,FileStore::IMAGES,true);
        abort_if($action==='preview' && !$image,404);
        $inline = $action!=='d';
        $disposition = HeaderUtils::makeDisposition($inline ? 'inline':'attachment',$item->name,'download');
        return response()->stream(function () use ($stream) {
            fpassthru($stream);
            fclose($stream);
        },200,[
            'Content-Type'=>$inline ? ($image ? $item->mime : 'text/plain; charset=UTF-8') : 'application/octet-stream',
            'Content-Disposition'=>$disposition,
            'Content-Security-Policy'=>"sandbox; default-src 'none'",
            'Content-Length'=>$item->bytes,
            'Cache-Control'=>'private, no-store',
        ]);
    }
}

