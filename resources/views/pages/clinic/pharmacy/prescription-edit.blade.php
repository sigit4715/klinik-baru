@section('title', $title)
@section('description', $description)
@extends('layout.app')
@section('content')
    @php
        $locale = app()->getLocale();
        $savedLines = $record->prescriptions ?? [];
        $prescriptionLines = old('prescriptions', array_values(array_filter($savedLines, fn ($l) => ($l['type'] ?? null) !== 'racikan')) ?: [[]]);
        $racikanLines = old('racikan', array_values(array_filter($savedLines, fn ($l) => ($l['type'] ?? null) === 'racikan')));
    @endphp
    <div class="container-fluid">
        <div class="breadcrumb-main d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h4 class="breadcrumb-title mb-0">Edit Resep Klinik</h4>
            <a href="{{ route('clinic.pharmacy.dashboard', [$locale, 'tab' => 'clinic', 'date' => $record->created_at->toDateString()]) }}" class="btn btn-sm btn-outline-secondary">
                <i class="uil uil-arrow-left me-1"></i>Kembali</a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <div class="card mb-3">
            <div class="card-body row small">
                <div class="col-md-3"><div class="text-muted">Pasien</div><strong>{{ $record->patient?->name }}</strong> <span class="text-muted">{{ $record->patient?->no_rm }}</span></div>
                <div class="col-md-3"><div class="text-muted">Dokter Pemeriksa</div><strong>{{ $record->doctor?->name }}</strong></div>
                <div class="col-md-2"><div class="text-muted">Antrian</div><strong>{{ $record->appointment?->queue_number }}</strong> {{ $record->appointment?->poli?->name }}</div>
                <div class="col-md-2"><div class="text-muted">Tanggal</div>{{ $record->created_at->format('d/m/Y H:i') }}</div>
                <div class="col-md-2"><div class="text-muted">Diagnosis</div>{{ \Illuminate\Support\Str::limit($record->diagnosis, 60) }}</div>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-5 mb-3">
                <div class="card h-100">
                    <div class="card-header">Resep dari Dokter (saat ini)</div>
                    <div class="card-body">
                        @include('pages.clinic.medical-records._prescription_view', ['record' => $record, 'emptyText' => 'Tidak ada resep.'])
                        @include('pages.clinic.medical-records._prescription_changes', ['changes' => $record->prescriptionChanges])
                    </div>
                </div>
            </div>
            <div class="col-xl-7 mb-3">
                <div class="card h-100">
                    <div class="card-header">Koreksi Resep</div>
                    <div class="card-body">
                        @if($locked)
                            <div class="alert alert-warning mb-0">
                                <i class="uil uil-lock me-1"></i>Kunjungan ini sudah memiliki pembayaran, jadi resep tidak bisa diubah.
                                Bila perlu diubah, kasir melakukan refund terlebih dahulu.
                            </div>
                        @else
                            <form method="POST" action="{{ route('clinic.pharmacy.prescriptions.update', [$locale, $record->id]) }}">
                                @csrf
                                @method('PUT')
                                @include('pages.clinic.medical-records._prescription_editor')
                                <div class="mb-3">
                                    <label class="form-label">Catatan perubahan untuk dokter <span class="text-danger">*</span></label>
                                    <textarea name="reason" class="form-control" rows="2" maxlength="500" required
                                        placeholder="Mis. Amoxicillin 500 mg kosong, diganti Amoxicillin 250 mg 2 x lipat">{{ old('reason') }}</textarea>
                                    <small class="text-muted">Dokter {{ $record->doctor?->name }} akan mendapat notifikasi bahwa resep diubah.</small>
                                </div>
                                <button type="submit" class="btn btn-primary"><i class="uil uil-save me-1"></i>Simpan Perubahan</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
