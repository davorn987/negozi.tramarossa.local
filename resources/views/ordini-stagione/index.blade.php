<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Ordini Stagione - Pivot Castelletti
        </h2>
    </x-slot>

    {{-- libs --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css" rel="stylesheet" />

    <style>
        .select2-container .select2-selection--multiple {
            min-height: 42px !important;
            border: 1px solid #d1d5db !important;
            border-radius: .5rem !important;
        }
        .select2-container { width: 100% !important; }

        .btn {
            padding: .45rem .8rem;
            border-radius: .5rem;
            border: 1px solid #d1d5db;
            background: #fff;
            font-size: 13px;
            cursor: pointer;
        }
        .btn:hover { background: #f9fafb; }
        .btn-primary {
            background: #4f46e5;
            border-color: #4f46e5;
            color: #fff;
        }
        .btn-primary:hover { background: #4338ca; }

        .pivot-card {
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 1px 2px rgba(0,0,0,.04);
        }

        .pivot-head {
            background: #f8fafc;
            border-bottom: 1px solid #e5e7eb;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .pivot-toolbar {
            display: flex;
            align-items: center;
            gap: .5rem;
            flex-wrap: wrap;
        }

        .pivot-table-wrap {
            overflow: auto;
            padding: 10px;
            background: #fff;
        }

        .pivot-table {
            width: 100% !important;
            border-collapse: collapse;
            font-size: 13px;
        }

        .pivot-table th,
        .pivot-table td {
            border: 1px solid #e5e7eb;
            padding: 7px 8px;
            white-space: nowrap;
            vertical-align: middle;
        }

        .pivot-table thead th {
            background: #f8fafc;
            font-weight: 600;
        }

        .pivot-table tbody tr:nth-child(even) { background: #fcfcfd; }
        .pivot-table tbody tr:hover { background: #f3f6fb; }

        .num {
            text-align: right;
            font-variant-numeric: tabular-nums;
        }

        .row-total {
            font-weight: 600;
            background: #f9fafb;
        }

        .block-total {
            font-weight: 700;
            background: #eef2ff;
        }

        tr.column-filters th {
            background: #fff !important;
            padding: 6px;
        }

        .col-filter-select {
            width: 100%;
            min-width: 110px;
            max-width: 190px;
        }

        /* Select2 nei filtri colonna */
        th .select2-container {
            width: 100% !important;
        }

        th .select2-selection--multiple {
            min-height: 34px !important;
            border: 1px solid #d1d5db !important;
            border-radius: 8px !important;
            padding: 2px 4px !important;
            background: #fff !important;
        }

        th .select2-selection__choice {
            margin-top: 3px !important;
            font-size: 11px !important;
        }

        .dataTables_wrapper .dataTables_filter input,
        .dataTables_wrapper .dataTables_length select {
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 4px 8px;
            font-size: 13px;
            background: #fff;
        }

        .dataTables_wrapper .dataTables_filter {
            margin-bottom: .4rem;
        }

        table.dataTable.no-footer {
            border-bottom: 1px solid #e5e7eb !important;
        }

        .summary-box {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 14px 16px;
            box-shadow: 0 1px 2px rgba(0,0,0,.04);
        }
    </style>

    @php
        $fmtInt = function($v) {
            $n = (int) round((float)($v ?? 0));
            return $n === 0 ? '' : number_format($n, 0, ',', '.');
        };
        $fmtIntForce = function($v) {
            $n = (int) round((float)($v ?? 0));
            return number_format($n, 0, ',', '.');
        };
    @endphp

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            {{-- filtro stagioni --}}
            <form method="GET" action="{{ route('ordini-stagione.index') }}" class="bg-white p-4 rounded shadow">
                <label for="stagioni" class="block text-sm font-medium mb-2">Stagioni</label>
                <select id="stagioni" name="stagioni[]" multiple class="w-full">
                    @foreach($stagioniDisponibili as $s)
                        @php
                            $codice = rtrim((string)($s->codice ?? ''));
                            $descrizione = rtrim((string)($s->descrizione ?? ''));
                        @endphp
                        <option value="{{ $codice }}" @selected(in_array($codice, $stagioniSelezionate, true))>
                            {{ $codice }}{{ $descrizione !== '' ? ' - '.$descrizione : '' }}
                        </option>
                    @endforeach
                </select>

                <div class="mt-3 flex gap-2">
                    <button type="submit" class="btn btn-primary">Filtra</button>
                    <a href="{{ route('ordini-stagione.index') }}" class="btn">Reset</a>
                </div>
            </form>

            @if($hasSubmittedFilter && empty($stagioniSelezionate))
                <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 px-4 py-3 rounded">
                    Seleziona almeno una stagione.
                </div>
            @endif

            @if(!empty($pivotBlocks))
                <div class="summary-box">
                    <div class="text-sm text-gray-600">
                        Blocchi castelletti: <strong>{{ count($pivotBlocks) }}</strong>
                    </div>
                    <div class="text-lg font-semibold">
                        Totale generale: {{ $fmtIntForce($totaleGenerale) }}
                    </div>
                </div>

                <div class="bg-white rounded shadow p-3 flex items-center justify-end">
                    <button type="button" id="toggle-all-sizes" class="btn">Mostra tutte le taglie</button>
                </div>

                @foreach($pivotBlocks as $bi => $block)
                    <div class="pivot-card">
                        <div class="pivot-head">
                            <div>
                                <span class="font-semibold">Castelletto:</span>
                                <span>{{ $block['griglia'] }}</span>
                            </div>
                            <div class="pivot-toolbar">
                                <button type="button" class="btn clear-filters-btn" data-block="{{ $bi }}">
                                    Pulisci filtri
                                </button>
                                <button type="button" class="btn toggle-sizes-btn" data-block="{{ $bi }}">
                                    Mostra taglie
                                </button>
                            </div>
                        </div>

                        <div class="pivot-table-wrap">
                            <table class="pivot-table js-pivot-table" id="pivot-table-{{ $bi }}">
                                <thead>
                                    <tr>
                                        <th>Modello</th>
                                        <th>Tessuto</th>
                                        <th>Trattamento</th>
                                        <th>Colore</th>

                                        @foreach($block['sizes'] as $sz)
                                            <th class="num size-col size-col-{{ $bi }}" style="display:none;">{{ $sz }}</th>
                                        @endforeach

                                        <th class="num">TOTALE</th>
                                    </tr>

                                    <tr class="column-filters">
                                        <th><select class="col-filter-select" multiple></select></th>
                                        <th><select class="col-filter-select" multiple></select></th>
                                        <th><select class="col-filter-select" multiple></select></th>
                                        <th><select class="col-filter-select" multiple></select></th>

                                        @foreach($block['sizes'] as $sz)
                                            <th class="size-col size-col-{{ $bi }}" style="display:none;">
                                                <select class="col-filter-select" multiple></select>
                                            </th>
                                        @endforeach

                                        <th><select class="col-filter-select" multiple></select></th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach($block['rows'] as $row)
                                        <tr>
                                            <td>{{ $row['modello'] }}</td>
                                            <td>{{ $row['tessuto'] }}</td>
                                            <td>{{ $row['trattamento'] }}</td>
                                            <td>{{ $row['colore'] }}</td>

                                            @foreach($block['sizes'] as $sz)
                                                @php $v = (float)($row['qty_by_size'][$sz] ?? 0); @endphp
                                                <td class="num size-col size-col-{{ $bi }}" style="display:none;">
                                                    {{ $fmtInt($v) }}
                                                </td>
                                            @endforeach

                                            <td class="num row-total">{{ $fmtIntForce($row['row_total']) }}</td>
                                        </tr>
                                    @endforeach

                                    <tr class="block-total">
                                        <td>TOTALE</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>

                                        @foreach($block['sizes'] as $sz)
                                            @php $v = (float)($block['col_totals'][$sz] ?? 0); @endphp
                                            <td class="num size-col size-col-{{ $bi }}" style="display:none;">
                                                {{ $fmtInt($v) }}
                                            </td>
                                        @endforeach

                                        <td class="num">{{ $fmtIntForce($block['block_total']) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            @elseif($hasSubmittedFilter)
                <div class="bg-white rounded shadow p-4 text-gray-500">
                    Nessun dato trovato per i filtri selezionati.
                </div>
            @endif

        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Select2 stagioni
            const $stagioni = window.jQuery ? window.jQuery('#stagioni') : null;
            if ($stagioni && $stagioni.length && typeof $stagioni.select2 === 'function') {
                $stagioni.select2({
                    placeholder: 'Seleziona una o più stagioni',
                    width: '100%',
                    closeOnSelect: false
                });
            }

            const dtMap = new Map();

            function stripHtml(input) {
                return $('<div>').html(input ?? '').text().trim();
            }

            function escapeRegex(text) {
                return $.fn.dataTable.util.escapeRegex(text);
            }

            function initSelect2Filter($select, placeholder = 'Tutti') {
                if ($select.hasClass('select2-hidden-accessible')) {
                    $select.select2('destroy');
                }

                $select.select2({
                    placeholder,
                    width: '100%',
                    closeOnSelect: false,
                    allowClear: true
                });
            }

            function refreshColumnSelectOptions(api, tableEl) {
                api.columns().every(function (colIdx) {
                    const headerCell = $(tableEl).find('thead tr.column-filters th').eq(colIdx);
                    const $select = headerCell.find('select.col-filter-select');
                    if (!$select.length) return;

                    const selected = $select.val() || [];

                    const values = [];
                    this.data().each(function (d) {
                        const v = stripHtml(d);
                        if (v !== '') values.push(v);
                    });

                    const uniq = [...new Set(values)].sort((a, b) => a.localeCompare(b, 'it'));

                    $select.empty();
                    uniq.forEach(v => {
                        const opt = new Option(v, v, false, selected.includes(v));
                        $select.append(opt);
                    });

                    initSelect2Filter($select, 'Tutti');
                });
            }

            function bindColumnFilters(api, tableEl) {
                $(tableEl).find('thead tr.column-filters th').each(function (colIdx) {
                    const $select = $(this).find('select.col-filter-select');
                    if (!$select.length) return;

                    $select.off('change').on('change', function () {
                        const selected = $(this).val() || [];

                        if (!selected.length) {
                            api.column(colIdx).search('').draw();
                            return;
                        }

                        const regex = '^(' + selected.map(v => escapeRegex(v)).join('|') + ')$';
                        api.column(colIdx).search(regex, true, false).draw();
                    });
                });
            }

            // Init DataTable per ogni blocco
            $('.js-pivot-table').each(function () {
                const table = this;
                const $table = $(table);

                const dt = $table.DataTable({
                    paging: true,
                    pageLength: 25,
                    info: true,
                    searching: true,
                    ordering: true,
                    orderCellsTop: true,
                    language: {
                        search: "Cerca:",
                        lengthMenu: "Mostra _MENU_ righe",
                        info: "Mostrate da _START_ a _END_ di _TOTAL_ righe",
                        infoEmpty: "Nessun risultato",
                        zeroRecords: "Nessuna riga trovata",
                        paginate: {
                            first: "Prima",
                            last: "Ultima",
                            next: "›",
                            previous: "‹"
                        }
                    },
                    initComplete: function () {
                        const api = this.api();
                        refreshColumnSelectOptions(api, table);
                        bindColumnFilters(api, table);
                    }
                });

                dt.on('draw', function () {
                    refreshColumnSelectOptions(dt, table);
                    bindColumnFilters(dt, table);
                });

                dtMap.set(table.id, dt);
            });

            // Toggle colonne taglie
            function setBlockVisibility(blockId, show) {
                const cols = document.querySelectorAll('.size-col-' + blockId);
                cols.forEach(c => c.style.display = show ? '' : 'none');

                const btn = document.querySelector('.toggle-sizes-btn[data-block="' + blockId + '"]');
                if (btn) btn.textContent = show ? 'Nascondi taglie' : 'Mostra taglie';

                const dt = dtMap.get('pivot-table-' + blockId);
                if (dt) dt.columns.adjust().draw(false);
            }

            function areAllSizeColsVisible() {
                const all = document.querySelectorAll('.size-col');
                if (!all.length) return false;
                return Array.from(all).every(c => c.style.display !== 'none');
            }

            document.querySelectorAll('.toggle-sizes-btn').forEach(btn => {
                btn.addEventListener('click', function () {
                    const block = this.dataset.block;
                    const cols = document.querySelectorAll('.size-col-' + block);
                    const isHidden = Array.from(cols).every(c => c.style.display === 'none');

                    setBlockVisibility(block, isHidden);

                    const globalBtn = document.getElementById('toggle-all-sizes');
                    if (globalBtn) {
                        globalBtn.textContent = areAllSizeColsVisible()
                            ? 'Nascondi tutte le taglie'
                            : 'Mostra tutte le taglie';
                    }
                });
            });

            const globalBtn = document.getElementById('toggle-all-sizes');
            if (globalBtn) {
                globalBtn.addEventListener('click', function () {
                    const show = !areAllSizeColsVisible();
                    const blocks = new Set(
                        Array.from(document.querySelectorAll('.toggle-sizes-btn')).map(b => b.dataset.block)
                    );

                    blocks.forEach(blockId => setBlockVisibility(blockId, show));
                    this.textContent = show ? 'Nascondi tutte le taglie' : 'Mostra tutte le taglie';
                });
            }

            // Pulisci filtri blocco
            document.querySelectorAll('.clear-filters-btn').forEach(btn => {
                btn.addEventListener('click', function () {
                    const block = this.dataset.block;
                    const dt = dtMap.get('pivot-table-' + block);
                    if (!dt) return;

                    const tableEl = document.getElementById('pivot-table-' + block);

                    $(tableEl).find('select.col-filter-select').each(function () {
                        $(this).val(null).trigger('change.select2');
                    });

                    dt.search('');
                    dt.columns().search('');
                    dt.draw();
                });
            });
        });
    </script>
</x-app-layout>