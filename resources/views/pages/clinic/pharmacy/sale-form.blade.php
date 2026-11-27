@section('title', $title)
@section('description', $description)
@extends('layout.app')
@section('content')
    @php
        $locale = app()->getLocale();
        $external = $type === 'external';
        $lines = old('items', [[]]);
    @endphp
    @include('pages.clinic.pharmacy._assets')
    <div class="container-fluid">
        <div class="breadcrumb-main d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h4 class="breadcrumb-title mb-0">{{ $title }}</h4>
            <a href="{{ route('clinic.pharmacy.dashboard', [$locale, 'tab' => $type]) }}" class="btn btn-sm btn-outline-secondary"><i class="uil uil-arrow-left me-1"></i>Kembali</a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <form method="POST" action="{{ route('clinic.pharmacy.sales.store', [$locale, $type]) }}" id="saleForm">
            @csrf
            <div class="card mb-3">
                <div class="card-header">{{ $external ? 'Data Resep Luar' : 'Data Pembeli' }}</div>
                <div class="card-body row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">{{ $external ? 'Nama Pasien' : 'Nama Pembeli' }} @if($external)<span class="text-danger">*</span>@endif</label>
                        <input type="text" name="buyer_name" class="form-control" maxlength="255" value="{{ old('buyer_name') }}" @required($external) placeholder="{{ $external ? '' : 'Opsional' }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">No. HP</label>
                        <input type="text" name="buyer_phone" class="form-control" maxlength="30" value="{{ old('buyer_phone') }}">
                    </div>
                    @if($external)
                        <div class="col-md-5 mb-3">
                            <label class="form-label">Nama Dokter Peresep <span class="text-danger">*</span></label>
                            <input type="text" name="prescriber_name" class="form-control" maxlength="255" value="{{ old('prescriber_name') }}" required placeholder="dr. ...">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Faskes Peresep</label>
                            <input type="text" name="prescriber_facility" class="form-control" maxlength="255" value="{{ old('prescriber_facility') }}" placeholder="RS / Klinik / Praktik">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">No. Resep</label>
                            <input type="text" name="prescription_number" class="form-control" maxlength="100" value="{{ old('prescription_number') }}">
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="form-label">Tanggal Resep</label>
                            <input type="date" name="prescription_date" class="form-control" max="{{ today()->toDateString() }}" value="{{ old('prescription_date') }}">
                        </div>
                    @endif
                    <div class="col-md-{{ $external ? 3 : 5 }} mb-3">
                        <label class="form-label">Catatan</label>
                        <input type="text" name="notes" class="form-control" maxlength="500" value="{{ old('notes') }}">
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>{{ $external ? 'Obat dari Resep Luar' : 'Obat yang Dijual' }}</span>
                    <small class="text-muted">Nilai boleh desimal (0,5 / 2.5). Harga = harga per satuan, terisi dari harga jual dan bisa diubah.</small>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-2">
                            <thead class="bg-light">
                                <tr><th>Nama Obat</th><th>Nilai</th><th>Satuan</th><th>Aturan Pakai</th><th>Harga (Rp)</th><th class="text-end">Subtotal</th><th></th></tr>
                            </thead>
                            <tbody id="saleLines">
                                @foreach($lines as $i => $line)
                                    @include('pages.clinic.pharmacy._sale_row', ['i' => $i, 'line' => $line])
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddLine"><i class="uil uil-plus"></i> Tambah Obat</button>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-6 offset-lg-6">
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><strong id="sumSubtotal">Rp 0</strong></div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span>Diskon (Rp)</span>
                                <input type="number" name="discount" id="discount" class="form-control form-control-sm w-50 text-end" min="0" step="1" value="{{ old('discount', 0) }}">
                            </div>
                            <div class="d-flex justify-content-between mb-3 fs-5"><span>Total</span><strong id="sumTotal">Rp 0</strong></div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label small mb-0">Metode Bayar</label>
                                    <select name="payment_method" id="paymentMethod" class="form-select form-select-sm">
                                        @foreach($methods as $key => $label)<option value="{{ $key }}" @selected(old('payment_method', 'cash') === $key)>{{ $label }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-6" id="cashBox">
                                    <label class="form-label small mb-0">Uang Diterima (Rp)</label>
                                    <input type="number" name="cash_received" id="cashReceived" class="form-control form-control-sm text-end" min="0" step="1" value="{{ old('cash_received') }}">
                                </div>
                            </div>
                            <div class="d-flex justify-content-between mb-3" id="changeRow"><span>Kembalian</span><strong id="sumChange">Rp 0</strong></div>
                            <button type="submit" class="btn btn-success w-100"><i class="uil uil-check-circle me-1"></i>Simpan &amp; Bayar</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const rowTemplate = @js(view('pages.clinic.pharmacy._sale_row', ['i' => '__I__', 'line' => [], 'medicines' => $medicines])->render());
            let seq = {{ count($lines) + 100 }};
            const body = document.getElementById('saleLines');
            const rp = v => 'Rp ' + Math.round(v).toLocaleString('id-ID');
            const num = v => parseFloat(String(v || '').replace(/\s/g, '').replace(',', '.')) || 0;

            function recalc() {
                let subtotal = 0;
                body.querySelectorAll('.sale-row').forEach(row => {
                    const line = num(row.querySelector('.sale-qty').value) * num(row.querySelector('.sale-price').value);
                    row.querySelector('.sale-subtotal').textContent = rp(line);
                    subtotal += line;
                });
                const discount = num(document.getElementById('discount').value);
                const total = Math.max(0, subtotal - discount);
                const cash = document.getElementById('paymentMethod').value === 'cash';
                document.getElementById('sumSubtotal').textContent = rp(subtotal);
                document.getElementById('sumTotal').textContent = rp(total);
                document.getElementById('cashBox').classList.toggle('d-none', !cash);
                document.getElementById('changeRow').classList.toggle('d-none', !cash);
                document.getElementById('sumChange').textContent = rp(Math.max(0, num(document.getElementById('cashReceived').value) - total));
            }

            document.getElementById('btnAddLine').addEventListener('click', () => {
                const wrap = document.createElement('tbody');
                wrap.innerHTML = rowTemplate.replaceAll('__I__', seq++).trim();
                const row = wrap.firstElementChild;
                body.appendChild(row);
                Farmasi.init(row);
            });
            body.addEventListener('click', e => {
                if (e.target.closest('.btn-sale-remove')) {
                    e.target.closest('.sale-row').remove();
                    recalc();
                }
            });
            // Choosing a medicine fills the price with its sell price
            body.addEventListener('rx:medicine', e => {
                const price = e.target.querySelector('.sale-price');
                price.value = e.detail.option.dataset.price || 0;
                const qty = e.target.querySelector('.sale-qty');
                if (!qty.value) qty.value = 1;
                recalc();
            });
            document.getElementById('saleForm').addEventListener('input', recalc);
            document.getElementById('paymentMethod').addEventListener('change', recalc);
            recalc();
        })();
    </script>
@endpush
