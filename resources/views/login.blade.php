@extends('layout')
@section('title', 'Owner sign-in')
@section('content')
<div class="max-w-md">
    <h1 class="font-serif text-4xl mb-3">Owner sign-in</h1>
    <p class="text-slate-600 dark:text-slate-300">Enter your site password to open the dashboard.</p>
    @isset($message)<p role="alert" class="mt-4 text-red-700 dark:text-red-300">{{ $message }}</p>@endisset
    <form method="post" action="/admin/login" class="mt-7 space-y-5">
        @csrf
        <label>Owner password<input type="password" name="password" autocomplete="current-password" required></label>
        <button class="w-full rounded-lg bg-violet-700 text-white py-3 font-semibold hover:bg-violet-800">Sign in</button>
    </form>
</div>
@endsection
