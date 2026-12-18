<?php

namespace App;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class Operations
{
    public const DAYS = [7,30,90,365,0];

    public static function totals(): object
    {
        $fields = [];
        foreach (Activity::METRICS as $key=>$label) {
            $fields[] = "coalesce(sum($key),0) as $key";
        }
        return DB::table('analytics')->selectRaw(implode(',',$fields))->first();
    }

    public function index(Request $request)
    {
        $area = $request->segment(2);
        $title = ['activity'=>'Activity logs','analytics'=>'Analytics','system'=>'System information'][$area];
        $site = DB::table('installation')->find(1,[
            'activity_days','analytics_days','backup_at','scan_failed','scanned_at','scheduler_at','worker_at',
            'available','checked_at','attempted_at','check_error','repository','channel','pinned','check_hours',
        ]);
        $prefs = Appearance::settings();
        $values = compact('title','site','prefs','area');
        if ($area==='activity') {
            $values['events'] = DB::table('activity')->orderByDesc('id')->paginate(40);
        } elseif ($area==='analytics') {
            $values['totals'] = self::totals();
        } else {
            $values['backupFailed'] = DB::table('backup_schedules')->where('failed',true)->exists();
            $values['sqlite'] = DB::scalar('select sqlite_version()');
            $values['lastBackup'] = max($site->backup_at,DB::table('backup_schedules')->max('last_success'));
            foreach (['database','files','media','branding','backups','logs','trash','config','themes'] as $name) {
                $values['storage'][$name] = @file_get_contents("/$name/.wrenderr")===getenv('WRENDERR_INSTANCE').':'.$name
                    ? @disk_free_space('/'.$name) : false;
            }
        }
        return view('operations',$values);
    }

    public function retention(Request $request)
    {
        $field = $request->segment(2).'_days';
        $data = $request->validate([$field=>'required|integer|in:'.implode(',',self::DAYS)]);
        DB::table('installation')->where('id',1)->update($data);
        Activity::record($field==='activity_days' ? 'Activity retention changed':'Analytics retention changed');
        Activity::maintain();
        return redirect('/admin/'.$request->segment(2))->with('notice','Retention applied.');
    }

    public function releases(Request $request)
    {
        $data = $request->validate(Releases::RULES);
        $data += ['repository'=>null,'pinned'=>null];
        $site = DB::table('installation')->find(1);
        foreach (['repository','channel','pinned'] as $key) {
            if ($site->$key!==$data[$key]) {
                $data += ['attempted_at'=>0,'checked_at'=>0,'available'=>null,'check_error'=>null];
            }
        }
        DB::table('installation')->where('id',1)->update($data);
        Activity::record('Release preferences saved');
        if ($request->boolean('check')) {
            Releases::check(true);
        }
        return redirect('/admin/system')->with('notice','Release preferences saved.');
    }
}
