<section class="editor panel p-5 space-y-4 my-5 wrap-anywhere">
    <h2>{{ isset($summary) ? 'Review replacement' : 'Choose what to restore' }}</h2>
    <p>{{ $name }}</p>
    @isset($summary)
        <p class="hint">Created {{ $summary['created'] }} · {{ $summary['files'] }} stored files · {{ $summary['overwrites'] }} different files to overwrite</p>
        <dl class="divide-y divide-slate-400/30">
            @foreach ($summary['counts'] as $key=>$count)
                <div class="flex justify-between gap-3 py-2"><dt>{{ \App\BackupData::GROUPS[$key] }}</dt><dd>{{ $count }}</dd></div>
            @endforeach
        </dl>
        <p>Counts show current → incoming records. Selected records will be replaced, including any newer edits. Files overwrite matching paths. Other paths stay on disk.</p>
        @foreach ($summary['warnings'] as $warning)<p class="text-amber-800 dark:text-amber-300">{{ $warning }}</p>@endforeach
        @foreach ($summary['blocked'] as $reason)<p role="alert" class="text-red-700 dark:text-red-300">{{ $reason }}</p>@endforeach
        @if (!$summary['blocked'])
            @if ($fresh)
                <p>Enter the setup token again and choose a new owner password below.</p>
            @else
                <form method="post" action="/admin/backups/restore" class="space-y-4">
                    @csrf
                    @include('backup-confirm')
                    <button class="save">Restore and sign out</button>
                </form>
            @endif
        @endif
    @else
        <form method="post" action="{{ $fresh ? '/setup/backup':'/admin/backups/inspect' }}" class="space-y-4">
            @csrf
            <input type="hidden" name="archive" value="{{ $name }}">
            <input type="hidden" name="preview" value="1">
            @include('backup-select')
            @if ($fresh)<label>Setup token<input type="password" name="setup_token" autocomplete="off" required></label>@endif
            <button class="save">Preview replacement</button>
        </form>
    @endisset
    <a class="underline inline-block" href="{{ $fresh ? '/setup':'/admin/backups' }}">Cancel</a>
</section>
