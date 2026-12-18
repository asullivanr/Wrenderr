@extends('admin')
@section('content')
<div class="editor space-y-5">
    <h1 class="text-3xl font-semibold tracking-tight">Recycle bin</h1>
    <p>Items stay here until you remove them. Writing returns to drafts and shares return as private.</p>
    @if(session('notice'))<p role="status">{{ session('notice') }}</p>@endif
    @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
    <nav class="flex flex-wrap gap-2" aria-label="Filter by type">
        @foreach([''=>'All']+\App\RecycleBin::TYPES as $key=>$name)
            <a href="/admin/bin{{ $key ? '?type='.$key : '' }}" class="rounded-lg px-3 py-2 {{ ($type??'')===$key ? 'bg-violet-700 text-white':'underline' }}">{{ $name }}</a>
        @endforeach
    </nav>
    @if($items->isEmpty())
        <p class="panel p-6">No deleted items in this view.</p>
    @else
        <form method="post" action="/admin/bin" class="panel divide-y divide-slate-400/30" x-data>
            @csrf
            <label class="p-4"><input type="checkbox" @change="$el.form.querySelectorAll('[data-item]').forEach(item => item.checked = $el.checked)">Select this page</label>
            @foreach($items as $row)
                <label class="p-4 wrap-anywhere"><input type="checkbox" data-item name="items[]" value="{{ $row->kind }}:{{ $row->ref }}">{{ $row->label }} <span class="hint">({{ $row->kind }})</span></label>
            @endforeach
            <div class="p-4"><button class="save" name="action" value="restore">Restore selected</button></div>
            <details class="p-4">
                <summary>Permanently delete</summary>
                <label class="my-4"><input type="checkbox" name="confirm" value="1">I understand selected records and their file or media bytes will be erased.</label>
                <button class="rounded-lg bg-red-700 text-white p-3" name="action" value="delete">Delete selected forever</button>
            </details>
        </form>
        {{ $items->links() }}
    @endif
</div>
@endsection
