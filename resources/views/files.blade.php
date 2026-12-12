@extends('admin')
@section('content')
<script defer src="/assets/files.js"></script>
<div class="editor space-y-5">
    <header class="flex flex-wrap items-center gap-4 justify-between">
        <div>
            <h1 class="text-3xl font-semibold tracking-tight">File-bin</h1>
            <p class="hint mt-1">{{ \App\FileBin::size($bytes) }} indexed · {{ $pending }} awaiting review</p>
        </div>
        <form method="post" action="/admin/files/scan">@csrf<button class="secondary">Rescan storage</button></form>
    </header>
    @include('file-notices')
    @if($settings->scan_failed || !\App\FileStore::ready())
        <p role="alert" class="p-3 rounded-lg bg-amber-100 text-amber-950">Storage scan paused. Check the files mount and permissions, then rescan.</p>
    @endif
    <form method="post" action="/admin/files/upload" id="upload" enctype="multipart/form-data" class="panel p-5 space-y-4">
        @csrf
        <label id="drop" class="cursor-pointer rounded-lg border-2 border-dashed border-violet-400 p-5 text-center">
            <span class="block font-semibold text-lg">Drop files, choose files or paste an image</span>
            <span class="hint">Uploads start private. A duplicate name gets a numbered suffix.</span>
            <input type="file" name="files[]" multiple required class="max-w-full">
        </label>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_auto] items-end">
            <label>Folder<input name="folder" placeholder="Root folder"></label>
            <label>Share behavior<select name="delivery">
                <option value="details">File details</option><option value="preview">Image preview</option><option value="download">Immediate download</option>
            </select></label>
            <button class="save">Upload</button>
        </div>
        <p id="progress" role="status"></p>
    </form>
    <div class="grid gap-4 sm:grid-cols-2">
        <details class="panel p-4">
            <summary>New collection</summary>
            <form class="mt-4 space-y-4" method="post" action="/admin/files/collection">
                @csrf<label>Collection name<input name="name" required maxlength="180"></label>
                <button class="save">Create collection</button>
            </form>
        </details>
        <details class="panel p-4">
            <summary>Storage settings</summary>
            <form class="mt-4 space-y-4" method="post" action="/admin/files/settings">
                @csrf
                <p class="hint">Last scan · {{ $settings->scanned_at ? date('M j H:i T',$settings->scanned_at) : 'Not yet scanned' }}</p>
                <label>Scan interval in minutes<input type="number" name="scan_minutes" min="1" max="1440" value="{{ $settings->scan_minutes }}"></label>
                <label>New upload expiration<select name="expiry_minutes">
                    @foreach(\App\FileBin::DURATIONS as $n=>$label)<option value="{{ $n }}" @selected($settings->expiry_minutes===$n)>{{ $label }}</option>@endforeach
                </select></label>
                <button class="save">Save defaults</button>
            </form>
        </details>
    </div>
    <form method="get" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_auto] items-end">
        <label>Search<input name="q" value="{{ request('q') }}" placeholder="Name, folder, tags or notes"></label>
        <label>Filter<select name="filter">
            <option value="">All items</option>
            @foreach(['pending','collections','private','unlisted','password','disabled','expired','exhausted','missing'] as $state)
                <option value="{{ $state }}" @selected(request('filter')===$state)>{{ ucfirst($state) }}</option>
            @endforeach
        </select></label>
        <label>Sort<select name="sort">
            @foreach(['id'=>'Newest','name'=>'Name','path'=>'Folder','bytes'=>'Largest','downloads'=>'Downloads'] as $sort=>$label)
                <option value="{{ $sort }}" @selected(request('sort')===$sort)>{{ $label }}</option>
            @endforeach
        </select></label>
        <button class="secondary">Apply</button>
    </form>
    <form method="post" action="/admin/files/bulk" class="panel divide-y divide-slate-400/30">
        @csrf
        @forelse($items as $entry)
            <div class="flex gap-3 items-center p-4 text-sm flex-wrap">
                <input type="checkbox" name="ids[]" value="{{ $entry->id }}" aria-label="Select {{ $entry->name }}">
                <a href="/admin/files/{{ $entry->id }}" class="min-w-0 basis-40 flex-auto wrap-anywhere">
                    <strong class="hover:underline">{{ $entry->name }}</strong>
                    <span class="block hint">{{ $entry->path ?? 'Collection' }}</span>
                </a>
                <span class="text-xs rounded-full px-3 py-1 bg-violet-100 text-violet-950">{{ \App\FileBin::status($entry) }}</span>
                <span class="hint">{{ $entry->kind==='file' ? \App\FileBin::size($entry->bytes).' · ' : '' }}{{ $entry->downloads }} downloads</span>
            </div>
        @empty
            <p class="p-6 hint">No matching items. Use Rescan storage to discover files copied to the host.</p>
        @endforelse
        @if($items->count())
            <details class="p-4 space-y-3">
                <summary>Selected items</summary>
                @include('expiry')
                <div class="flex flex-wrap gap-2">
                    <button name="action" value="expire" class="secondary">Set expiration</button>
                    <button name="action" value="trash" class="secondary" data-trash>Move to trash</button>
                </div>
            </details>
        @endif
    </form>
    <nav class="flex gap-4 items-center">
        @if($items->previousPageUrl())<a class="underline" href="{{ $items->previousPageUrl() }}">Previous</a>@endif
        <span class="hint">{{ $items->total() }} items</span>
        @if($items->nextPageUrl())<a class="underline" href="{{ $items->nextPageUrl() }}">Next</a>@endif
    </nav>
</div>
@endsection

