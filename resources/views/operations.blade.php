@extends('admin')
@section('content')
<div class="editor space-y-5">
    <h1 class="text-3xl font-semibold tracking-tight">{{ $title }}</h1>
    @if(session('notice'))<p role="status">{{ session('notice') }}</p>@endif
    @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
    @if($area==='system')
        @php($when = fn($time)=>$time ? date('M j, Y H:i',$time) : 'No record yet')
        <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach(['Wrenderr'=>\App\BackupArchive::VERSION,'PHP'=>PHP_VERSION,'SQLite'=>'Connected · '.$sqlite,
                'Last successful backup'=>$when($lastBackup),'Storage scan'=>$site->scan_failed ? 'Failed' : $when($site->scanned_at),
                'Backup schedules'=>$backupFailed ? 'Failure recorded' : 'No failures',
                'Scheduler'=>$when($site->scheduler_at).(time()-$site->scheduler_at>180 ? ' · awaiting heartbeat':''),
                'Queue worker'=>$when($site->worker_at).(time()-$site->worker_at>180 ? ' · awaiting heartbeat':'')] as $label=>$value)
                <div class="panel p-4"><dt class="hint">{{ $label }}</dt><dd class="font-semibold mt-1">{{ $value }}</dd></div>
            @endforeach
        </dl>
        <details class="panel p-5">
            <summary>Available storage</summary>
            <p class="hint mt-2">Mounts may share the same disk.</p>
            @foreach($storage as $mount=>$bytes)
                <p class="flex flex-wrap justify-between gap-2 mt-2"><code>/{{ $mount }}</code>{{ $bytes===false ? 'Unavailable' : number_format($bytes/1048576).' MiB free' }}</p>
            @endforeach
        </details>
        <form method="post" action="/admin/system" class="panel p-5 space-y-4">
            @csrf
            <h2>Release channel</h2>
            <p>Available version · <strong>{{ $site->available ?? 'Unknown' }}</strong></p>
            <p class="hint">Last successful check · {{ $when($site->checked_at) }}<br>Last attempt · {{ $when($site->attempted_at) }}</p>
            @if($site->check_error)<p role="alert">{{ $site->check_error }}</p>@endif
            <p class="hint">Checks read version.json from a public GitHub repository. Leave blank to disable checks. Install images manually through Docker or ZimaOS.</p>
            <label>GitHub repository<input name="repository" placeholder="owner/repository" value="{{ old('repository',$site->repository) }}"></label>
            <div class="grid gap-4 sm:grid-cols-3">
                <label>Channel<select name="channel">
                    @foreach(['stable','beta','development','pinned'] as $option)
                        <option @selected(old('channel',$site->channel)===$option) value="{{ $option }}">{{ ucfirst($option) }}</option>
                    @endforeach
                </select></label>
                <label>Pinned version<input name="pinned" value="{{ old('pinned',$site->pinned) }}" placeholder="1.0.0"></label>
                <label>Check frequency<select name="check_hours">
                    @foreach([168=>'Weekly',24=>'Daily',6=>'Every 6 hours'] as $hours=>$label)
                        <option @selected($site->check_hours===$hours) value="{{ $hours }}">{{ $label }}</option>
                    @endforeach
                </select></label>
            </div>
            <div class="flex flex-wrap gap-3"><button class="save">Save</button><button class="secondary" name="check" value="1">Save and check now</button></div>
        </form>
    @else
        @php($field = $area.'_days')
        <form method="post" action="/admin/{{ $area }}" class="panel p-5 space-y-3">
            @csrf
            <div class="flex flex-wrap items-end gap-3">
                <label>Keep {{ $area==='activity' ? 'activity logs':'anonymous counters' }}
                    <select name="{{ $field }}">
                        @foreach(\App\Operations::DAYS as $days)
                            <option value="{{ $days }}" @selected($site->$field===$days)>{{ $days ? $days.' days':'Indefinitely' }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="save">Apply retention</button>
            </div>
            <p class="hint">Shortening retention permanently removes older records on save. Backups keep their own copies.</p>
        </form>
        @if($area==='activity')
            <ul class="panel divide-y divide-slate-400/30">
                @forelse($events as $row)
                    <li class="px-4 py-3 flex flex-wrap gap-x-6 gap-y-1"><time class="hint tabular-nums">{{ date('Y-m-d H:i:s',$row->occurred) }}</time>{{ $row->event }}</li>
                @empty
                    <li class="p-5">No activity recorded.</li>
                @endforelse
            </ul>
            {{ $events->links() }}
        @else
            <h2>Totals for retained days</h2>
            <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach(\App\Activity::METRICS as $key=>$label)
                    <div class="panel p-5"><dt class="hint">{{ $label }}</dt><dd class="text-2xl font-semibold mt-2 wrap-anywhere">{{ number_format($totals->$key) }}</dd></div>
                @endforeach
            </dl>
            <p class="hint">Views count successful reads, including repeat visits and unlocked entries. Downloads include raw transfers. Bytes reflect requested file sizes, even if interrupted. Days use UTC.</p>
        @endif
    @endif
</div>
@endsection
