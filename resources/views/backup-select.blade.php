<fieldset class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
    <legend class="font-semibold mb-3">Include</legend>
    @foreach (\App\BackupData::GROUPS as $key=>$label)
        @if ((!isset($available) || in_array($key,$available,true)) && (!$fresh || $key!=='authentication'))
            <label><input type="checkbox" name="groups[]" value="{{ $key }}">{{ $label }}</label>
        @endif
    @endforeach
</fieldset>
