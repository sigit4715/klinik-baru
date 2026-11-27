{{--
    Satuan dropdown with type-ahead search. Expects $name; optional $value, $placeholder, $fill (true = filled
    from the chosen medicine of the same line), $required.
--}}
@php $value = (string) ($value ?? ''); @endphp
<select name="{{ $name }}" class="form-select form-select-sm select2-unit" data-placeholder="{{ $placeholder ?? 'Satuan' }}"
    @if($fill ?? false) data-rx-unit @endif @required($required ?? false)>
    <option value=""></option>
    @foreach(\App\Support\Qty::units($value) as $unit)
        <option value="{{ $unit }}" @selected($value === $unit)>{{ $unit }}</option>
    @endforeach
</select>
