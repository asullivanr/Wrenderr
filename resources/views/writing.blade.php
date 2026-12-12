@extends('admin')
@section('content')
<div class="editor space-y-5">
    <header class="flex items-center flex-wrap gap-3">
        <h1 class="text-3xl font-semibold mr-auto tracking-tight">Writing</h1>
        <a class="secondary" href="/admin/writing/new?kind=page">New page</a>
        <a class="save" href="/admin/writing/new">New post</a>
    </header>
    @include('file-notices')
    <details class="panel p-4">
        <summary>Import Markdown</summary>
        <form action="/admin/writing/import" method="post" enctype="multipart/form-data" class="grid sm:grid-cols-2 gap-4 mt-4">
            @csrf
            <label>UTF-8 file · 1 MiB maximum<input type="file" name="document" accept=".md,.markdown" required></label>
            <label>Import as<select name="kind"><option value="post">Post</option><option value="page">Page</option></select></label>
            <button class="save">Import as draft</button>
        </form>
    </details>
    @if($prefs['mode']==='coming-soon')<p class="hint">Coming soon is active. Visitors cannot open posts or pages until you switch homepage modes.</p>@endif
    <form class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[2fr_1fr_1fr_1fr_1fr_auto] items-end">
        <label>Search<input name="q" value="{{ request('q') }}" placeholder="Title, slug or tag"></label>
        <label>Type<select name="kind"><option value="">All types</option>
            @foreach(['post','page'] as $type)<option value="{{ $type }}" @selected(request('kind')===$type)>{{ ucfirst($type) }}</option>@endforeach
        </select></label>
        <label>Visibility<select name="status"><option value="">All states</option>
            @foreach(\App\Writing::STATES as $value=>$label)<option value="{{ $value }}" @selected(request('status')===$value)>{{ $label }}</option>@endforeach
        </select></label>
        <label>Category<select name="category"><option value="">All categories</option>
            @foreach($categories as $name)<option @selected(request('category')===$name)>{{ $name }}</option>@endforeach
        </select></label>
        <label>Tag<select name="tag"><option value="">All tags</option>
            @foreach($tags as $tag)<option @selected(request('tag')===$tag)>{{ $tag }}</option>@endforeach
        </select></label>
        <button class="secondary">Apply</button>
    </form>
    <div class="panel divide-y divide-slate-400/30">
        @forelse($entries as $item)
            <a href="/admin/writing/{{ $item->id }}" class="flex items-center flex-wrap gap-3 p-5 hover:bg-violet-400/10">
                <div class="min-w-0 flex-auto basis-48 wrap-anywhere">
                    <strong>{{ $item->title }}</strong>
                    <div class="hint">{{ ucfirst($item->kind) }} · {{ \App\Writing::url($item) }}</div>
                    @if($item->tags || $item->category)<div class="hint">{{ $item->category }} {{ $item->tags }}</div>@endif
                </div>
                <span class="text-xs bg-violet-100 text-violet-950 px-3 py-1 rounded-full">{{ \App\Writing::STATES[$item->status] }}</span>
                <span class="hint">{{ date('M j, Y H:i',$item->updated) }}</span>
            </a>
        @empty
            <p class="p-8 hint">No entries found. Create a post or page, or import a Markdown file.</p>
        @endforelse
    </div>
    @if($entries->previousPageUrl())<a class="underline mr-4" href="{{ $entries->previousPageUrl() }}">Previous</a>@endif
    @if($entries->nextPageUrl())<a class="underline" href="{{ $entries->nextPageUrl() }}">Next</a>@endif
</div>
@endsection
