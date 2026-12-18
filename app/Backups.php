<?php

namespace App;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class Backups
{
    private function groups(Request $request): array
    {
        return $request->validate(['groups'=>'required|array|min:1','groups.*'=>['string','distinct',Rule::in(array_keys(BackupData::GROUPS))]])['groups'];
    }

    private function page(array $values)
    {
        return response()->view('backups',$values+['title'=>'Backups','prefs'=>Appearance::settings(),'fresh'=>false])
            ->header('Cache-Control','private, no-store');
    }

    public function index()
    {
        try {
            BackupArchive::mount('backups');
        } catch (ValidationException) {
            return response('Check the /backups mount and its marker.',503);
        }
        $archives = [];
        foreach (glob('/backups/*.zip') as $path) {
            $name = basename($path);
            try {
                BackupArchive::path($name);
                $archives[$name] = ['size'=>filesize($path),'time'=>filemtime($path)];
            } catch (ValidationException) {
                continue;
            }
        }
        uasort($archives,fn ($a,$b)=>$b['time']<=>$a['time']);
        return $this->page(['archives'=>$archives,'schedules'=>DB::table('backup_schedules')->get()]);
    }

    public function download(string $name)
    {
        try {
            $path = BackupArchive::path($name);
        } catch (ValidationException) {
            abort(404);
        }
        Activity::record('Backup downloaded');
        return response()->download($path,$name,['Content-Type'=>'application/zip','Cache-Control'=>'private, no-store']);
    }

    public function create(Request $request)
    {
        $groups = $this->groups($request);
        try {
            $name = FileStore::locked(fn () => BackupArchive::create($groups,'manual'));
        } catch (ValidationException $error) {
            Activity::record('Backup failed');
            throw $error;
        } catch (\Throwable) {
            Activity::record('Backup failed');
            throw ValidationException::withMessages(['archive'=>'Cannot create ZIP. Check storage, markers and permissions.']);
        }
        return redirect('/admin/backups')->with('notice','Created '.$name);
    }

    public function schedule(Request $request)
    {
        $input = $request->validate(['frequency'=>'required|in:daily,weekly,monthly','keep'=>'required|integer|between:1,365']);
        DB::table('backup_schedules')->insert($input+['components'=>json_encode($this->groups($request)),'next_run'=>time()]);
        return redirect('/admin/backups')->with('notice','Schedule added. First run is due now.');
    }

    public function stop(int $id)
    {
        DB::table('backup_schedules')->where('id',$id)->delete();
        return redirect('/admin/backups')->with('notice','Schedule stopped. Existing copies retained.');
    }

    public static function due(): void
    {
        foreach (DB::table('backup_schedules')->where('next_run','<=',time())->pluck('id') as $id) {
            try {
                FileStore::locked(function () use ($id) {
                    $query = DB::table('backup_schedules')->where('id',$id);
                    $job = $query->first();
                    if (!$job || $job->next_run>time()) {
                        return;
                    }
                    $prefix = 'schedule-'.$id.'-'.substr(hash('sha256',getenv('WRENDERR_INSTANCE')),0,12);
                    $created = BackupArchive::create(json_decode($job->components,true),$prefix);
                    $copies = json_decode($job->archives,true,flags:JSON_THROW_ON_ERROR);
                    array_unshift($copies,$created);
                    $query->update(['archives'=>json_encode($copies)]);
                    foreach (array_slice($copies,$job->keep) as $copy) {
                        BackupArchive::check((bool)preg_match('/^'.$prefix.'-\d{8}-\d{6}-[a-f0-9]{16}\.zip$/D',$copy));
                        if (file_exists('/backups/'.$copy)) {
                            BackupArchive::check(unlink(BackupArchive::path($copy)));
                        }
                    }
                    $next = match ($job->frequency) {
                        'daily'=>now()->addDay(), 'weekly'=>now()->addWeek(), 'monthly'=>now()->addMonthNoOverflow(),
                    };
                    $query->update(['archives'=>json_encode(array_slice($copies,0,$job->keep)),
                        'failed'=>false,'last_success'=>time(),'next_run'=>$next->timestamp]);
                });
            } catch (\Throwable) {
                Activity::record('Scheduled backup failed');
                DB::table('backup_schedules')->where('id',$id)->update(['failed'=>true,'next_run'=>time()+3600]);
            }
        }
    }

    public function inspect(Request $request)
    {
        $fresh = $request->is('setup/backup');
        if ($fresh) {
            (new Setup())->authorize($request);
        }
        $name = $request->validate(['archive'=>'required|string'])['archive'];
        $request->session()->forget('restore');
        $values = compact('fresh','name');
        if ($request->boolean('preview')) {
            $groups = $this->groups($request);
            $summary = (new Restore())->run($name,$groups,null,$fresh ? []:null);
            if (!$summary['blocked']) {
                $request->session()->put('restore',compact('name','groups','fresh')+['proof'=>$summary['proof']]);
            }
            $values += compact('summary');
        } else {
            try {
                $values['available'] = BackupArchive::read(BackupArchive::path($name),fn ($zip,$m)=>$m['components']);
            } catch (ValidationException $error) {
                throw $error;
            } catch (\Throwable) {
                throw ValidationException::withMessages(['archive'=>'Unable to read archive. Check the ZIP and manifest.']);
            }
        }
        if ($fresh) {
            return response()->view('setup',$values+['zones'=>\DateTimeZone::listIdentifiers(),'modes'=>Setup::MODES])
                ->header('Cache-Control','private, no-store');
        }
        return $this->page($values);
    }

    public static function confirm(Request $request, ?array $setup=null): void
    {
        $plan = $request->session()->pull('restore');
        BackupArchive::check($plan && $plan['fresh']===($setup!==null) && $request->post('proof')===$plan['proof']
            && $request->boolean('confirm'),'Preview this selection again and confirm replacement.');
        try {
            (new Restore())->run($plan['name'],$plan['groups'],$plan['proof'],$setup);
        } catch (\Throwable $error) {
            Activity::record('Backup restore failed');
            throw $error;
        }
    }

    public function restore(Request $request)
    {
        self::confirm($request);
        $request->session()->invalidate();
        return redirect('/admin/login');
    }
}
