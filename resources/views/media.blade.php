@extends('admin')
@section('content')
<div class="editor space-y-5">
    <h1 class="text-3xl font-semibold">Media</h1>
    <p class="hint">Images for posts and pages stay separate from the File-bin. Insert them from the writing editor.</p>
    @include('file-notices')
    <form class="panel p-5 grid gap-4 md:grid-cols-2" action="/admin/media" method="post" enctype="multipart/form-data">
        @csrf
        <label>JPEG, GIF, PNG or WebP · up to 5 MiB<input name="image" type="file" accept="image/png,image/gif,image/jpeg,image/webp" required></label>
        <label>Alternative text<input name="alt" maxlength="200" required></label>
        <button class="save">Upload image</button>
    </form>
    <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach($items as $image)
            <div class="panel p-4 space-y-3 min-w-0">
                <img class="w-full h-40 object-contain" loading="lazy" src="/admin/media/{{ $image->token }}" alt="{{ $image->alt }}">
                <form class="space-y-3" method="post" action="/admin/media/{{ $image->token }}">
                    @csrf
                    <label>Name<input name="name" value="{{ $image->name }}" required></label>
                    <label>Alternative text<input name="alt" value="{{ $image->alt }}" required></label>
                    <button class="secondary">Save details</button>
                </form>
                @if(in_array($image->token,$used))
                    <p class="hint">In use</p>
                @else
                    <form method="post" action="/admin/media/{{ $image->token }}/remove">
                        @csrf<button class="underline text-sm">Remove from library</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
    @if($items->previousPageUrl())<a class="underline mr-4" href="{{ $items->previousPageUrl() }}">Previous</a>@endif
    @if($items->nextPageUrl())<a class="underline" href="{{ $items->nextPageUrl() }}">Next</a>@endif
</div>
@endsection
