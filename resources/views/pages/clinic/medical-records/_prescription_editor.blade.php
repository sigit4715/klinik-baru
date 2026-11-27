{{--
    Prescription editor: Obat Non Racikan and Obat Racikan. Used by the doctor form and the pharmacy edit.
    Expects $prescriptionLines (non racikan rows), $racikanLines, $medicines, $defaultFee.
    Nilai is typed freely (0,25 / 2.5 / 600); satuan is picked from config/pharmacy.php.
    Stock is reduced by the nilai in the medicine's own stock unit.
--}}
@include('pages.clinic.pharmacy._assets')

<div id="rxEditor">
    <div class="d-flex flex-wrap gap-2 align-items-center mt-4 mb-2">
        <h6 class="mb-0 me-2">Resep Obat</h6>
        <button type="button" class="btn btn-sm btn-outline-primary" data-rx-add="single"><i class="uil uil-plus"></i> Obat Non Racikan</button>
        <button type="button" class="btn btn-sm btn-outline-success" data-rx-add="racikan"><i class="uil uil-plus"></i> Obat Racikan</button>
    </div>
    <small class="text-muted d-block mb-2">Nilai boleh desimal (mis. 0,25 atau 2.5). Stok dipotong sebesar nilai dalam satuan stok obat.</small>

    <div class="rx-editor-box">
        <h6 class="mb-2">Obat Non Racikan</h6>
        <div class="row g-2 d-none d-md-flex">
            <div class="col-md-4 rx-col-label">Nama obat</div>
            <div class="col-md-2 rx-col-label">Nilai</div>
            <div class="col-md-2 rx-col-label">Satuan</div>
            <div class="col-md-2 rx-col-label">Aturan pakai</div>
            <div class="col-md-1 rx-col-label">Ket</div>
        </div>
        <div id="rxSingleList">
            @foreach($prescriptionLines as $i => $line)
                @include('pages.clinic.medical-records._rx_row', ['i' => $i, 'line' => $line])
            @endforeach
        </div>
    </div>

    <div class="rx-editor-box">
        <h6 class="mb-2">Obat Racikan <small class="text-muted fw-normal">(puyer, kapsul racik, salep campur)</small></h6>
        <div id="rxRacikanList">
            @foreach($racikanLines as $i => $line)
                @include('pages.clinic.medical-records._racikan', ['i' => $i, 'line' => $line])
            @endforeach
        </div>
        <p class="text-muted small mb-0 {{ $racikanLines ? 'd-none' : '' }}" id="rxRacikanEmpty">Belum ada racikan. Klik "Obat Racikan" untuk menambah.</p>
    </div>
</div>

@push('scripts')
    <script>
        (function () {
            const templates = {
                single: @js(view('pages.clinic.medical-records._rx_row', ['i' => '__I__', 'line' => [], 'medicines' => $medicines])->render()),
                racikan: @js(view('pages.clinic.medical-records._racikan', ['i' => '__I__', 'line' => [], 'medicines' => $medicines, 'defaultFee' => $defaultFee])->render()),
                component: @js(view('pages.clinic.medical-records._racikan_component', ['i' => '__I__', 'j' => '__J__', 'component' => [], 'medicines' => $medicines])->render()),
            };
            // Indexes only need to be unique within the submitted arrays
            let seq = {{ count($prescriptionLines) + count($racikanLines) + 100 }};
            const editor = document.getElementById('rxEditor');
            const singleList = document.getElementById('rxSingleList');
            const racikanList = document.getElementById('rxRacikanList');
            const toggleEmpty = () => document.getElementById('rxRacikanEmpty').classList.toggle('d-none', racikanList.children.length > 0);

            function append(container, html) {
                const wrap = document.createElement('div');
                wrap.innerHTML = html.trim();
                const el = wrap.firstElementChild;
                container.appendChild(el);
                Farmasi.init(el);
                return el;
            }

            editor.addEventListener('click', function (e) {
                const add = e.target.closest('[data-rx-add]');
                if (add) {
                    const i = seq++;
                    if (add.dataset.rxAdd === 'single') {
                        append(singleList, templates.single.replaceAll('__I__', i));
                    } else {
                        const block = append(racikanList, templates.racikan.replaceAll('__I__', i).replaceAll('__J__', 0));
                        block.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        toggleEmpty();
                    }
                    return;
                }
                if (e.target.closest('.btn-rx-add-component')) {
                    const block = e.target.closest('.racikan-block');
                    append(block.querySelector('.racikan-components'),
                        templates.component.replaceAll('__I__', block.dataset.index).replaceAll('__J__', seq++));
                    return;
                }
                // Removing a line; an empty line is ignored on save anyway
                if (e.target.closest('.btn-rx-remove')) {
                    e.target.closest('.rx-row').remove();
                } else if (e.target.closest('.btn-rx-remove-component')) {
                    e.target.closest('.component-row').remove();
                } else if (e.target.closest('.btn-rx-remove-racikan')) {
                    e.target.closest('.racikan-block').remove();
                    toggleEmpty();
                }
            });
        })();
    </script>
@endpush
