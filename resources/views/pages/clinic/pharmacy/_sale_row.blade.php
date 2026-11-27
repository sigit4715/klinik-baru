{{-- One sale line: |Nama obat|Nilai|Satuan|Aturan pakai|Harga|Subtotal|. Expects $i, $line, $medicines --}}
<tr class="sale-row" data-rx-line>
    <td style="min-width: 240px;">
        <select name="items[{{ $i }}][medicine_id]" class="form-select form-select-sm select2-medicine">
            @include('pages.clinic.pharmacy._medicine_options', ['selected' => $line['medicine_id'] ?? null])
        </select>
        <small class="text-muted" data-rx-stock></small>
    </td>
    <td style="width: 110px;">
        <input type="text" inputmode="decimal" name="items[{{ $i }}][qty]" value="{{ \App\Support\Qty::input($line['qty'] ?? null) }}"
            class="form-control form-control-sm sale-qty" placeholder="0,5" autocomplete="off">
    </td>
    <td style="min-width: 150px;">
        @include('pages.clinic.pharmacy._unit_select', ['name' => "items[{$i}][unit]", 'value' => $line['unit'] ?? '', 'fill' => true])
    </td>
    <td style="min-width: 170px;">
        <input type="text" name="items[{{ $i }}][dosage]" value="{{ $line['dosage'] ?? '' }}" class="form-control form-control-sm" placeholder="3 x 1 sesudah makan" maxlength="255">
    </td>
    <td style="width: 130px;">
        <input type="number" name="items[{{ $i }}][price]" value="{{ $line['price'] ?? '' }}" class="form-control form-control-sm sale-price" min="0" step="1" placeholder="Harga">
    </td>
    <td class="text-end sale-subtotal text-nowrap" style="width: 120px;">Rp 0</td>
    <td style="width: 40px;"><button type="button" class="btn btn-sm btn-outline-danger btn-sale-remove" title="Hapus baris">&times;</button></td>
</tr>
