@extends('public', ['title'=>$page['title']])
@section('content')
@php
    use App\Appearance;
    use App\Theme;
    $theme = $prefs['public_theme'];
    $artwork = $mode === 'coming-soon' && isset($prefs['images']['background']);
@endphp

    <div class="hero {{ $mode }}">
        <div class="intro">
            @if($mode === 'personal' && isset($prefs['images']['avatar']))
                <img class="avatar" src="/branding/avatar" alt="{{ $prefs['name'] }}">
            @endif
            {!! Theme::render('public', $theme, 'hero', ['title'=>$page['title'], 'message'=>$page['message'], 'site'=>$prefs['name'], 'mode'=>$mode]) !!}
            @if($mode === 'coming-soon' && $prefs['launch'])
                @php($date = new DateTimeImmutable($prefs['launch']))
                @if($date->getTimestamp() > time())
                    <time datetime="{{ $date->format(DATE_ATOM) }}">{{ $date->format('F j, Y · H:i T') }}</time>
                @endif
            @endif
            @if($page['links'])<div class="links">@include('links', ['text'=>$page['links']])</div>@endif
        </div>
        @if($artwork)
            <img class="art" src="/branding/background" alt="">
        @elseif($mode !== 'blog')
            <svg class="art" aria-hidden="true" viewBox="0 0 400 400" fill="none">
                <defs><clipPath id="sky"><circle cx="200" cy="200" r="192"/></clipPath></defs>
                <g clip-path="url(#sky)">
                    <circle cx="200" cy="200" r="192" fill="currentColor" opacity=".07"/>
                    <circle cx="245" cy="133" r="68" fill="currentColor" opacity=".82"/>
                    <path d="M0 160 Q100 100 205 190 T400 175 V400H0Z" class="paper"/>
                    @for($i=0;$i<43;$i++)
                        <path transform="translate(0 {{ $i*5 }})" d="M-5 160 Q100 {{ 100+$i*3 }} 205 190 T410 {{ 175-$i*2 }}" stroke="currentColor" opacity=".44"/>
                    @endfor
                    <path d="M0 290 C120 320 260 130 410 202 V400H0Z" class="paper"/>
                    @for($i=0;$i<36;$i++)
                        <path transform="translate(0 {{ $i*6 }})" d="M0 290 C120 {{ 320-$i*4 }} 260 {{ 130+$i*4 }} 410 202" stroke="currentColor" stroke-width="1.5"/>
                    @endfor
                    <path d="M95 91q14 -3 20 8q4 -14 22 -15 M133 66q9 -2 14 5q4 -9 15 -10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                </g>
            </svg>
        @endif
    </div>
    @if($posts)
        @include('feed')
    @endif
    @foreach($sections as $section)
        <section>
            {!! Theme::render('public', $theme, 'section', ['title'=>$section['title'], 'message'=>$section['message']]) !!}
            @if($section['links'])<div class="links">@include('links', ['text'=>$section['links']])</div>@endif
        </section>
    @endforeach
@endsection
