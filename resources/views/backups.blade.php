@extends('admin')
@section('content')
<div class="editor space-y-6 wrap-anywhere">
    <header>
        <h1 class="text-3xl font-semibold tracking-tight">Backups</h1>
        <p class="hint mt-2">ZIP files are unencrypted and may contain private content and password hashes. Keep copies somewhere safe.</p>
    </header>
    @foreach ($errors->all() as $message)<p role="alert" class="text-red-700 dark:text-red-300">{{ $message }}</p>@endforeach
    @if(session('notice'))<p role="status">{{ session('notice') }}</p>@endif
    @isset($name)
        @include('backup-review')
    @else
        <form method="post" action="/admin/backups" class="panel p-5 space-y-5">
            @csrf
            @include('backup-select')
            <button class="save">Create ZIP</button>
            <details class="border-t border-slate-400/30 pt-4">
                <summary>Schedule this selection</summary>
                <p class="hint my-3">Starts on the next scheduler tick. Only older copies from this schedule are pruned.</p>
                <div class="flex gap-4 flex-wrap items-end">
                    <label>Repeat<select name="frequency">@foreach (['daily','weekly','monthly'] as $f)<option value="{{ $f }}">{{ ucfirst($f) }}</option>@endforeach</select></label>
                    <label>Copies to keep<input type="number" name="keep" min="1" max="365" value="14"></label>
                    <button class="secondary" formaction="/admin/backups/schedule">Add schedule</button>
                </div>
            </details>
        </form>
        @if(count($schedules))
            <section class="panel p-5 space-y-4">
                <h2>Schedules</h2>
                @foreach ($schedules as $job)
                    <form class="space-y-2" method="post" action="/admin/backups/stop/{{ $job->id }}">
                        @csrf
                        <strong>#{{ $job->id }} · {{ ucfirst($job->frequency) }} · Keep {{ $job->keep }}</strong>
                        <p>{{ collect(json_decode($job->components))->map(fn ($key)=>\App\BackupData::GROUPS[$key])->join(', ') }}</p>
                        @if ($job->failed)<p role="alert">Backup failed. Check storage, file changes and available space.</p>@endif
                        <p class="hint">Last success {{ $job->last_success ? date('Y-m-d H:i',$job->last_success) : '—' }} · Next run {{ date('Y-m-d H:i T',$job->next_run) }}</p>
                        <button class="underline text-sm">Stop schedule</button>
                    </form>
                @endforeach
            </section>
        @endif
        <section class="panel p-5 space-y-4">
            <h2>Saved archives</h2>
            <p class="hint">To import, copy a trusted ZIP into the backups mount. Check the selection before restoring. All devices will sign out.</p>
            @forelse ($archives as $file=>$info)
                <form class="flex flex-wrap items-center gap-4 border-t border-slate-400/30 pt-4" method="post" action="/admin/backups/inspect">
                    @csrf
                    <input type="hidden" name="archive" value="{{ $file }}">
                    <div class="grow min-w-0">{{ $file }}<p class="hint">{{ date('Y-m-d H:i T',$info['time']) }} · {{ number_format($info['size']) }} bytes</p></div>
                    <a class="underline" href="/admin/backups/download/{{ $file }}">Download</a>
                    <button class="secondary">Inspect</button>
                </form>
            @empty
                <p>No archives yet.</p>
            @endforelse
        </section>
    @endisset
</div>
@endsection
