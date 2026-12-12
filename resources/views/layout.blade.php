<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Site setup') · Wrenderr</title>
    <link rel="stylesheet" href="/assets/style.css">
    <script defer src="/assets/alpine.js"></script>
</head>
<body>
<main class="max-w-2xl mx-auto px-5 py-10 sm:py-16">
    <div class="flex items-center gap-2 font-semibold tracking-tight mb-6">
        <svg aria-hidden="true" viewBox="0 0 40 40" class="size-9 text-violet-600 dark:text-violet-400" fill="currentColor">
            <path d="M2 4l14 13c6-1 7-9 15-5l7 5-6 1C30 36 14 35 9 23L2 4Z"/>
            <circle cx="27" cy="15" r="1.6" fill="white"/>
            <path d="M13 22q6 6 12-1" stroke="white" stroke-width="1.6" fill="none"/>
        </svg>Wrenderr
    </div>
    @yield('content')
</main>
</body>
</html>

