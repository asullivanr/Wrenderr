@foreach(\App\Appearance::links($text) as $link)
    <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
@endforeach
