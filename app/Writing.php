<?php

namespace App;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class Writing
{
    public const STATES = ['draft'=>'Draft','published'=>'Published','unlisted'=>'Unlisted','password'=>'Password protected'];
    private const PREVIEW = '/admin/media/';

    public static function url(object $entry): string
    {
        return ($entry->kind==='post' ? '/blog/' : '/pages/').$entry->slug;
    }

    private function entry(int $id): object
    {
        $entry = DB::table('entries')->where('status','!=','deleted')->find($id);
        abort_unless($entry,404);
        return $entry;
    }

    public function index(Request $request)
    {
        $query = DB::table('entries')->where('status','!=','deleted');
        foreach (['kind','status'] as $key) {
            if ($request->filled($key)) {
                $query->where($key,$request->string($key)->toString());
            }
        }
        if ($request->filled('category')) {
            $category = $request->string('category')->toString();
            $query->where(fn ($q)=>$q->where('category',$category)
                ->orWhereRaw("instr(category, ?) = 1",[$category.' / ']));
        }
        if ($request->filled('tag')) {
            $query->whereRaw("instr(', ' || tags || ', ', ?) > 0",[', '.$request->string('tag')->toString().', ']);
        }
        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';
            $query->where(fn ($q)=>$q->where('title','like',$term)->orWhere('slug','like',$term)->orWhere('tags','like',$term));
        }
        $entries = $query->orderByDesc('updated')->orderByDesc('id')->paginate(20)->withQueryString();
        $terms = DB::table('entries')->where('status','!=','deleted')->get(['category','tags']);
        $tags = $terms->flatMap(fn ($entry)=>explode(', ', $entry->tags ?? ''))->filter(fn ($value)=>$value !== '')->unique()->sort();
        $categories = $terms->flatMap(function ($entry) {
            $parts = explode(' / ', $entry->category ?? '');
            $paths = [];
            while ($parts) {
                $paths[] = implode(' / ', $parts);
                array_pop($parts);
            }
            return $paths;
        })->filter(fn ($value)=>$value !== '')->unique()->sort();
        return view('writing',compact('entries','categories','tags')+['title'=>'Writing','prefs'=>Appearance::settings()]);
    }

    public function edit(Request $request, ?int $id = null)
    {
        $entry = $id ? $this->entry($id) : null;
        $kind = $entry->kind ?? ($request->query('kind')==='page' ? 'page':'post');
        $title = ($entry ? 'Edit ':'New ').$kind;
        $images = DB::table('media')->where('removed',false)->orderByDesc('created')->get(['token','name','alt']);
        return view('editor',compact('entry','kind','title','images')+['prefs'=>Appearance::settings()]);
    }

    private function source(string $markdown): string
    {
        if (strlen($markdown)>1048576 || !mb_check_encoding($markdown,'UTF-8') || str_contains($markdown,"\0")) {
            throw ValidationException::withMessages(['markdown'=>'Use UTF-8 Markdown up to 1 MiB without null characters.']);
        }
        return str_replace(["\r\n","\r"],"\n",$markdown);
    }

    public function preview(Request $request)
    {
        $input = $request->validate(['markdown'=>'nullable|string']);
        return response()->json(['html'=>Markdown::render($this->source($input['markdown'] ?? ''),self::PREVIEW)['html']]);
    }

    public function import(Request $request)
    {
        $request->validate(['kind'=>'required|in:post,page','document'=>'required|file|extensions:md,markdown|max:1024']);
        $file = $request->file('document');
        $source = $this->source(preg_replace('/^\xEF\xBB\xBF/', '', $file->get()));
        preg_match('/^#\s+(.+)$/m',$source,$heading);
        $title = mb_substr(trim($heading[1] ?? pathinfo($file->getClientOriginalName(),PATHINFO_FILENAME)),0,180) ?: 'Imported draft';
        $id = $this->persist([
            'kind'=>$request->post('kind'),'title'=>$title,'slug'=>$this->slug($title),
            'markdown'=>$source,'status'=>'draft','password_hash'=>null,
        ],null,true);
        return redirect("/admin/writing/$id")->with('notice','Imported as a new draft.');
    }

    public function export(int $id)
    {
        $entry = $this->entry($id);
        return response($entry->markdown,200,[
            'Content-Type'=>'text/markdown; charset=UTF-8',
            'Content-Disposition'=>'attachment; filename="'.$entry->slug.'.md"',
        ]);
    }

    private function slug(string $title): string
    {
        $slug = preg_replace('/[^a-z0-9]+/','-',Str::slug($title));
        return trim(substr($slug,0,120),'-') ?: 'entry-'.bin2hex(random_bytes(4));
    }

    public function save(Request $request, ?int $id = null)
    {
        $entry = $id ? $this->entry($id) : null;
        $data = $request->validate([
            'kind'=>'required|in:post,page','title'=>'required|string|max:180',
            'slug'=>['nullable','string','max:140','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D'],
            'markdown'=>'nullable|string','status'=>'required|in:draft,published,unlisted,password',
            'excerpt'=>'nullable|string|max:600','category'=>'nullable|string|max:120','tags'=>'nullable|string|max:250',
            'cover'=>['nullable','string','regex:/^[a-f0-9]{32}$/D'],
            'navigation'=>'sometimes|boolean','featured'=>'sometimes|boolean',
            'password'=>'nullable|string|min:8',
        ]);
        if ($entry && ($entry->revision!==$request->integer('revision') || $entry->kind!==$data['kind'])) {
            abort(409,'This entry has changed. Open the latest version before saving.');
        }
        $data['slug'] = $data['slug'] ?? $this->slug($data['title']);
        $data['markdown'] = $this->source($data['markdown'] ?? '');
        $data['navigation'] = $data['kind']==='page' && $request->boolean('navigation');
        $data['featured'] = $data['kind']==='post' && $request->boolean('featured');
        $data['tags'] = implode(', ',array_unique(array_filter(array_map('trim',explode(',',$data['tags'] ?? '')),'strlen')));
        $path = array_filter(array_map('trim',explode('/',$data['category'] ?? '')),'strlen');
        $data['category'] = $path ? implode(' / ', $path) : null;
        $data['password_hash'] = null;
        if ($data['status']==='password') {
            $password = $data['password'] ?? '';
            if ((!$password && !$entry?->password_hash) || strlen($password)>72 || str_contains($password,"\0")) {
                throw ValidationException::withMessages(['password'=>'Provide a separate password of 8 characters or more, up to 72 bytes.']);
            }
            $data['password_hash'] = $password ? Hash::make($password) : $entry->password_hash;
        }
        unset($data['password']);
        $id = $this->persist($data,$entry);
        return redirect("/admin/writing/$id")->with('notice','Saved.');
    }

    private function persist(array $data, ?object $entry, bool $import = false): int
    {
        $refs = Markdown::render($data['markdown'],self::PREVIEW)['tokens'];
        if (!empty($data['cover'])) {
            $refs[] = $data['cover'];
        }
        return DB::transaction(function () use ($data,$entry,$import,$refs) {
            $base = $data['slug'];
            $n = 1;
            while ($owner = DB::table('entry_slugs')->where(['kind'=>$data['kind'],'slug'=>$data['slug']])->value('entry_id')) {
                if ($owner===$entry?->id) {
                    break;
                }
                if (!$import) {
                    throw ValidationException::withMessages(['slug'=>'That address belongs to another entry or its redirect.']);
                }
                $data['slug'] = $base.'-'.(++$n);
            }
            $data['updated'] = time();
            if ($data['status']!=='draft' && !$entry?->published) {
                $data['published'] = time();
            }
            if ($entry) {
                $id = $entry->id;
                $data['revision'] = $entry->revision+1;
                abort_unless(DB::table('entries')->where(['id'=>$id,'revision'=>$entry->revision])->update($data),409);
            } else {
                $id = DB::table('entries')->insertGetId($data);
            }
            if (!$owner) {
                DB::table('entry_slugs')->insert(['kind'=>$data['kind'],'slug'=>$data['slug'],'entry_id'=>$id]);
            }
            DB::table('entry_media')->where('entry_id',$id)->delete();
            $tokens = array_unique($refs);
            $available = DB::table('media')->whereIn('token',$tokens)->where('removed',false)->pluck('token');
            if (!$import && count($tokens)!==$available->count()) {
                throw ValidationException::withMessages(['markdown'=>'A referenced media item is unavailable. Reinsert it from Media.']);
            }
            foreach ($available as $token) {
                DB::table('entry_media')->insert(['entry_id'=>$id,'token'=>$token]);
            }
            Activity::record(ucfirst($data['kind']).($entry ? ' edited':' created'));
            return $id;
        });
    }

    public function trash(Request $request, int $id)
    {
        abort_unless(DB::table('entries')->where(['id'=>$id,'revision'=>$request->integer('revision')])
            ->update(['status'=>'deleted','revision'=>DB::raw('revision + 1')]),409);
        Activity::record('Writing moved to recycle bin');
        return redirect('/admin/writing')->with('notice','Moved to trash.');
    }
}

