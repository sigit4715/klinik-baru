{{-- One non-racikan line. Expects $i, $line, $medicines --}}
<div class="row g-2 mb-2 align-items-start rx-row" data-rx-line>
    <div class="col-md-4">
        <select name="prescriptions[{{ $i }}][medicine_id]" class="form-select form-select-sm select2-medicine">
            @include('pages.clinic.pharmacy._medicine_options', ['selected' => $line['medicine_id'] ?? null])
        </select>
        <small class="text-muted" data-rx-stock></small>
    </div>
    <div class="col-md-2">
        <input type="text" inputmode="decimal" name="prescriptions[{{ $i }}][qty]" value="{{ \App\Support\Qty::input($line['qty'] ?? null) }}"
            class="form-control form-control-sm" placeholder="Nilai (10 / 0,5)" autocomplete="off">
    </div>
    <div class="col-md-2">
        @include('pages.clinic.pharmacy._unit_select', ['name' => "prescriptions[{$i}][unit]", 'value' => $line['unit'] ?? '', 'fill' => true])
    </div>
    <div class="col-md-2">
        <input type="text" name="prescriptions[{{ $i }}][dosage]" value="{{ $line['dosage'] ?? '' }}"
            class="form-control form-control-sm" placeholder="Aturan pakai (3 x 1)" maxlength="255">
    </div>
    <div class="col-md-1">
        <input type="text" name="prescriptions[{{ $i }}][notes]" value="{{ $line['notes'] ?? '' }}"
            class="form-control form-control-sm" placeholder="Ket" maxlength="255">
    </div>
    <div class="col-md-1 text-end">
        <button type="button" class="btn btn-sm btn-outline-danger btn-rx-remove" title="Hapus baris">&times;</button>
    </div>
</div>
