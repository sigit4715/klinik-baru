@section('title', $title)
@section('description', $description)
@extends('layout.app')
@section('content')
    @php
        $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
        $qty = fn ($v) => \App\Support\Qty::format($v);
        $locale = app()->getLocale();
        $tabUrl = fn ($t) => route('clinic.pharmacy.dashboard', [$locale, 'tab' => $t, 'date' => $date->toDateString()]);
        $tabs = [
            'clinic' => ['Resep Klinik', 'uil-stethoscope', $clinicRecords->count()],
            'external' => ['Resep Luar', 'uil-file-medical-alt', $externalSales->count()],
            'generic' => ['Penjualan Obat Generik', 'uil-shopping-cart', $genericSales->count()],
            'stock' => ['Stok & Kedaluwarsa', 'uil-box', $lowStock->count() + $expired->count() + $expiring->count()],
        ];
        $canEditRx = auth()->user()->can('pharmacy.prescriptions');
        $canSell = auth()->user()->can('pharmacy.sales');
    @endphp
    <div class="container-fluid">
        <div class="breadcrumb-main d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h4 class="breadcrumb-title mb-0">Dashboard Farmasi</h4>
            <div class="d-flex gap-2 flex-wrap align-items-center">
                <form method="GET" class="d-flex gap-2 align-items-center">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <input type="date" name="date" value="{{ $date->toDateString() }}" class="form-control form-control-sm" onchange="this.form.submit()">
                </form>
                @if($canSell)
                    <a href="{{ route('clinic.pharmacy.sales.create', [$locale, 'external']) }}" class="btn btn-primary btn-sm"><i class="uil uil-file-medical-alt me-1"></i>Resep Luar</a>
                    <a href="{{ route('clinic.pharmacy.sales.create', [$locale, 'generic']) }}" class="btn btn-success btn-sm"><i class="uil uil-shopping-cart me-1"></i>Jual Obat</a>
                @endif
                @can('purchases.manage')<a href="{{ route('clinic.purchases.create', $locale) }}" class="btn btn-outline-primary btn-sm"><i class="uil uil-truck me-1"></i>Terima Barang</a>@endcan
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show"><i class="uil uil-check-circle me-1"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        @endif

        <div class="row">
            @foreach([
                ['Resep Klinik', $clinicRecords->count(), 'primary', 'uil-stethoscope'],
                ['Resep Luar', $externalSales->count(), 'info', 'uil-file-medical-alt'],
                ['Penjualan Generik', $genericSales->count(), 'success', 'uil-shopping-cart'],
                ['Pendapatan Farmasi', $rp($salesTotal), 'warning', 'uil-money-bill'],
            ] as [$label, $value, $color, $icon])
                <div class="col-md-3 col-6 mb-3">
                    <div class="card h-100"><div class="card-body d-flex align-items-center gap-3">
                        <i class="uil {{ $icon }} fs-1 text-{{ $color }}"></i>
                        <div><div class="fs-4 fw-bold">{{ $value }}</div><div class="small text-muted">{{ $label }} {{ $date->isToday() ? 'hari ini' : $date->format('d/m/Y') }}</div></div>
                    </div></div>
                </div>
            @endforeach
        </div>

        <ul class="nav nav-tabs mb-3">
            @foreach($tabs as $key => [$label, $icon, $count])
                <li class="nav-item">
                    <a class="nav-link {{ $tab === $key ? 'active fw-bold' : '' }}" href="{{ $tabUrl($key) }}">
                        <i class="uil {{ $icon }} me-1"></i>{{ $label }}
                        <span class="badge {{ $tab === $key ? 'bg-primary' : 'bg-secondary' }} ms-1">{{ $count }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        @if($tab === 'clinic')
            {{-- Resep Klinik: from the doctor's examination --}}
            @forelse($clinicRecords as $record)
                @php
                    $payment = $record->appointment?->payments->sortByDesc('id')->first(fn ($p) => in_array($p->status, ['pending', 'paid'], true));
                @endphp
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <span class="badge bg-primary me-1">{{ $record->appointment?->queue_number }}</span>
                            <strong>{{ $record->patient?->name }}</strong>
                            <small class="text-muted">· {{ $record->patient?->no_rm }} · {{ $record->doctor?->name }} · {{ $record->created_at->format('H:i') }}</small>
                        </div>
                        <div class="d-flex gap-2 align-items-center">
                            @if($record->prescriptionChanges->isNotEmpty())
                                <span class="badge bg-warning text-dark" title="Sudah dikoreksi farmasi">Diubah farmasi {{ $record->prescriptionChanges->count() }}x</span>
                            @endif
                            @if($payment)
                                <span class="badge {{ $payment->status === 'paid' ? 'bg-success' : 'bg-warning text-dark' }}">{{ $payment->statusLabel() }}</span>
                            @else
                                <span class="badge bg-light text-dark border">Belum dibayar</span>
                            @endif
                            @if($canEditRx)
                                <a href="{{ route('clinic.pharmacy.prescriptions.edit', [$locale, $record->id]) }}" class="btn btn-sm {{ $payment ? 'btn-outline-secondary' : 'btn-outline-primary' }}">
                                    <i class="uil uil-edit me-1"></i>{{ $payment ? 'Lihat' : 'Edit Resep' }}</a>
                            @endif
                            @can('medical_records.view')
                                <a href="{{ route('clinic.medical-records.print', [$locale, $record->id]) }}" target="_blank" class="btn btn-sm btn-outline-info"><i class="uil uil-print"></i></a>
                            @endcan
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="d-inline-block bg-primary text-white rounded-pill px-3 py-1 small mb-2">Data Resep dari Dokter</div>
                        @include('pages.clinic.medical-records._prescription_view', ['record' => $record])
                        @if($record->prescriptionChanges->isNotEmpty())
                            @php $last = $record->prescriptionChanges->first(); @endphp
                            <div class="small text-muted"><i class="uil uil-history me-1"></i>Perubahan terakhir {{ $last->created_at->format('d/m H:i') }} oleh {{ $last->user?->name }}: {{ $last->reason }}</div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="card"><div class="card-body text-center text-muted py-5">Belum ada resep dari dokter pada tanggal ini.</div></div>
            @endforelse

        @elseif(in_array($tab, ['external', 'generic'], true))
            {{-- Resep Luar / Penjualan Obat Generik --}}
            @php $sales = $tab === 'external' ? $externalSales : $genericSales; @endphp
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>{{ $tab === 'external' ? 'Resep Luar' : 'Penjualan Obat Generik' }} · {{ $date->format('d/m/Y') }}</span>
                    @if($canSell)
                        <a href="{{ route('clinic.pharmacy.sales.create', [$locale, $tab]) }}" class="btn btn-sm btn-primary"><i class="uil uil-plus me-1"></i>{{ $tab === 'external' ? 'Resep Luar Baru' : 'Penjualan Baru' }}</a>
                    @endif
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-3">Jam</th><th>No. Transaksi</th><th>{{ $tab === 'external' ? 'Pasien' : 'Pembeli' }}</th>
                                    @if($tab === 'external')<th>Dokter / Faskes</th>@endif
                                    <th>Obat</th><th class="text-end">Total</th><th>Status</th><th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($sales as $sale)
                                    <tr>
                                        <td class="ps-3">{{ $sale->created_at->format('H:i') }}</td>
                                        <td><code>{{ $sale->payment?->invoice_number }}</code></td>
                                        <td>{{ $sale->buyer_name ?: 'Pembeli umum' }}</td>
                                        @if($tab === 'external')<td>{{ $sale->prescriber_name }}{{ $sale->prescriber_facility ? ' · ' . $sale->prescriber_facility : '' }}</td>@endif
                                        <td class="small">{{ collect($sale->payment?->items ?? [])->map(fn ($i) => ($i['name'] ?? '') . ' ' . $qty($i['qty'] ?? 0) . ' ' . ($i['unit'] ?? ''))->implode(', ') }}</td>
                                        <td class="text-end">{{ $rp($sale->payment?->total) }}</td>
                                        <td><span class="badge {{ $sale->payment?->status === 'paid' ? 'bg-success' : 'bg-secondary' }}">{{ $sale->payment?->statusLabel() }}</span></td>
                                        <td class="pe-3 text-nowrap">
                                            <a href="{{ route('clinic.pharmacy.sales.show', [$locale, $sale->id]) }}" class="btn btn-sm btn-outline-primary py-0">Detail</a>
                                            <a href="{{ route('clinic.pharmacy.sales.print', [$locale, $sale->id]) }}" target="_blank" class="btn btn-sm btn-outline-info py-0"><i class="uil uil-print"></i></a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada transaksi pada tanggal ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        @else
            {{-- Stok & Kedaluwarsa --}}
            <div class="row">
                @foreach([
                    ['Stok Menipis', $lowStock->count(), 'warning', 'uil-arrow-down'],
                    ["Kedaluwarsa ≤ {$days} hari", $expiring->count(), 'info', 'uil-clock'],
                    ['Sudah Kedaluwarsa', $expired->count(), 'danger', 'uil-exclamation-triangle'],
                    ['Nilai Persediaan', $rp($stockValue), 'success', 'uil-money-bill'],
                ] as [$label, $value, $color, $icon])
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card h-100"><div class="card-body d-flex align-items-center gap-3">
                            <i class="uil {{ $icon }} fs-1 text-{{ $color }}"></i>
                            <div><div class="fs-4 fw-bold">{{ $value }}</div><div class="small text-muted">{{ $label }}</div></div>
                        </div></div>
                    </div>
                @endforeach
            </div>
            <div class="row">
                <div class="col-lg-6 mb-3">
                    <div class="card h-100">
                        <div class="card-header">Perlu Perhatian</div>
                        <div class="card-body p-0">
                            <table class="table table-sm mb-0">
                                <thead class="bg-light"><tr><th class="ps-3">Obat</th><th>Stok</th><th>Kedaluwarsa</th><th></th></tr></thead>
                                <tbody>
                                    @forelse($expired->concat($expiring)->concat($lowStock)->unique('id')->take(20) as $m)
                                        <tr>
                                            <td class="ps-3">{{ $m->name }} @if($m->rack_location)<small class="text-muted">· rak {{ $m->rack_location }}</small>@endif</td>
                                            <td class="{{ $m->stock <= $m->min_stock ? 'text-danger fw-bold' : '' }}">{{ $qty($m->stock) }} / min {{ $m->min_stock }}</td>
                                            <td class="{{ $m->expired_date && $m->expired_date->lt(today()) ? 'text-danger fw-bold' : '' }}">{{ $m->expired_date?->format('d/m/Y') ?? '-' }}</td>
                                            <td><a href="{{ route('clinic.medicines.stock-card', [$locale, $m->id]) }}" class="btn btn-sm btn-outline-info py-0">Kartu Stok</a></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center text-muted py-3">Semua stok aman.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 mb-3">
                    <div class="card h-100">
                        <div class="card-header">Obat Paling Sering Keluar (30 hari)</div>
                        <div class="card-body p-0">
                            <table class="table table-sm mb-0">
                                <tbody>
                                    @forelse($topOut as $row)
                                        <tr><td class="ps-3">{{ $row->medicine?->name }}</td><td class="text-end pe-3">{{ $qty($row->qty) }} {{ $row->medicine?->unit }}</td></tr>
                                    @empty
                                        <tr><td class="text-center text-muted py-3">Belum ada data.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 mb-3">
                    <div class="card h-100">
                        <div class="card-header">Penerimaan Barang Terakhir</div>
                        <div class="card-body p-0">
                            <table class="table table-sm mb-0">
                                <tbody>
                                    @forelse($recentPurchases as $p)
                                        <tr>
                                            <td class="ps-3">{{ $p->purchase_date->format('d/m/Y') }}</td>
                                            <td>{{ $p->supplier?->name }}</td>
                                            <td class="text-end">{{ $rp($p->total) }}</td>
                                            <td class="pe-3">@can('purchases.manage')<a href="{{ route('clinic.purchases.show', [$locale, $p->id]) }}">Lihat</a>@endcan</td>
                                        </tr>
                                    @empty
                                        <tr><td class="text-center text-muted py-3">Belum ada penerimaan.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
