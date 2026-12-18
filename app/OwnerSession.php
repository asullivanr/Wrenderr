<?php

namespace App;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class OwnerSession
{
    public static function purge(): void
    {
        DB::table('owner_sessions')
            ->where('seen', '<=', time() - config('session.idle') * 60)
            ->orWhere('started', '<=', time() - config('session.lifetime') * 60)
            ->delete();
    }

    public static function digest(Request $request): string
    {
        return hash('sha256', $request->session()->getId());
    }

    public function handle(Request $request, Closure $next)
    {
        abort_unless(DB::table('installation')->find(1)->password_hash, 404);

        $id = DB::transaction(function () use ($request) {
            self::purge();
            $session = DB::table('owner_sessions')->where('digest', self::digest($request));
            $id = $session->value('id');
            if ($id) {
                $session->update(['seen' => time()]);
            }
            return $id;
        });
        if (!$id) {
            return redirect('/admin/login');
        }
        $request->attributes->set('ownerSession', $id);
        $response = $next($request);
        if ($request->isMethod('post') && $response->getStatusCode()<400) {
            $event = match ($request->route()->getActionName()) {
                Appearance::class.'@save'=>'Appearance saved',
                Media::class.'@upload'=>'Image uploaded',
                Media::class.'@edit'=>'Image edited',
                Media::class.'@remove'=>'Image moved to recycle bin',
                FileBin::class.'@upload'=>'Files uploaded',
                FileBin::class.'@collection'=>'Collection created',
                FileBin::class.'@approve'=>'File approved',
                FileBin::class.'@replace'=>'File replaced',
                FileBin::class.'@update'=>'Share edited',
                FileBin::class.'@settings'=>'Sharing settings changed',
                Backups::class.'@schedule'=>'Backup scheduled',
                Backups::class.'@stop'=>'Backup schedule stopped',
                default=>null,
            };
            if ($event) {
                Activity::record($event);
            }
        }
        return $response;
    }
}
