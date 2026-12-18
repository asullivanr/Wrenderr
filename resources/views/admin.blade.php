<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Wrenderr</title>
    <link rel="stylesheet" href="/assets/style.css">
    @stack('head')
    <script defer src="/assets/alpine.js"></script>
</head>
<body class="md:flex min-h-screen">
<a href="#main" class="skip-link">Skip to content</a>
<aside class="md:flex-nowrap md:shrink-0 bg-slate-950 text-slate-100 p-5 flex flex-wrap items-center gap-4 md:sticky md:overflow-y-auto md:top-0 md:h-screen md:w-56 md:flex-col md:items-stretch">
    <div class="flex items-center gap-2 font-semibold text-lg">
        <svg aria-hidden="true" viewBox="0 0 40 40" class="size-8 text-violet-400" fill="currentColor">
            <path d="M2 4l14 13c6-1 7-9 15-5l7 5-6 1C30 36 14 35 9 23L2 4Z"/>
            <circle cx="27" cy="15" r="1.6" fill="white"/>
            <path d="M13 22q6 6 12-1" stroke="white" stroke-width="1.6" fill="none"/>
        </svg>Wrenderr
    </div>
    <nav class="flex flex-wrap md:grid gap-1 md:mt-6 text-sm order-3 w-full md:order-none">
        @foreach (['/admin'=>'Dashboard', '/admin/writing'=>'Writing', '/admin/media'=>'Media', '/admin/files'=>'File-bin', '/admin/appearance'=>'Appearance', '/admin/backups'=>'Backups', '/admin/bin'=>'Recycle bin', '/admin/activity'=>'Activity logs', '/admin/analytics'=>'Analytics', '/admin/system'=>'System information', '/'=>'View website ↗'] as $path=>$label)
            <a href="{{ $path }}" class="rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->getPathInfo() === $path ? 'bg-violet-500/25 text-violet-200' : '' }}" @if(request()->getPathInfo() === $path) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <form method="post" action="/admin/logout" class="ml-auto md:mt-auto md:ml-0">
        @csrf
        <button class="text-sm px-3 py-2 hover:underline">Log out</button>
    </form>
</aside>
<main id="main" tabindex="-1" class="wrap-anywhere flex-1 min-w-0 mx-auto max-w-6xl p-5 md:p-10">
    @if($prefs['maintenance'])
        <p role="status" class="mb-5 p-3 rounded-lg bg-amber-100 text-amber-950">Maintenance is on. Visitors see the maintenance notice.</p>
    @endif
    @yield('content')
    <footer class="mt-8 text-sm text-slate-600 dark:text-slate-300">
        {!! \App\Theme::render('admin', $prefs['admin_theme'], 'footer', ['site'=>$prefs['name']]) !!}
    </footer>
</main>
</body>
</html>


