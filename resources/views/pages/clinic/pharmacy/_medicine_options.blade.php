{{--
    <option>s for a medicine select. Expects $medicines, optional $selected.
    Unavailable medicines (archived, inactive, out of stock) only appear when they are the selected one.
--}}
@php $selected = (string) ($selected ?? ''); @endphp
<option value="">Pilih obat...</option>
@foreach($medicines as $med)
    @php $unavailable = $med->trashed() || $med->status !== 'active' || $med->stock <= 0; @endphp
    @continue($unavailable && $selected !== (string) $med->id)
    <option value="{{ $med->id }}" data-unit="{{ $med->unit }}" data-price="{{ (float) $med->sell_price }}"
        data-stock="{{ \App\Support\Qty::format($med->stock) }}" @selected($selected === (string) $med->id)>
        {{ $med->name }} (Stok: {{ \App\Support\Qty::format($med->stock) }} {{ $med->unit }}){{ $unavailable ? ' - tidak tersedia' : '' }}
    </option>
@endforeach
