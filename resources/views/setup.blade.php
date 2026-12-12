@extends('layout')
@section('content')
<h1 class="font-serif text-4xl mb-3">Set up your site</h1>
<p>Choose your site details and create the owner password. You can run setup only once.</p>
@if ($errors->any())
    <ul role="alert" class="my-5 text-red-700 dark:text-red-300">
        @foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach
    </ul>
@endif
<form method="post" action="/setup" class="mt-7 space-y-5">
    @csrf
    <label>Setup token
        <span class="block font-normal mt-1">Copy the token from setup.token in your configuration folder.</span>
        <input type="password" name="setup_token" autocomplete="off" required>
    </label>
    <div class="grid sm:grid-cols-2 gap-5">
        <label>Site name<input name="site_name" value="{{ old('site_name') }}" maxlength="120" required></label>
        <label>Site URL<input type="url" name="url" value="{{ old('url') }}" placeholder="https://example.org" required></label>
        <label>Timezone<select name="timezone">
            @foreach ($zones as $zone)<option @selected(old('timezone', 'UTC') === $zone)>{{ $zone }}</option>@endforeach
        </select></label>
        <label>Homepage mode<select name="homepage">
            @foreach ($modes as $id => $label)<option value="{{ $id }}" @selected(old('homepage') === $id)>{{ $label }}</option>@endforeach
        </select></label>
    </div>
    <fieldset x-data="{ visible: false }" class="border-t border-slate-400/50 pt-5">
        <div class="flex justify-between gap-3 mb-4 text-sm">
            <span>Use at least 12 characters, up to 72 bytes.</span>
            <button type="button" hidden x-bind:hidden="false" class="underline" @click="visible = !visible" x-text="visible ? 'Hide passwords' : 'Show passwords'"></button>
        </div>
        <div class="grid sm:grid-cols-2 gap-5">
            @foreach (['password' => 'Owner password', 'password_confirmation' => 'Confirm password'] as $name => $label)
                <label>{{ $label }}<input type="password" :type="visible ? 'text' : 'password'" name="{{ $name }}" minlength="12" autocomplete="new-password" required></label>
            @endforeach
        </div>
    </fieldset>
    <button class="w-full rounded-lg bg-violet-700 text-white py-3 font-semibold hover:bg-violet-800">Create site</button>
</form>
@endsection
