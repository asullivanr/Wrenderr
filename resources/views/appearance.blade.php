@extends('admin')
@section('content')
@php
    use App\Appearance;
    use App\Theme;
    $values = old() ? array_replace_recursive($prefs, old()) : $prefs;
@endphp
<form action="/admin/appearance" method="post" enctype="multipart/form-data" class="space-y-5 editor" x-data="{ mode: '' }">
    @csrf
    <header class="flex items-center flex-wrap justify-between gap-3">
        <div>
            <div class="font-semibold text-3xl tracking-tight">{!! Theme::render('admin', $prefs['admin_theme'], 'heading', ['title'=>$title, 'site'=>$prefs['name']]) !!}</div>
            <p class="mt-2 text-sm">Changes go live when you save.</p>
        </div>
        <button class="save">Save changes</button>
    </header>
    @if(session('notice'))<p role="status" class="bg-emerald-100 text-emerald-950 p-3 rounded-lg">{{ session('notice') }} <a href="/" class="underline">View website</a></p>@endif
    @if($errors->any())
        <ul role="alert" class="text-red-700 dark:text-red-300">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif
    <section class="panel p-5 space-y-4">
        <h2>Homepage</h2>
        <div class="grid sm:grid-cols-2 gap-4">
            <label>Site name<input name="name" maxlength="120" required value="{{ $values['name'] }}"></label>
            <label>Homepage mode<select name="mode" x-init="mode = $el.value" @change="mode = $el.value">
                @foreach($modes as $key=>$label)<option value="{{ $key }}" @selected($values['mode']===$key)>{{ $label }}</option>@endforeach
            </select></label>
        </div>
        <p class="hint">Switch modes to edit each page. All four keep their own content. For links, use one line per destination in the format <code>Label | https://example.org</code>.</p>
        @foreach($modes as $key=>$label)
            @php($page = $values['pages'][$key])
            <div x-show="mode === '{{ $key }}'" class="space-y-4">
                <h3 class="font-semibold">{{ $label }}</h3>
                @if($key==='blog')<p class="hint">This introduction appears above published posts at /blog and on the Blog homepage.</p>@endif
                <label>Page title<input name="pages[{{ $key }}][title]" maxlength="150" value="{{ $page['title'] }}"></label>
                <label>{{ $key==='personal' ? 'Biography' : 'Message' }}<textarea rows="3" name="pages[{{ $key }}][message]">{{ $page['message'] }}</textarea></label>
                <label>Featured links<textarea name="pages[{{ $key }}][links]">{{ $page['links'] }}</textarea></label>
                @if($key==='coming-soon')
                    <label>Optional countdown · {{ config('app.timezone') }}<input type="datetime-local" name="launch" value="{{ $values['launch'] }}"></label>
                    <p class="hint">The timer disappears at the chosen time. Switch modes manually to launch.</p>
                @endif
                @foreach($page['sections'] as $i=>$section)
                    @php($prefix = "pages[$key][sections][$i]")
                    <details class="border-t border-slate-400/40 pt-4" @if($errors->has("pages.$key.sections.$i.*")) open @endif>
                        <summary>Section {{ $i+1 }} · {{ $section['title'] ?: ($section['enabled'] ? 'Enabled' : 'Disabled') }}</summary>
                        <div class="grid gap-4 mt-4">
                            <div class="grid sm:grid-cols-2 gap-4 items-center">
                                <label><input type="hidden" name="{{ $prefix }}[enabled]" value="0"><input type="checkbox" name="{{ $prefix }}[enabled]" value="1" @checked($section['enabled'])> Show section</label>
                                <label>Position<select name="{{ $prefix }}[position]">
                                    @foreach([1,2,3] as $n)<option @selected(($section['position'] ?? $i+1)==$n)>{{ $n }}</option>@endforeach
                                </select></label>
                            </div>
                            <label>Heading<input name="{{ $prefix }}[title]" value="{{ $section['title'] }}"></label>
                            <label>Text<textarea name="{{ $prefix }}[message]">{{ $section['message'] }}</textarea></label>
                            <label>Links<textarea name="{{ $prefix }}[links]">{{ $section['links'] }}</textarea></label>
                        </div>
                    </details>
                @endforeach
            </div>
        @endforeach
    </section>
    <details class="panel p-5" @if($errors->any()) open @endif>
        <summary>Branding &amp; artwork</summary>
        <p class="hint mt-3">PNG, JPEG or WebP up to 1 MB and 4096 × 4096 pixels each. Square artwork works best.</p>
        <div class="grid md:grid-cols-2 gap-5 mt-4">
            @foreach(Appearance::IMAGES as $role=>$label)
                <div class="min-w-0">
                    <label>{{ $label }}<input type="file" accept="image/png,image/jpeg,image/webp" name="{{ $role }}"></label>
                    @if(isset($prefs['images'][$role]))<label class="mt-2"><input type="checkbox" name="remove_{{ $role }}" value="1"> Remove current image</label>@endif
                </div>
            @endforeach
        </div>
    </details>
    <details class="panel p-5" @if($errors->any()) open @endif>
        <summary>Colors &amp; typography</summary>
        <div class="grid sm:grid-cols-2 gap-4 mt-4">
            @foreach(['light'=>'Light background','dark'=>'Dark background','accent'=>'Light accent','night'=>'Dark accent'] as $key=>$label)
                <label>{{ $label }}<input type="color" name="colors[{{ $key }}]" value="{{ $values['colors'][$key] }}"></label>
            @endforeach
            @foreach(['heading'=>'Headings','body'=>'Body text'] as $field=>$label)
                <label>{{ $label }}<select name="{{ $field }}">
                    @foreach(Appearance::FONTS as $key=>$font)<option value="{{ $key }}" @selected($values[$field]===$key)>{{ $font }}</option>@endforeach
                </select></label>
            @endforeach
        </div>
    </details>
    <details class="panel p-5" @if($errors->any()) open @endif>
        <summary>Navigation &amp; footer</summary>
        <div class="grid gap-4 mt-4">
            <p class="hint">Use one Label | https://example.org per line. Links appear in the order entered.</p>
            <label>Navigation links<textarea name="navigation">{{ $values['navigation'] }}</textarea></label>
            <label>Footer text<input name="footer" placeholder="Site name" value="{{ $values['footer'] }}"></label>
            <label>Footer links<textarea name="footer_links">{{ $values['footer_links'] }}</textarea></label>
        </div>
    </details>
    <details class="panel p-5" @if($errors->any()) open @endif>
        <summary>Themes</summary>
        <div class="grid sm:grid-cols-2 gap-4 mt-4">
            @foreach(['public','admin'] as $area)
                <label>{{ ucfirst($area) }} theme<select name="{{ $area }}_theme">
                    @foreach(Theme::choices($area) as $name)<option @selected($values[$area.'_theme']===$name)>{{ $name }}</option>@endforeach
                </select></label>
            @endforeach
        </div>
        <p class="hint mt-3">Add theme folders to themes/public or themes/admin on the host, then reload this page.</p>
    </details>
    <section class="panel p-5 space-y-4">
        <h2>Maintenance</h2>
        <label><input type="hidden" name="maintenance" value="0"><input type="checkbox" name="maintenance" value="1" @checked($values['maintenance'])> Replace the homepage with a maintenance notice</label>
        @foreach(['disable_soon'=>'Disable shares during coming soon','disable_maintenance'=>'Disable shares during maintenance'] as $option=>$label)
            <label><input type="hidden" name="{{ $option }}" value="0"><input type="checkbox" name="{{ $option }}" value="1" @checked($values[$option])> {{ $label }}</label>
        @endforeach
        <label>Visitor message<textarea name="notice">{{ $values['notice'] }}</textarea></label>
        <p class="hint">You can still sign in and edit the site while maintenance is on.</p>
    </section>
    <button class="save">Save changes</button>
</form>
@endsection

