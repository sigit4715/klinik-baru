@section('title', $title)
@section('description', $description)
@extends('layout.app')
@section('content')
    @php
        $locale = app()->getLocale();
        $payment = $sale->payment;
        $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
        $qty = fn ($v) => \App\Support\Qty::format($v);
    @endphp
    <div class="container-fluid">
        <div class="breadcrumb-main d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h4 class="breadcrumb-title mb-0">{{ $sale->typeLabel() }} <code class="fs-6">{{ $payment?->invoice_number }}</code></h4>
            <div class="d-flex gap-2">
                <a href="{{ route('clinic.pharmacy.sales.print', [$locale, $sale->id]) }}" target="_blank" class="btn btn-sm btn-info"><i class="uil uil-print me-1"></i>Cetak Struk</a>
                <a href="{{ route('clinic.pharmacy.sales.print', [$locale, $sale->id, 'paper' => 'a4']) }}" target="_blank" class="btn btn-sm btn-outline-info">Invoice A4</a>
                @if($payment && $payment->refundableAmount() > 0)
                    @can('payments.refund')
                        <a href="{{ route('clinic.payments.refund-form', [$locale, $payment->id]) }}" class="btn btn-sm btn-outline-danger"><i class="uil uil-redo me-1"></i>Refund</a>
                    @endcan
                @endif
                <a href="{{ route('clinic.pharmacy.sales.create', [$locale, $sale->type]) }}" class="btn btn-sm btn-primary"><i class="uil uil-plus me-1"></i>Transaksi Baru</a>
                <a href="{{ route('clinic.pharmacy.dashboard', [$locale, 'tab' => $sale->type, 'date' => $sale->created_at->toDateString()]) }}" class="btn btn-sm btn-outline-secondary">Kembali</a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success"><i class="uil uil-check-circle me-1"></i>{{ session('success') }}</div>
        @endif

        <div class="row">
            <div class="col-lg-4 mb-3">
                <div class="card h-100">
                    <div class="card-body small">
                        <table class="table table-sm table-borderless mb-0">
                            <tr><th class="text-muted ps-0">Tanggal</th><td>{{ $sale->created_at->format('d/m/Y H:i') }}</td></tr>
                            <tr><th class="text-muted ps-0">{{ $sale->type === 'external' ? 'Pasien' : 'Pembeli' }}</th><td>{{ $sale->buyer_name ?: 'Pembeli umum' }} {{ $sale->buyer_phone ? '· ' . $sale->buyer_phone : '' }}</td></tr>
                            @if($sale->type === 'external')
                                <tr><th class="text-muted ps-0">Dokter</th><td>{{ $sale->prescriber_name }}</td></tr>
                                <tr><th class="text-muted ps-0">Faskes</th><td>{{ $sale->prescriber_facility ?: '-' }}</td></tr>
                                <tr><th class="text-muted ps-0">No. Resep</th><td>{{ $sale->prescription_number ?: '-' }} {{ $sale->prescription_date ? '(' . $sale->prescription_date->format('d/m/Y') . ')' : '' }}</td></tr>
                            @endif
                            <tr><th class="text-muted ps-0">Petugas</th><td>{{ $payment?->cashier?->name ?? $sale->creator?->name }}</td></tr>
                            <tr><th class="text-muted ps-0">Metode</th><td>{{ strtoupper($payment?->payment_method ?? '-') }}</td></tr>
                            <tr><th class="text-muted ps-0">Status</th><td><span class="badge {{ $payment?->status === 'paid' ? 'bg-success' : 'bg-secondary' }}">{{ $payment?->statusLabel() }}</span></td></tr>
                            @if($sale->notes)<tr><th class="text-muted ps-0">Catatan</th><td>{{ $sale->notes }}</td></tr>@endif
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-8 mb-3">
                <div class="card h-100">
                    <div class="card-body p-0">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="bg-light"><tr><th class="ps-3">Nama Obat</th><th class="text-center">Nilai</th><th>Satuan</th><th>Aturan Pakai</th><th class="text-end">Harga</th><th class="text-end pe-3">Subtotal</th></tr></thead>
                            <tbody>
                                @foreach($payment?->items ?? [] as $item)
                                    <tr>
                                        <td class="ps-3">{{ $item['name'] ?? '-' }}</td>
                                        <td class="text-center">{{ $qty($item['qty'] ?? 0) }}</td>
                                        <td>{{ $item['unit'] ?? '' }}</td>
                                        <td>{{ ($item['dosage'] ?? '') ?: '-' }}</td>
                                        <td class="text-end">{{ $rp($item['price'] ?? 0) }}</td>
                                        <td class="text-end pe-3">{{ $rp($item['subtotal'] ?? 0) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr><td colspan="5" class="text-end">Subtotal</td><td class="text-end pe-3">{{ $rp($payment?->subtotal) }}</td></tr>
                                @if((float) $payment?->discount > 0)<tr><td colspan="5" class="text-end">Diskon</td><td class="text-end pe-3">- {{ $rp($payment->discount) }}</td></tr>@endif
                                <tr class="fw-bold"><td colspan="5" class="text-end">Total</td><td class="text-end pe-3">{{ $rp($payment?->total) }}</td></tr>
                                @if($payment?->payment_method === 'cash')
                                    <tr><td colspan="5" class="text-end">Tunai / Kembalian</td><td class="text-end pe-3">{{ $rp($payment->cash_received) }} / {{ $rp($payment->change_amount) }}</td></tr>
                                @endif
                                @if((float) $payment?->refunded_amount > 0)
                                    <tr class="text-danger"><td colspan="5" class="text-end">Sudah direfund</td><td class="text-end pe-3">- {{ $rp($payment->refunded_amount) }}</td></tr>
                                @endif
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
