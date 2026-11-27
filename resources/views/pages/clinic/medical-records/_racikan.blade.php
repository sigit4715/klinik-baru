{{--
    One racikan (puyer, kapsul racik, salep campur). Expects $i, $line, $medicines, $defaultFee.
    Inputs: racikan[i][name|qty|unit|dosage|notes|fee], racikan[i][components][j][medicine_id|dose|dose_unit|qty|unit]
--}}
@php $components = ($line['components'] ?? []) ?: [[]]; @endphp
<div class="border rounded p-2 mb-2 racikan-block" data-index="{{ $i }}">
    <div class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label small mb-0">Nama Racikan</label>
            <input type="text" name="racikan[{{ $i }}][name]" value="{{ $line['name'] ?? '' }}" class="form-control form-control-sm" placeholder="Puyer batuk pilek" maxlength="100"></div>
        <div class="col-md-2"><label class="form-label small mb-0">Jumlah (nilai)</label>
            <input type="text" inputmode="decimal" name="racikan[{{ $i }}][qty]" value="{{ \App\Support\Qty::input($line['qty'] ?? 10) }}" class="form-control form-control-sm" autocomplete="off"></div>
        <div class="col-md-2"><label class="form-label small mb-0">Satuan</label>
            @include('pages.clinic.pharmacy._unit_select', ['name' => "racikan[{$i}][unit]", 'value' => ($line['unit'] ?? '') ?: config('pharmacy.racikan_unit')])</div>
        <div class="col-md-2"><label class="form-label small mb-0">Aturan Pakai</label>
            <input type="text" name="racikan[{{ $i }}][dosage]" value="{{ $line['dosage'] ?? '' }}" class="form-control form-control-sm" placeholder="3 x 1 bungkus" maxlength="255"></div>
        <div class="col-md-2"><label class="form-label small mb-0">Biaya Racik (Rp)</label>
            <input type="number" name="racikan[{{ $i }}][fee]" value="{{ $line['fee'] ?? $defaultFee }}" class="form-control form-control-sm" min="0" step="1"></div>
        <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger btn-rx-remove-racikan" title="Hapus racikan">&times;</button></div>
        <div class="col-12"><input type="text" name="racikan[{{ $i }}][notes]" value="{{ $line['notes'] ?? '' }}" class="form-control form-control-sm" placeholder="Keterangan (mis. sesudah makan, habiskan)" maxlength="255"></div>
    </div>
    <div class="row g-2 mt-2 d-none d-md-flex">
        <div class="col-md-3 rx-col-label">Nama bahan / obat asal</div>
        <div class="col-md-2 rx-col-label">Dosis per {{ strtolower(($line['unit'] ?? '') ?: config('pharmacy.racikan_unit')) }}</div>
        <div class="col-md-2 rx-col-label">Satuan dosis</div>
        <div class="col-md-2 rx-col-label">Qty total (potong stok)</div>
        <div class="col-md-2 rx-col-label">Satuan qty</div>
    </div>
    <div class="racikan-components">
        @foreach($components as $j => $component)
            @include('pages.clinic.medical-records._racikan_component', ['component' => $component])
        @endforeach
    </div>
    <button type="button" class="btn btn-sm btn-link px-0 btn-rx-add-component"><i class="uil uil-plus"></i> Tambah bahan</button>
</div>
