<div class="grid sm:grid-cols-2 gap-3">
    <label>Expiration<select name="duration">
        @if(isset($item))<option value="keep">Keep current</option>@endif
        @foreach(\App\FileBin::DURATIONS as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
        <option value="custom">Custom date</option>
    </select></label>
    <label>Custom date · {{ config('app.timezone') }}<input type="datetime-local" name="until"></label>
</div>
