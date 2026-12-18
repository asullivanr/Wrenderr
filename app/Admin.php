<?php

namespace App;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class Admin
{
    public function login(Request $request)
    {
        $site = DB::table('installation')->find(1);
        abort_unless($site->password_hash, 404);
        if ($request->isMethod('get')) {
            return view('login');
        }
        $password = $request->post('password');
        $matched = $site->retry_at <= time() && is_string($password)
            && strlen($password) <= 72 && !str_contains($password, "\0")
            && Hash::check($password, $site->password_hash);

        $status = DB::transaction(function () use ($matched, $site, $request) {
            $current = DB::table('installation')->find(1);
            if ($current->retry_at > time()) {
                return 429;
            }
            if (!$matched || !hash_equals($current->password_hash, $site->password_hash)) {
                $count = $current->failures + 1;
                DB::table('installation')->where('id', 1)->update([
                    'failures' => $count >= 5 ? 0 : $count,
                    'retry_at' => $count >= 5 ? time() + 900 : 0,
                ]);
                return $count >= 5 ? 429 : 401;
            }
            DB::table('installation')->where('id', 1)->update(['failures' => 0, 'retry_at' => 0]);
            DB::table('owner_sessions')->where('digest', OwnerSession::digest($request))->delete();
            $request->session()->regenerate(true);
            DB::table('owner_sessions')->insert([
                'digest' => OwnerSession::digest($request),
                'device' => mb_substr($request->userAgent() ?: 'Unknown device', 0, 160),
                'started' => time(),
                'seen' => time(),
            ]);
            return 200;
        });
        Activity::record(match ($status) { 200=>'Signed in', 429=>'Sign-in locked', default=>'Sign-in failed' });
        if ($status !== 200) {
            $message = $status === 429 ? 'Sign-in is locked. Try again in 15 minutes.' : 'Incorrect password.';
            return response()->view('login', compact('message'), $status);
        }
        return redirect('/admin');
    }

    public function dashboard(Request $request)
    {
        return view('dashboard', [
            'prefs' => Appearance::settings(), 'title' => 'Dashboard',
            'posts'=>DB::table('entries')->where('kind','post')->groupBy('status')
                ->selectRaw('status, count(*) as total')->pluck('total','status'),
            'pending'=>DB::table('shares')->where(['pending'=>true,'trashed'=>false])->count(),
            'storage'=>FileBin::size(DB::table('shares')->where('missing',false)->sum('bytes')),
            'recent'=>DB::table('activity')->orderByDesc('id')->limit(4)->get(),
            'totals'=>Operations::totals(),
            'backupFailed' => DB::table('backup_schedules')->where('failed',true)->exists(),
            'site' => DB::table('installation')->find(1, ['site_name', 'url']),
            'sessions' => DB::table('owner_sessions')->orderByDesc('seen')->get(['id', 'device', 'started', 'seen']),
            'current' => $request->attributes->get('ownerSession'),
        ]);
    }

    public function revoke(Request $request, int $id)
    {
        abort_unless(DB::table('owner_sessions')->where('id', $id)->delete(), 404);
        Activity::record('Device revoked');
        if ($id === $request->attributes->get('ownerSession')) {
            return $this->logout($request);
        }
        return redirect('/admin')->with('notice', 'Device signed out.');
    }

    public function logout(Request $request)
    {
        $sessions = DB::table('owner_sessions');
        if (!$request->is('admin/logout-all')) {
            $sessions->where('id', $request->attributes->get('ownerSession'));
        }
        Activity::record($request->is('admin/logout-all') ? 'All devices signed out':'Signed out');
        $sessions->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/admin/login');
    }
}

