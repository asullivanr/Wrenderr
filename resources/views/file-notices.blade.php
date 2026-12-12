@if(session('notice'))<p role="status" class="p-3 rounded-lg bg-emerald-100 text-emerald-950">{{ session('notice') }}</p>@endif
@if($errors->any())
    <ul role="alert" class="text-red-700 dark:text-red-300">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
@endif
