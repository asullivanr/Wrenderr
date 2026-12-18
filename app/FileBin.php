<?php

namespace App;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class FileBin
{
    public static function size(int $bytes): string
    {
        $units = ['B','KiB','MiB','GiB','TiB'];
        $index = 0;
        while ($bytes >= 1024 && $index < count($units) - 1) {
            $bytes /= 1024;
            $index++;
        }
        return round($bytes, 1).' '.$units[$index];
    }

    public static function status(object $item): string
    {
        return match (true) {
            (bool)$item->missing => 'Missing',
            (bool)$item->pending => 'Pending review',
            $item->expires !== null && $item->expires <= time() => 'Expired',
            $item->cap !== null && $item->downloads >= $item->cap => 'Exhausted',
            default => ucfirst($item->visibility),
        };
    }

    public const DURATIONS = [0=>'Never',10=>'10 minutes',60=>'1 hour',1440=>'24 hours',10080=>'7 days',43200=>'30 days'];

    private function page(string $view, string $title, array $data)
    {
        return view($view, $data + ['title'=>$title, 'prefs'=>Appearance::settings()]);
    }

    public function index(Request $request)
    {
        $query = DB::table('shares')->where('trashed',false);
        $filter = $request->string('filter')->toString();
        match ($filter) {
            'pending' => $query->where('pending',true),
            'missing' => $query->where('missing',true),
            'collections' => $query->where('kind','collection'),
            'expired' => $query->where('expires','<=',time()),
            'exhausted' => $query->whereColumn('downloads','>=','cap'),
            'private','unlisted','password','disabled' => $query->where('visibility',$filter),
            default => null,
        };
        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';
            $query->where(function ($q) use ($term) {
                foreach (['name','path','tags','alias','description','notes'] as $field) {
                    $q->orWhere($field,'like',$term);
                }
            });
        }
        $sort = $request->input('sort');
        if (in_array($sort,['bytes','name','downloads','path'],true)) {
            $query->orderBy($sort, in_array($sort,['bytes','downloads']) ? 'desc' : 'asc');
        }
        return $this->page('files','File-bin', [
            'items'=>$query->orderByDesc('id')->paginate(30)->withQueryString(),
            'settings'=>DB::table('installation')->find(1,['scan_minutes','expiry_minutes','scan_failed','scanned_at']),
            'bytes'=>DB::table('shares')->where('missing',false)->sum('bytes'),
            'pending'=>DB::table('shares')->where('pending',true)->where('trashed',false)->count(),
        ]);
    }

    private function item(int $id)
    {
        $item = DB::table('shares')->where('trashed',false)->find($id);
        abort_unless($item,404);
        return $item;
    }

    public function edit(int $id)
    {
        $item = $this->item($id);
        return $this->page('file-edit','Edit '.$item->kind, [
            'item'=>$item,
            'files'=>$item->kind === 'collection'
                ? DB::table('shares')->where(['kind'=>'file','trashed'=>false,'pending'=>false])->orderBy('path')->get(['id','path'])
                : [],
            'members'=>DB::table('members')->where('collection',$id)->pluck('file')->all(),
        ]);
    }

    private function defaults(): array
    {
        $minutes = DB::table('installation')->where('id',1)->value('expiry_minutes');
        return ['code'=>bin2hex(random_bytes(10)), 'expires'=>$minutes ? time()+$minutes*60 : null];
    }

    public function upload(Request $request)
    {
        $input = $request->validate([
            'files'=>'required|array|min:1|max:20','files.*'=>'required|file|max:1048576',
            'folder'=>'nullable|string|max:512', 'delivery'=>'required|in:details,preview,download',
        ]);
        $ids = FileStore::locked(function () use ($input) {
            $ids = [];
            foreach ($input['files'] as $file) {
                $meta = FileStore::upload($file, $input['folder'] ?? null);
                $ids[] = DB::table('shares')->insertGetId($this->defaults()+$meta+['delivery'=>$input['delivery']]);
            }
            return $ids;
        });
        if ($request->expectsJson()) {
            return response()->json(['ids'=>$ids],201);
        }
        return redirect('/admin/files')->with('notice', count($ids).' uploaded privately.');
    }

    public function collection(Request $request)
    {
        $data = $request->validate(['name'=>'required|string|max:180']);
        $id = DB::table('shares')->insertGetId($this->defaults()+['kind'=>'collection','name'=>$data['name']]);
        return redirect("/admin/files/$id");
    }

    private function expiry(Request $request): array
    {
        $option = $request->validate([
            'duration'=>['required',Rule::in([...array_keys(self::DURATIONS),'custom','keep'])],
            'until'=>'nullable|required_if:duration,custom|date_format:Y-m-d\TH:i',
        ])['duration'];
        return match ((string)$option) {
            'keep'=>[],
            'custom'=>['expires'=>strtotime($request->input('until'))],
            '0'=>['expires'=>null],
            default=>['expires'=>time()+(int)$option*60],
        };
    }

    public function update(Request $request, int $id)
    {
        $item = $this->item($id);
        $input = $request->validate([
            'name'=>'required|string|max:255','folder'=>'nullable|string|max:512',
            'alias'=>['nullable','string','regex:/^[a-zA-Z][a-zA-Z0-9_-]{0,63}$/D','not_regex:/^[a-f0-9]{20}$/D',Rule::unique('shares')->ignore($id)],
            'visibility'=>'required|in:private,unlisted,password,disabled',
            'password'=>['nullable','string','min:8',function ($attribute,$value,$fail) {
                if (!is_string($value) || strlen($value)>72 || str_contains($value,"\0")) {
                    $fail('Use a password of at most 72 bytes without null characters.');
                }
            }],
            'delivery'=>'required|in:details,preview,download',
            'cap'=>'nullable|integer|min:1|max:2147483647',
            'description'=>'nullable|string|max:2000','notes'=>'nullable|string|max:4000','tags'=>'nullable|string|max:255',
            'override'=>'required|in:inherit,soon,maintenance,both',
            'members'=>'sometimes|array','members.*'=>['integer','distinct',Rule::exists('shares','id')->where('kind','file')->where('pending',0)->where('trashed',0)],
        ]);
        $data = $this->expiry($request)+$request->only(['name','alias','visibility','delivery','cap','description','notes','tags','override']);
        $data['password_hash'] = null;
        if ($data['visibility']==='password') {
            $data['password_hash'] = $request->filled('password') ? Hash::make($input['password']) : $item->password_hash;
            if (!$data['password_hash']) {
                throw ValidationException::withMessages(['password'=>'Set a separate share password.']);
            }
        }
        FileStore::locked(function () use ($id,$item,$input,$data) {
            $current = $this->item($id);
            abort_if($current->pending || $current->missing || $current->digest !== $item->digest,409);
            if ($item->kind==='file') {
                $data = FileStore::relocate($current,$input['folder'] ?? null,$data['name'])+$data;
            }
            DB::transaction(function () use ($item,$id,$data,$input) {
                DB::table('shares')->where('id',$id)->update($data);
                if ($item->kind==='collection') {
                    DB::table('members')->where('collection',$id)->delete();
                    foreach ($input['members'] ?? [] as $file) {
                        DB::table('members')->insert(['collection'=>$id,'file'=>$file]);
                    }
                }
            });
        });
        return redirect("/admin/files/$id")->with('notice','Saved.');
    }

    public function approve(int $id)
    {
        FileStore::locked(function () use ($id) {
            $item = $this->item($id);
            abort_unless($item->pending && !$item->missing,404);
            fclose(FileStore::open($item));
            DB::table('shares')->where('id',$id)->update(['pending'=>false,'visibility'=>'private']);
        });
        return redirect("/admin/files/$id")->with('notice','Reviewed. This file is still private.');
    }

    public function replace(Request $request, int $id)
    {
        $request->validate(['replacement'=>'required|file|max:1048576']);
        FileStore::locked(function () use ($request,$id) {
            $item = $this->item($id);
            abort_unless($item->kind==='file' && !$item->pending && !$item->missing,404);
            $data = FileStore::upload($request->file('replacement'),null,$item);
            DB::table('shares')->where('id',$id)->update($data);
        });
        return redirect("/admin/files/$id")->with('notice','Contents replaced. Links and counters were preserved.');
    }

    public function bulk(Request $request)
    {
        $input = $request->validate(['ids'=>'required|array|min:1','ids.*'=>'integer','action'=>'required|in:trash,expire']);
        $data = $input['action']==='trash' ? ['trashed'=>true,'visibility'=>'disabled'] : $this->expiry($request);
        if ($data) {
            FileStore::locked(fn () => DB::table('shares')->where('trashed',false)->whereIn('id',$input['ids'])->update($data));
            Activity::record($input['action']==='trash' ? 'Shares moved to recycle bin':'Share expiry changed');
        }
        return redirect('/admin/files')->with('notice','Selection updated.');
    }

    public function settings(Request $request)
    {
        $data = $request->validate(['scan_minutes'=>'required|integer|min:1|max:1440',
            'expiry_minutes'=>['required', Rule::in(array_keys(self::DURATIONS))]]);
        DB::table('installation')->where('id',1)->update($data);
        return redirect('/admin/files')->with('notice','Defaults updated.');
    }

    public function scan()
    {
        return redirect('/admin/files')->with('notice',FileStore::scan() ? 'Scan complete.' : 'Scan paused. Check the files mount.');
    }

    public function read(int $id, string $action)
    {
        $item = $this->item($id);
        abort_if($item->missing || $item->kind!=='file',404);
        return Delivery::stream($item,FileStore::open($item),$action);
    }
}
