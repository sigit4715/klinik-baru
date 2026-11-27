{{--
    Select2 + satuan list shared by the doctor form, pharmacy prescription edit and pharmacy sales.
    Selects: .select2-medicine, .select2-service, .select2-unit.
    A line wrapper with [data-rx-line] gets its select[data-rx-unit] filled with the medicine's stock unit
    when a medicine is chosen, and [data-rx-stock] shows the available stock.
--}}
@pushOnce('css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    <style>
        .select2-container { width: 100% !important; }
        .select2-container--bootstrap-5 .select2-selection--single { min-height: 32px; padding: 2px 8px; font-size: 0.875rem; }
        .rx-editor-box { border: 1px solid #e3e6ef; border-radius: 10px; padding: 12px; margin-bottom: 16px; }
        .rx-editor-box > h6 { font-weight: 700; }
        .rx-col-label { font-size: 12px; color: #8c90a4; margin-bottom: 2px; }
        .racikan-block { background: #f8faf7; }
    </style>
@endPushOnce

@pushOnce('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        window.Farmasi = (function () {
            const units = @js(config('pharmacy.units'));
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

            // A unit matches when it, or any word in it, starts with what was typed ("dus" -> "Box / Dus", "ml" -> "mL / cc")
            function prefixMatcher(params, data) {
                const term = (params.term || '').trim().toLowerCase();
                if (!term) return data;
                const text = (data.text || '').toLowerCase();
                return text.startsWith(term) || text.split(/[\s\/]+/).some(w => w.startsWith(term)) ? data : null;
            }

            function init(root) {
                const $root = $(root || document);
                $root.find('select.select2-medicine').not('.select2-hidden-accessible')
                    .select2({ theme: 'bootstrap-5', placeholder: 'Cari obat...', allowClear: true, width: '100%' });
                $root.find('select.select2-service').not('.select2-hidden-accessible')
                    .select2({ theme: 'bootstrap-5', placeholder: 'Cari layanan...', allowClear: true, width: '100%' });
                $root.find('select.select2-unit').not('.select2-hidden-accessible').each(function () {
                    $(this).select2({ theme: 'bootstrap-5', placeholder: $(this).data('placeholder') || 'Satuan', allowClear: true, width: '100%', matcher: prefixMatcher });
                });
                $root.find('select.select2-medicine').each(function () { showStock(this); });
            }

            function showStock(select) {
                const line = select.closest('[data-rx-line]');
                const hint = line && line.querySelector('[data-rx-stock]');
                const opt = select.selectedOptions[0];
                if (hint) hint.textContent = opt && opt.value ? `Stok: ${opt.dataset.stock} ${opt.dataset.unit || ''}` : '';
            }

            // Choosing a medicine fills the satuan of the same line with the medicine's stock unit
            $(document).on('change', 'select.select2-medicine', function () {
                const line = this.closest('[data-rx-line]');
                const opt = this.selectedOptions[0];
                showStock(this);
                if (!line || !opt || !opt.value) return;
                const unit = opt.dataset.unit || '';
                const unitSelect = line.querySelector('select[data-rx-unit]');
                if (unitSelect && unit) {
                    if (![...unitSelect.options].some(o => o.value === unit)) unitSelect.add(new Option(unit, unit));
                    $(unitSelect).val(unit).trigger('change');
                }
                line.dispatchEvent(new CustomEvent('rx:medicine', { bubbles: true, detail: { option: opt } }));
            });

            $(() => init());

            return { units, esc, init };
        })();

        // Kept for older scripts that call it after adding rows
        function initSelect2() { Farmasi.init(); }
    </script>
@endPushOnce
