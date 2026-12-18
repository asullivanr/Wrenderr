@extends('admin')
@section('content')
    <header class="flex flex-wrap items-center justify-between gap-3 mb-8">
        <div class="min-w-0">
            <div class="text-3xl font-semibold tracking-tight">{!! \App\Theme::render('admin', $prefs['admin_theme'], 'heading', ['title'=>$title, 'site'=>$prefs['name']]) !!}</div>
            <p class="text-sm mt-2 text-slate-600 dark:text-slate-300 wrap-anywhere">{{ $site->site_name }} · {{ $site->url }}</p>
        </div>
        <a href="/admin/system" class="rounded-full px-3 py-1 bg-emerald-100 text-emerald-900 text-xs font-medium">● &nbsp;Database connected ↗</a>
    </header>
    @if ($backupFailed)
        <p role="alert" class="panel p-4 mb-5">A scheduled backup failed. <a class="underline" href="/admin/backups">Check schedules</a></p>
    @endif
    <dl class="grid sm:grid-cols-3 gap-3 mb-8">
        @foreach (['Active sessions' => count($sessions), 'Access' => getenv('WRENDERR_ACCESS') === 'pangolin' ? 'Pangolin + password' : 'Local password', 'Timezone' => config('app.timezone')] as $label => $value)
            <div class="panel p-4">
                <dt class="text-sm text-slate-600 dark:text-slate-300">{{ $label }}</dt>
                <dd class="font-semibold mt-1 wrap-anywhere">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
    <nav class="flex flex-wrap gap-x-5 gap-y-2 mb-6 text-sm underline" aria-label="Content summary">
        <a href="/admin/writing?kind=post&amp;status=published">{{ $posts['published'] ?? 0 }} published posts</a>
        <a href="/admin/writing?kind=post&amp;status=draft">{{ $posts['draft'] ?? 0 }} draft posts</a>
        <a href="/admin/files?filter=pending">{{ $pending }} pending files</a>
        <a href="/admin/files">{{ $storage }} in File-bin</a>
    </nav>
    <div class="grid gap-3 md:grid-cols-2 mb-6">
        <section class="panel p-5">
            <h2 class="font-semibold mb-3"><a class="underline" href="/admin/activity">Recent activity</a></h2>
            @foreach ($recent as $row)
                <p class="text-sm py-1"><time class="mr-2 tabular-nums">{{ date('M j H:i',$row->occurred) }}</time>{{ $row->event }}</p>
            @endforeach
        </section>
        <section class="panel p-5">
            <h2 class="font-semibold mb-3"><a class="underline" href="/admin/analytics">Analytics</a></h2>
            <p class="text-2xl font-semibold">{{ number_format($totals->home+$totals->blog+$totals->post+$totals->page) }} views</p>
            <p>{{ number_format($totals->downloads) }} downloads</p>
            <a href="/admin/system" class="underline text-sm">System information</a>
        </section>
    </div>
    <section class="panel" id="sessions">
        <div class="p-5">
            <h2 class="font-semibold text-lg">Active sessions</h2>
            <p class="text-sm text-slate-600 dark:text-slate-300 mt-1">Sessions expire after {{ config('session.idle') }} minutes idle or {{ number_format(config('session.lifetime')) }} minutes total.</p>
            @if(session('notice'))<p role="status" class="mt-3">{{ session('notice') }}</p>@endif
        </div>
        <ul>
            @foreach ($sessions as $session)
                <li class="flex items-center flex-wrap gap-3 p-5 border-t border-slate-400/30 text-sm">
                    <div class="min-w-0 flex-auto basis-52">
                        <strong>{{ $session->id === $current ? 'This device' : 'Device #'.$session->id }}</strong>
                        <p class="font-mono text-xs wrap-anywhere my-2 text-slate-600 dark:text-slate-300">{{ $session->device }}</p>
                        <p>Signed in {{ date('M j, H:i', $session->started) }} · Last active {{ date('M j, H:i', $session->seen) }}</p>
                    </div>
                    @if ($session->id !== $current)
                        <form method="post" action="/admin/sessions/{{ $session->id }}/revoke">
                            @csrf
                            <button class="rounded-lg px-3 py-2 border border-slate-400 hover:underline" aria-label="Revoke device {{ $session->id }}">Revoke</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
        <form method="post" action="/admin/logout-all" class="border-t border-slate-400/30 p-5" x-data @submit="if (!confirm('Sign out on all devices, including this one?')) $event.preventDefault()">
            @csrf
            <button class="text-sm font-medium text-red-700 dark:text-red-300 hover:underline">Log out everywhere</button>
        </form>
    </section>
@endsection
