@extends('admin')
@push('head')
    @include('markdown-assets')
    <script src="/assets/editor.js" defer></script>
@endpush
@section('content')
<div class="editor space-y-5">
    <a href="/admin/writing" class="text-sm underline">← Writing</a>
    @include('file-notices')
    <form id="writer" method="post" action="/admin/writing{{ $entry ? '/'.$entry->id : '' }}" class="space-y-5">
        @csrf
        <input type="hidden" name="kind" value="{{ $kind }}">
        <input type="hidden" name="revision" value="{{ $entry?->revision }}">
        <header class="flex gap-4 flex-wrap items-center">
            <h1 class="text-3xl font-semibold tracking-tight mr-auto">{{ $title }}</h1>
            @if($entry)
                <a class="underline text-sm" href="/admin/writing/{{ $entry->id }}/export">Export Markdown</a>
                @if($entry->status!=='draft')
                    <a class="secondary" href="{{ \App\Writing::url($entry) }}" target="_blank" rel="noopener">View {{ $kind }} ↗</a>
                @endif
            @endif
            <button class="save">Save {{ $kind }}</button>
        </header>
        <div class="panel p-4 grid md:grid-cols-2 gap-4">
            <label>Title<input name="title" maxlength="180" required value="{{ old('title',$entry?->title) }}"></label>
            <label>Slug · {{ $kind==='post' ? '/blog/' : '/pages/' }}<input name="slug" placeholder="Generated from the title" value="{{ old('slug',$entry?->slug) }}"></label>
            <label>Visibility<select name="status">
                @foreach(\App\Writing::STATES as $key=>$label)<option value="{{ $key }}" @selected(old('status',$entry?->status)===$key)>{{ $label }}</option>@endforeach
            </select></label>
            <label id="password-field">Entry password<input type="password" autocomplete="new-password" name="password" placeholder="{{ $entry?->password_hash?'Leave blank to keep current password':'8 characters minimum' }}"></label>
            @if($kind==='page')
                <label class="self-center"><input type="checkbox" name="navigation" value="1" @checked(old('navigation',$entry?->navigation))> Show in navigation when published</label>
            @else
                <label class="self-center"><input type="checkbox" name="featured" value="1" @checked(old('featured',$entry?->featured))> Mark as featured</label>
            @endif
        </div>
        <div class="panel">
            <div class="flex flex-wrap items-center gap-2 p-3 border-b border-slate-400/30" aria-label="Markdown tools">
                <button type="button" class="secondary" data-tool="heading">Heading</button>
                <button type="button" class="secondary font-bold" data-tool="bold">Bold</button>
                <button type="button" class="secondary italic" data-tool="italic">Italic</button>
                <button type="button" class="secondary" data-tool="link">Link</button>
                <button type="button" class="secondary" data-tool="code">Code</button>
                <button type="button" class="secondary" data-tool="file" title="Use a File-bin code or alias">File card</button>
                <button type="button" class="secondary" data-tool="media">Image</button>
            </div>
            <div class="grid lg:grid-cols-2">
                <label class="p-4 min-w-0">Markdown
                    <textarea id="markdown" class="font-mono resize-y min-h-72 h-[46vh]" name="markdown" placeholder="Start writing…">
{{ old('markdown',$entry?->markdown) }}</textarea>
                </label>
                <div class="p-4 min-w-0" id="preview-wrap">
                    <div class="text-sm font-medium flex gap-2 justify-between">Live preview <span class="hint" role="status" id="preview-status"></span></div>
                    <div class="prose-body mt-2 overflow-auto min-h-72 h-[46vh]" id="preview" role="region" tabindex="0" aria-label="Markdown preview"></div>
                </div>
            </div>
        </div>
        <details class="panel p-4 space-y-4" id="images">
            <summary>Images &amp; cover</summary>
            <label>Cover image<select name="cover"><option value="">None</option>
                @foreach($images as $image)<option value="{{ $image->token }}" @selected(old('cover',$entry?->cover)===$image->token)>{{ $image->name }}</option>@endforeach
            </select></label>
            <p class="hint">Select an image to insert it at the cursor, or upload a new one below.</p>
            <div id="library" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 max-h-60 overflow-auto p-1">
                @foreach($images as $image)
                    <button type="button" class="text-sm wrap-anywhere" data-token="{{ $image->token }}">
                        <img class="w-full h-24 object-contain" src="/admin/media/{{ $image->token }}" loading="lazy" alt="{{ $image->alt }}">{{ $image->name }}
                    </button>
                @endforeach
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <label>Upload image · up to 5 MiB<input type="file" id="image-file" accept="image/png,image/jpeg,image/webp,image/gif"></label>
                <label>Alternative text<input id="image-alt" maxlength="200"></label>
            </div>
            <button type="button" class="secondary" id="insert">Upload and insert</button>
            <span role="status" id="image-status"></span>
        </details>
        <div class="panel p-4 space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <label>Category<input name="category" maxlength="120" placeholder="Technology / Home lab" value="{{ old('category',$entry?->category) }}"></label>
                <label>Tags<input name="tags" maxlength="250" placeholder="Comma separated" value="{{ old('tags',$entry?->tags) }}"></label>
            </div>
            <label>Excerpt<textarea name="excerpt" maxlength="600">{{ old('excerpt',$entry?->excerpt) }}</textarea></label>
        </div>
        <button class="save">Save {{ $kind }}</button>
    </form>
    @if($entry)
        <form method="post" action="/admin/writing/{{ $entry->id }}/trash" id="trash">
            @csrf<input type="hidden" name="revision" value="{{ $entry->revision }}">
            <button class="text-sm underline text-red-700 dark:text-red-300">Move to trash</button>
        </form>
    @endif
</div>
@endsection
