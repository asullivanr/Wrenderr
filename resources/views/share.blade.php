<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $locked ? 'Protected share' : $item->name }} · {{ $prefs['name'] }}</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<main class="mx-auto max-w-2xl px-5 py-12 wrap-anywhere">
    <a href="/" class="font-semibold underline underline-offset-4">← {{ $prefs['name'] }}</a>
    <section class="panel p-6 sm:p-9 mt-8 space-y-5">
        @if($locked)
            <h1 class="text-2xl font-semibold">Protected share</h1>
            @if($error)<p role="alert">Incorrect share password.</p>@endif
            <form method="post" action="/f/{{ $suffix }}" class="editor space-y-4">
                @csrf
                <label>Share password<input name="password" type="password" autocomplete="off" required></label>
                <button class="save">Unlock</button>
            </form>
        @else
            <h1 class="text-3xl font-semibold">{{ $item->name }}</h1>
            @if($item->description)<p class="whitespace-pre-line">{{ $item->description }}</p>@endif
            @if($item->expires)<p>Expires {{ date('M j, Y H:i T',$item->expires) }}</p>@endif
            @if($item->kind==='collection')
                <ul class="divide-y divide-slate-400/40">
                    @forelse($children as $child)
                        <li class="py-3"><a class="underline" href="/f/{{ $suffix }}/{{ $child['id'] }}">{{ $child['label'] }} →</a></li>
                    @empty
                        <li>No files available.</li>
                    @endforelse
                </ul>
            @else
                <p class="text-sm">{{ \App\FileBin::size($item->bytes) }} · {{ $item->mime }}</p>
                @if($preview)
                    @if($item->delivery==='preview')
                        <img class="rounded-lg max-h-96 mx-auto" src="/preview/{{ $suffix }}" alt="{{ $item->name }}">
                    @else
                        <a href="/preview/{{ $suffix }}" class="block underline">Preview image</a>
                    @endif
                @endif
                @if($single)<p>This is a single-use download. Save the file when prompted.</p>@endif
                <form method="post" action="/d/{{ $suffix }}" class="editor">
                    @csrf
                    <button class="save">Download file</button>
                </form>
            @endif
        @endif
    </section>
</main>
</body>
</html>

