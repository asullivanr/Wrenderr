<?php

namespace App;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class RecycleBin
{
    public const TYPES = ['post'=>'Posts','page'=>'Pages','file'=>'Files','collection'=>'Collections','media'=>'Media'];

    private function items(?string $type)
    {
        $query = DB::table('entries')->where('status','deleted')->selectRaw('kind, cast(id as text) as ref, title as label')
            ->unionAll(DB::table('shares')->where('trashed',true)->selectRaw('kind, cast(id as text), coalesce(path,name)'))
            ->unionAll(DB::table('media')->where('removed',true)->selectRaw("'media', token, name"));
        return DB::query()->fromSub($query,'bin')->when($type,fn ($q)=>$q->where('kind',$type))
            ->orderBy('kind')->orderBy('label')->orderBy('ref');
    }

    public function index(Request $request)
    {
        $type = $request->query('type');
        abort_if($type!==null && (!is_string($type) || !isset(self::TYPES[$type])),404);
        $items = $this->items($type)->paginate(30)->withQueryString();
        return view('bin',compact('items','type')+['title'=>'Recycle bin','prefs'=>Appearance::settings()]);
    }

    public function change(Request $request)
    {
        $input = $request->validate(['action'=>'required|in:restore,delete','confirm'=>'required_if:action,delete|accepted_if:action,delete',
            'items'=>'required|array|min:1|max:30','items.*'=>['required','string','distinct','regex:/^(?:(?:post|page|file|collection):[1-9]\d*|media:[a-f0-9]{32})$/D']]);
        $delete = $input['action']==='delete';
        // Commit each selection separately so a storage conflict cannot roll back
        // database rows for files already removed from disk.
        FileStore::locked(function () use ($input,$delete) {
            foreach ($input['items'] as $value) {
                [$kind,$id] = explode(':',$value);
                DB::transaction(fn ()=>$this->changeOne($kind,$id,$delete));
            }
        });
        return redirect('/admin/bin')->with('notice',$delete ? 'Permanently deleted.':'Restored.');
    }

    private function changeOne(string $kind,string $id,bool $delete): void
    {
        $path = null;
        if ($kind==='media') {
            $query = DB::table('media')->where(['removed'=>true,'token'=>$id]);
            abort_unless($query->exists() && !DB::table('entry_media')->where('token',$id)->exists(),409);
            $path = BackupArchive::target('media/'.$id);
            abort_if(is_file($path) && filesize($path)!==$query->value('bytes'),409);
            abort_unless($delete || is_file($path),409);
            $restore = ['removed'=>false];
        } elseif ($kind==='post' || $kind==='page') {
            $query = DB::table('entries')->where(['status'=>'deleted','id'=>$id,'kind'=>$kind]);
            abort_unless($query->exists(),409);
            if ($delete) {
                DB::table('entry_media')->where('entry_id',$id)->delete();
                DB::table('entry_slugs')->where('entry_id',$id)->delete();
            }
            $restore = ['status'=>'draft','revision'=>DB::raw('revision + 1'),'updated'=>time(),'password_hash'=>null];
        } else {
            $query = DB::table('shares')->where(['trashed'=>true,'id'=>$id,'kind'=>$kind]);
            $item = $query->first();
            abort_unless($item,409);
            if ($kind==='file' && $delete) {
                $path = BackupArchive::target('files/'.$item->path);
                abort_if(is_file($path) && !hash_equals($item->digest,hash_file('sha256',$path)),409);
            }
            if ($delete) {
                DB::table('members')->where('collection',$id)->orWhere('file',$id)->delete();
            }
            $restore = ['trashed'=>false,'visibility'=>'private','password_hash'=>null];
        }
        Activity::record(ucfirst($kind).($delete ? ' permanently deleted':' restored'));
        if ($delete) {
            $query->delete();
            if ($path && is_file($path)) {
                abort_unless(unlink($path),503);
            }
        } else {
            $query->update($restore);
        }
    }
}
