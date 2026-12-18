<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $title }} · {{ $prefs['name'] }}</title>
    @if(isset($prefs['images']['icon']))<link rel="icon" href="/branding/icon">@endif
    <link rel="stylesheet" href="/palette.css">
    <link rel="stylesheet" href="/assets/site.css">
    <script src="/assets/site.js" defer></script>
    @if(!$prefs['maintenance'] && $prefs['mode'] !== 'coming-soon')
        <link rel="alternate" type="application/rss+xml" title="{{ $prefs['name'] }}" href="/rss.xml">
    @endif
    @stack('head')
</head>
<body id="top">
<a href="#main" class="skip-link">Skip to content</a>
<header>
    <a href="/" class="brand">@if(isset($prefs['images']['logo']))<img src="/branding/logo" alt="">@endif{{ $prefs['name'] }}</a>
    @unless($prefs['maintenance'])
        <nav aria-label="Main">@include('links', ['text' => $prefs['navigation']])
            @if($prefs['mode'] !== 'coming-soon')
                <a href="/blog">Blog</a>
                @foreach(DB::table('entries')->where(['kind'=>'page','status'=>'published','navigation'=>true])->orderBy('title')->get(['title','slug']) as $link)
                    <a href="/pages/{{ $link->slug }}">{{ $link->title }}</a>
                @endforeach
            @endif
        </nav>
    @endunless
    <select aria-label="Color scheme" id="scheme">
        <option value="auto">System</option><option value="light">Light</option><option value="dark">Dark</option>
    </select>
</header>
<main id="main" tabindex="-1">
    @yield('content')
</main>
<footer>
    {!! \App\Theme::render('public', $prefs['public_theme'], 'footer', ['footer'=>$prefs['footer'] ?: $prefs['name'], 'site'=>$prefs['name']]) !!}
    @unless($prefs['maintenance'])
        <nav aria-label="Footer">@include('links', ['text'=>$prefs['footer_links']])</nav>
    @endunless
    <a href="#top">Back to top ↑</a>
</footer>
</body>
</html>

