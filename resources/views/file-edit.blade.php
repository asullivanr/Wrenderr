@extends('admin')
@section('content')
<script defer src="/assets/files.js"></script>
@php($file = $item->kind==='file')
<div class="editor max-w-3xl space-y-5 wrap-anywhere">
    <a href="/admin/files" class="underline text-sm">← File-bin</a>
    <header>
        <h1 class="text-3xl font-semibold tracking-tight">{{ $item->name }}</h1>
        <p class="hint mt-2">{{ \App\FileBin::status($item) }} · {{ $item->downloads }} downloads
            @if($file) · {{ \App\FileBin::size($item->bytes) }} · {{ $item->mime }} @endif
        </p>
    </header>
    @include('file-notices')
    @if($item->missing)
        <p>Missing from storage. Restore the original file and rescan.</p>
    @else
        @if($file)
            @if(in_array($item->mime,\App\FileStore::IMAGES,true))
                <img class="max-h-72 rounded-lg" src="/admin/files/{{ $item->id }}/preview" alt="{{ $item->name }}">
            @endif
            <a class="underline block" href="/admin/files/{{ $item->id }}/d">Download owner copy</a>
        @endif
        @if($item->pending)
            <form method="post" action="/admin/files/{{ $item->id }}/approve" class="panel p-5 space-y-3">
                @csrf
                <p>Found during a storage scan. Review <strong>{{ $item->path }}</strong> before sharing it.</p>
                <button class="save">Approve as private</button>
            </form>
        @else
            @if(in_array($item->visibility,['unlisted','password']))
                <div class="panel p-5 space-y-2">
                    @php($links = ['f'=>'Share link'] + ($file && $item->cap !== 1 ? ['d'=>'Direct download','raw'=>'Raw link'] : []))
                    @foreach($links as $route=>$label)
                        <div class="flex gap-2 items-end">
                            <label class="flex-1 min-w-0">{{ $label }}<input readonly id="link-{{ $route }}" value="{{ url('/'.$route.'/'.($item->alias ?: $item->code)) }}"></label>
                            <button class="secondary" type="button" data-copy="link-{{ $route }}" aria-label="Copy {{ strtolower($label) }}">Copy</button>
                        </div>
                    @endforeach
                    @if($item->visibility==='password')
                        <p class="hint">Visitors must unlock the share page before opening direct or raw links.</p>
                    @endif
                    <p class="hint">Permanent ID · {{ $item->code }}. The original ID also works when an alias is set.</p>
                </div>
            @endif
            <form class="space-y-5" action="/admin/files/{{ $item->id }}" method="post">
                @csrf
                <section class="panel p-5 space-y-4">
                    <h2>{{ $file ? 'File' : 'Collection' }} details</h2>
                    <label>Name<input name="name" required value="{{ old('name',$item->name) }}"></label>
                    @if($file)
                        <label>Folder<input name="folder" placeholder="Root folder" value="{{ old('folder',dirname($item->path)==='.'?'':dirname($item->path)) }}"></label>
                    @else
                        <fieldset class="space-y-3 max-h-72 overflow-auto p-1">
                            <legend class="font-semibold">Included files</legend>
                            @forelse($files as $choice)
                                <label><input type="checkbox" name="members[]" value="{{ $choice->id }}" @checked(in_array($choice->id,$members))> {{ $choice->path }}</label>
                            @empty
                                <p class="hint">Upload or approve files first.</p>
                            @endforelse
                        </fieldset>
                        <p class="hint">Only shared files appear to visitors. Each member keeps its own restrictions and independent link.</p>
                    @endif
                    <label>Public description<textarea name="description">{{ old('description',$item->description) }}</textarea></label>
                    <label>Tags<input name="tags" value="{{ old('tags',$item->tags) }}"></label>
                    <label>Internal notes<textarea name="notes">{{ old('notes',$item->notes) }}</textarea></label>
                </section>
                <section class="panel p-5 space-y-4">
                    <h2>Sharing</h2>
                    <label>Visibility<select name="visibility">
                        @foreach(['private'=>'Private · owner only','unlisted'=>'Unlisted · anyone with the link','password'=>'Password required','disabled'=>'Disabled'] as $value=>$label)
                            <option value="{{ $value }}" @selected(old('visibility',$item->visibility)===$value)>{{ $label }}</option>
                        @endforeach
                    </select></label>
                    <label>Share password<input name="password" type="password" autocomplete="new-password" placeholder="{{ $item->password_hash ? 'Leave blank to keep current password' : 'At least 8 characters for protected links' }}"></label>
                    <label>Custom alias<input name="alias" value="{{ old('alias',$item->alias) }}" placeholder="Optional · start with a letter"></label>
                    @if($file)
                        <label>Share behavior<select name="delivery">
                            @foreach(['details'=>'File details','preview'=>'Image preview','download'=>'Immediate download'] as $value=>$label)
                                <option value="{{ $value }}" @selected($item->delivery===$value)>{{ $label }}</option>
                            @endforeach
                        </select></label>
                    @else
                        <input type="hidden" name="delivery" value="details">
                    @endif
                    <label>Total download limit<input type="number" min="1" name="cap" placeholder="Unlimited" value="{{ old('cap',$item->cap) }}"></label>
                    <p class="hint">Limits include previous downloads. Limited links always show details and disable previews. Set 1 for a single use. Raw access is unavailable for single-use links.</p>
                    <p class="hint">Current expiration · {{ $item->expires ? date('M j, Y H:i T',$item->expires) : 'Never' }}</p>
                    @include('expiry')
                    <label>When site-wide sharing is off<select name="override">
                        @foreach(['inherit'=>'Follow site settings','soon'=>'Allow during coming soon','maintenance'=>'Allow during maintenance','both'=>'Allow during both'] as $value=>$label)
                            <option value="{{ $value }}" @selected($item->override===$value)>{{ $label }}</option>
                        @endforeach
                    </select></label>
                </section>
                <button class="save">Save changes</button>
            </form>
            @if($file)
                <details class="panel p-5">
                    <summary>Replace contents</summary>
                    <form method="post" action="/admin/files/{{ $item->id }}/replace" enctype="multipart/form-data" class="space-y-4 mt-4">
                        @csrf
                        <p class="hint">Overwrites the stored file immediately. Its name, links, access rules and counters stay the same.</p>
                        <input type="file" aria-label="Replacement file" name="replacement" required>
                        <button class="secondary">Replace file</button>
                    </form>
                </details>
            @endif
        @endif
    @endif
</div>
@endsection

