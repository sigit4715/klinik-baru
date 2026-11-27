{{-- One racikan ingredient. Expects $i (racikan index), $j, $component, $medicines --}}
<div class="row g-2 mb-1 align-items-start component-row" data-rx-line>
    <div class="col-md-3">
        <select name="racikan[{{ $i }}][components][{{ $j }}][medicine_id]" class="form-select form-select-sm select2-medicine">
            @include('pages.clinic.pharmacy._medicine_options', ['selected' => $component['medicine_id'] ?? null])
        </select>
        <small class="text-muted" data-rx-stock></small>
    </div>
    <div class="col-md-2">
        <input type="text" inputmode="decimal" name="racikan[{{ $i }}][components][{{ $j }}][dose]" value="{{ \App\Support\Qty::input($component['dose'] ?? null, 4) }}"
            class="form-control form-control-sm" placeholder="Dosis (0,25)" autocomplete="off">
    </div>
    <div class="col-md-2">
        @include('pages.clinic.pharmacy._unit_select', ['name' => "racikan[{$i}][components][{$j}][dose_unit]", 'value' => $component['dose_unit'] ?? '', 'placeholder' => 'Satuan dosis'])
    </div>
    <div class="col-md-2">
        <input type="text" inputmode="decimal" name="racikan[{{ $i }}][components][{{ $j }}][qty]" value="{{ \App\Support\Qty::input($component['qty'] ?? null) }}"
            class="form-control form-control-sm" placeholder="Qty (2,5)" autocomplete="off">
    </div>
    <div class="col-md-2">
        @include('pages.clinic.pharmacy._unit_select', ['name' => "racikan[{$i}][components][{$j}][unit]", 'value' => $component['unit'] ?? '', 'fill' => true])
    </div>
    <div class="col-md-1 text-end">
        <button type="button" class="btn btn-sm btn-outline-danger btn-rx-remove-component" title="Hapus bahan">&times;</button>
    </div>
</div>
