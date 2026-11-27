{{-- Pharmacy corrections of a prescription. Expects $changes (PrescriptionChange collection with user) --}}
@if($changes->isNotEmpty())
    <div class="alert alert-warning mt-2 mb-3">
        <div class="fw-bold mb-1"><i class="uil uil-exclamation-circle me-1"></i>Resep diubah oleh farmasi ({{ $changes->count() }}x)</div>
        @foreach($changes as $change)
            <div class="small {{ $loop->last ? '' : 'border-bottom pb-2 mb-2' }}">
                <div>
                    <strong>{{ $change->created_at->format('d/m/Y H:i') }}</strong> oleh {{ $change->user?->name ?? '-' }}
                    @unless($change->read_at)<span class="badge bg-danger ms-1">Baru</span>@endunless
                </div>
                <div><strong>Catatan:</strong> {{ $change->reason }}</div>
                <div class="row mt-1">
                    <div class="col-md-6">
                        <div class="text-muted">Sebelum:</div>
                        @forelse(\App\Services\PrescriptionService::describe($change->before ?? []) as $line)
                            <div>- {{ $line }}</div>
                        @empty
                            <div>-</div>
                        @endforelse
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted">Sesudah:</div>
                        @forelse(\App\Services\PrescriptionService::describe($change->after ?? []) as $line)
                            <div>- {{ $line }}</div>
                        @empty
                            <div>-</div>
                        @endforelse
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
