<?php

namespace App;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Media
{
    private function checkMount(): void
    {
        abort_unless(!is_link('/media/.wrenderr') &&
            @file_get_contents('/media/.wrenderr') === getenv('WRENDERR_INSTANCE').':media',503);
    }

    public function index()
    {
        $items = DB::table('media')->where('removed',false)->orderByDesc('created')->paginate(24);
        $used = DB::table('entry_media')->whereIn('token',$items->pluck('token'))->pluck('token')->all();
        return view('media', compact('items','used') + ['prefs'=>Appearance::settings(),'title'=>'Media']);
    }

    public function upload(Request $request)
    {
        $this->checkMount();
        $input = $request->validate([
            'image'=>'required|file|image|mimes:jpg,jpeg,png,webp,gif|max:5120|dimensions:max_width=8192,max_height=8192',
            'alt'=>'required|string|max:200',
        ]);
        $file = $input['image'];
        $data = [
            'token'=>bin2hex(random_bytes(16)), 'name'=>mb_substr($file->getClientOriginalName(),0,200),
            'mime'=>$file->getMimeType(), 'alt'=>$input['alt'], 'bytes'=>$file->getSize(), 'created'=>time(),
        ];
        abort_unless(in_array($data['mime'], FileStore::IMAGES,true),422);
        $file->move('/media',$data['token']);
        DB::table('media')->insert($data);
        return $request->expectsJson() ? response()->json($data,201) : redirect('/admin/media')->with('notice','Image uploaded.');
    }

    public function edit(Request $request, string $token)
    {
        $values = $request->validate(['name'=>'required|string|max:200','alt'=>'required|string|max:200']);
        DB::table('media')->where(['token'=>$token,'removed'=>false])->update($values);
        return redirect('/admin/media')->with('notice','Media details saved.');
    }

    public function remove(string $token)
    {
        DB::transaction(function () use ($token) {
            if (DB::table('entry_media')->where('token',$token)->exists()) {
                throw ValidationException::withMessages(['image'=>'Remove this image from its entries first.']);
            }
            DB::table('media')->where('token',$token)->update(['removed'=>true]);
        });
        return redirect('/admin/media')->with('notice','Image removed from the library.');
    }

    public function image(string $token)
    {
        $this->checkMount();
        $image = DB::table('media')->where(['token'=>$token,'removed'=>false])->first();
        $path = '/media/'.$token;
        abort_unless($image && preg_match('/^[a-f0-9]{32}$/D',$token) && is_file($path)
            && !is_link($path) && in_array($image->mime,FileStore::IMAGES,true)
            && mime_content_type($path)===$image->mime,404);
        return response()->file($path,['Content-Type'=>$image->mime,'Content-Security-Policy'=>"sandbox; default-src 'none'"]);
    }
}
