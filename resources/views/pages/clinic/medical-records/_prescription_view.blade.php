{{--
    Read-only prescription: Obat Non Racikan and Obat Racikan tables. Expects $record (MedicalRecord).
    Optional $emptyText (shown when there is no prescription; nothing is shown when omitted).
--}}
@php
    $rxSingle = $record->getPrescriptionDetails();
    $rxCompounds = $record->getCompoundDetails();
@endphp
@if($rxSingle || $rxCompounds)
    <div class="rx-view">
        @if($rxSingle)
            <div class="rx-box">
                <div class="rx-title">OBAT NON RACIKAN</div>
                <table class="rx-table">
                    <thead><tr><th>Nama Obat</th><th class="text-center" style="width: 22%;">Qty</th><th style="width: 38%;">Aturan Pakai</th></tr></thead>
                    <tbody>
                        @foreach($rxSingle as $p)
                            <tr>
                                <td>{{ $p['medicine']->name }}@if($p['notes'])<div class="small text-muted">{{ $p['notes'] }}</div>@endif</td>
                                <td class="text-center">{{ \App\Support\Qty::format($p['qty']) }} {{ $p['unit'] }}</td>
                                <td>{{ $p['dosage'] ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if($rxCompounds)
            <div class="rx-box">
                <div class="rx-title">OBAT RACIKAN</div>
                @foreach($rxCompounds as $n => $racik)
                    <div class="rx-racik-head">
                        Racikan {{ $n + 1 }}: {{ $racik['name'] }} ({{ \App\Support\Qty::format($racik['qty']) }} {{ $racik['unit'] }}){{ $racik['dosage'] ? ' - ' . $racik['dosage'] : '' }}
                    </div>
                    <table class="rx-table">
                        <thead><tr><th>Nama bahan/obat asal</th><th class="text-center" style="width: 25%;">Dosis/{{ strtolower($racik['unit']) }}</th><th class="text-center" style="width: 25%;">Qty</th></tr></thead>
                        <tbody>
                            @foreach($racik['components'] as $component)
                                <tr>
                                    <td>{{ $component['medicine']->name }}</td>
                                    <td class="text-center">{{ $component['dose'] !== null ? \App\Support\Qty::format($component['dose'], 4) . ' ' . $component['dose_unit'] : '-' }}</td>
                                    <td class="text-center">{{ \App\Support\Qty::format($component['qty']) }} {{ $component['unit'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @if($racik['notes'])<div class="small text-muted px-2 pb-2">{{ $racik['notes'] }}</div>@endif
                @endforeach
            </div>
        @endif
    </div>
@elseif(isset($emptyText))
    <p class="text-muted mb-0">{{ $emptyText }}</p>
@endif

@pushOnce('css')
    <style>
        .rx-view .rx-box { border: 1px solid #cfd3dc; border-radius: 12px; padding: 10px 12px 12px; margin-bottom: 14px; background: #fff; }
        .rx-view .rx-title { font-weight: 800; font-size: 17px; color: #272b41; margin-bottom: 6px; }
        .rx-view .rx-racik-head { background: #2f5d1f; color: #fff; font-weight: 600; font-size: 12px; padding: 5px 12px; border-radius: 6px; margin: 6px 0 4px; }
        .rx-view .rx-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 13px; margin-bottom: 4px; }
        .rx-view .rx-table thead th { background: #1fbf88; color: #fff; font-weight: 600; padding: 6px 12px; border: 0; }
        .rx-view .rx-table thead th:first-child { border-radius: 8px 0 0 8px; }
        .rx-view .rx-table thead th:last-child { border-radius: 0 8px 8px 0; }
        .rx-view .rx-table tbody td { padding: 7px 12px; border-bottom: 1px solid #eef0f4; vertical-align: top; }
        .rx-view .rx-table tbody tr:last-child td { border-bottom: 0; }
    </style>
@endPushOnce
