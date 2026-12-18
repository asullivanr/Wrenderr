<?php

namespace App;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

final class Publication
{
    public function read(Request $request, string $section, string $slug, ?string $token = null)
    {
        $prefs = Appearance::settings();
        if ($prefs['maintenance']) {
            abort_if($token,404);
            return app(Homepage::class)->show();
        }
        abort_if($prefs['mode']==='coming-soon',404);
        $kind = $section==='blog' ? 'post':'page';
        $id = DB::table('entry_slugs')->where(compact('kind','slug'))->value('entry_id');
        $entry = DB::table('entries')->find($id);
        abort_unless($entry && in_array($entry->status,['published','unlisted','password'],true),404);
        $url = Writing::url($entry);
        if ($slug!==$entry->slug) {
            abort_unless($entry->status==='published' && !$token && !$request->isMethod('post'),404);
            return redirect($url,302);
        }

        if ($entry->status==='password') {
            abort_unless($entry->password_hash,404);
            $grant = hash('sha256',$entry->password_hash);
            if ($request->session()->get("entry.$id")!==$grant) {
                abort_if($token,404);
                $error = false;
                if ($request->isMethod('post')) {
                    $key = 'entry-password:'.$id;
                    abort_if(RateLimiter::tooManyAttempts($key,10),429);
                    $password = $request->post('password');
                    if (is_string($password) && strlen($password)<=72 && !str_contains($password,"\0")
                        && Hash::check($password,$entry->password_hash)) {
                        RateLimiter::clear($key);
                        $request->session()->put("entry.$id",$grant);
                        return redirect($url);
                    }
                    RateLimiter::hit($key,300);
                    $error = true;
                }
                return response()->view('article',compact('prefs','url','error')+['title'=>'Protected entry'], $error ? 403 : 200);
            }
        }

        if ($token) {
            abort_unless(DB::table('entry_media')->where(['entry_id'=>$id,'token'=>$token])->exists(),404);
            return app(Media::class)->image($token);
        }
        $html = Markdown::render($entry->markdown,$url.'/media/')['html'];
        $response = response()->view('article',compact('prefs','entry','url','html')+['title'=>$entry->title])
            ->header('X-Robots-Tag',$entry->status==='published' ? 'all':'noindex, nofollow');
        if ($request->isMethod('get')) {
            Activity::count($kind);
        }
        return $response;
    }
}
