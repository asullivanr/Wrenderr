@extends('public')
@push('head')
    @include('markdown-assets')
@endpush
@section('content')
<article class="publication">
    @isset($entry)
        <div class="byline">
            {{ date('d M Y',$entry->published) }}
            @if($entry->category) · {{ $entry->category }} @endif
            @if($entry->updated > $entry->published) · Updated {{ date('d M Y',$entry->updated) }} @endif
        </div>
        {!! \App\Theme::render('public',$prefs['public_theme'],'article',['title'=>$entry->title,'kind'=>$entry->kind,'site'=>$prefs['name']]) !!}
        @if($entry->cover)
            <img class="cover" src="{{ $url }}/media/{{ $entry->cover }}" alt="{{ DB::table('media')->where('token',$entry->cover)->value('alt') }}">
        @endif
        <div class="prose-body">{!! $html !!}</div>
        @if($entry->tags)<p class="byline">{{ $entry->tags }}</p>@endif
    @else
        <h1>Protected entry</h1>
        @if($error)<p role="alert">Incorrect password.</p>@endif
        <form method="post" action="{{ $url }}">
            @csrf
            <label>Entry password <input type="password" name="password" autocomplete="off" required></label>
            <button>Read entry</button>
        </form>
    @endisset
</article>
@endsection
