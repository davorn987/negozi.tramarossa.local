<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrdiniStagioneController extends Controller
{
    public function index(Request $request)
    {
        // 1) Catalogo stagioni (filtro)
        $stagioniDisponibili = DB::connection('oracle')->select("
            SELECT
                RTRIM(G75_CD_STAGIONE) AS codice,
                RTRIM(G75_DS_STAGIONE) AS descrizione,
                G75_DT_INIZIO          AS dt_inizio,
                G75_DT_FINE            AS dt_fine
            FROM G75_STAGIONI
            WHERE LENGTH(RTRIM(G75_CD_STAGIONE)) > 0
              AND RTRIM(G75_CD_STAGIONE) <> '.'
              AND RTRIM(G75_CD_AZIENDA) = :azienda
              AND RTRIM(G75_ST_RECORD) = 'V'
            ORDER BY
              CASE WHEN G75_DT_INIZIO IS NULL THEN 1 ELSE 0 END,
              G75_DT_INIZIO DESC,
              RTRIM(G75_CD_STAGIONE) DESC
        ", ['azienda' => 'AZ1']);

        $codiciDisponibili = collect($stagioniDisponibili)
            ->pluck('codice')
            ->map(fn ($v) => rtrim((string) $v))
            ->filter()
            ->values()
            ->all();

        // 2) Stagioni selezionate
        $stagioniSelezionate = $request->input('stagioni', []);
        if (!is_array($stagioniSelezionate)) {
            $stagioniSelezionate = [$stagioniSelezionate];
        }

        $stagioniSelezionate = collect($stagioniSelezionate)
            ->map(fn ($v) => rtrim((string) $v))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $stagioniSelezionate = array_values(array_intersect($stagioniSelezionate, $codiciDisponibili));

        // niente preload: carica solo se l'utente filtra
        $hasSubmittedFilter = $request->has('stagioni');

        $pivotBlocks = []; // blocchi finali per view
        $totaleGenerale = 0;

        if ($hasSubmittedFilter && !empty($stagioniSelezionate)) {
            $binds = [];
            $placeholders = [];

            foreach ($stagioniSelezionate as $i => $stagione) {
                $k = "s{$i}";
                $placeholders[] = ":{$k}";
                $binds[$k] = $stagione;
            }

            // 3) Base query aggregata per (prodotto + size label + griglia)
            $sql = "
                SELECT
                    RTRIM(PRODOTTI.G22_DESCRIZIONE_1) AS MODELLO,
                    RTRIM(PRODOTTI.G22_CODICE_2)      AS TESSUTO,
                    RTRIM(PRODOTTI.G22_DESCRIZIONE_3) AS TRATTAMENTO,
                    RTRIM(PRODOTTI.G22_DESCRIZIONE_6) AS COLORE,

                    RTRIM(ANAGRAFICA.G22_FK_1) AS FK1,
                    RTRIM(ANAGRAFICA.G22_FK_2) AS FK2,
                    RTRIM(ANAGRAFICA.G22_FK_3) AS FK3,
                    RTRIM(ANAGRAFICA.G22_FK_6) AS FK6,

                    RTRIM(ANAGRAFICA.G22_FK_4) AS TAGLIA_RAW,
                    MAX(RTRIM(MISURE.G82_DESCRIZIONE)) AS SIZE_LABEL,

                    MAX(
                        REGEXP_REPLACE(
                            REGEXP_REPLACE(
                                MADEVENETO.ConcatTaglieG60(ANAGRAFICA.G22_FK_1),
                                '^00-',
                                ''
                            ),
                            '-44$',
                            ''
                        )
                    ) AS GRIGLIA_TAGLIE,

                    SUM(NVL(RIGHEORD.E06_QTA_ORD, 0)) AS ORDINATO
                FROM E06_DETT_RIGHE_ORD_CLI RIGHEORD
                LEFT OUTER JOIN E02_RIGHE_ORDINI_CLI TESTRIGORD
                    ON RIGHEORD.E06_NR_ORDINE   = TESTRIGORD.E02_NR_ORDINE
                   AND RIGHEORD.E06_ANNO_ORDINE = TESTRIGORD.E02_ANNO_ORDINE
                   AND RIGHEORD.E06_RIGA        = TESTRIGORD.E02_RIGA
                LEFT OUTER JOIN E01_TESTATA_ORDINI_CLI TESTATAORD
                    ON RIGHEORD.E06_ANNO_ORDINE = TESTATAORD.E01_ANNO_ORDINE
                   AND RIGHEORD.E06_NR_ORDINE   = TESTATAORD.E01_NR_ORDINE
                   AND RIGHEORD.E06_CD_AZIENDA  = TESTATAORD.E01_CD_AZIENDA
                LEFT OUTER JOIN G22_DESCR_TABLE PRODOTTI
                    ON RIGHEORD.E06_CD_AZIENDA = PRODOTTI.G22_CD_AZIENDA
                   AND RIGHEORD.E06_KEY_G22    = PRODOTTI.G22_KEY
                LEFT OUTER JOIN G22_ANAGRAFICA_ARTICOLI ANAGRAFICA
                    ON ANAGRAFICA.G22_KEY = PRODOTTI.G22_KEY
                LEFT OUTER JOIN G82_MISURA MISURE
                    ON MISURE.G82_FK_1 = ANAGRAFICA.G22_FK_1
                   AND MISURE.G82_KEY  = ANAGRAFICA.G22_FK_4
                LEFT OUTER JOIN G21_TIPO_ARTICOLO TIPOARTICOLO
                    ON TIPOARTICOLO.G21_CD_AZIENDA       = PRODOTTI.G22_CD_AZIENDA
                   AND TIPOARTICOLO.G21_CD_TIPO_ARTICOLO = PRODOTTI.G22_CD_TIPO_ARTICOLO
                WHERE RTRIM(RIGHEORD.E06_CD_AZIENDA) = 'AZ1'
                  AND RTRIM(TESTATAORD.E01_CD_STAGIONE) IN (" . implode(',', $placeholders) . ")
                  AND RTRIM(TIPOARTICOLO.G21_CD_TIPO_ARTICOLO) = 'PF'
                  AND RTRIM(TESTRIGORD.E02_ST_RECORD) = 'V'
                GROUP BY
                    RTRIM(PRODOTTI.G22_DESCRIZIONE_1),
                    RTRIM(PRODOTTI.G22_CODICE_2),
                    RTRIM(PRODOTTI.G22_DESCRIZIONE_3),
                    RTRIM(PRODOTTI.G22_DESCRIZIONE_6),
                    RTRIM(ANAGRAFICA.G22_FK_1),
                    RTRIM(ANAGRAFICA.G22_FK_2),
                    RTRIM(ANAGRAFICA.G22_FK_3),
                    RTRIM(ANAGRAFICA.G22_FK_6),
                    RTRIM(ANAGRAFICA.G22_FK_4)
            ";

            $rawRows = DB::connection('oracle')->select($sql, $binds);

            // 4) Pivot in PHP: GRIGLIA -> COMBO -> TAGLIA
            $blocks = []; // grid => [sizes=>[], rows=>combo=>...]
            foreach ($rawRows as $r) {
                $griglia = trim((string)($r->griglia_taglie ?? ''));
                if ($griglia === '') {
                    continue;
                }

                $sizes = $this->parseGrid($griglia);
                if (empty($sizes)) {
                    continue;
                }

                $sizeLabel = trim((string)($r->size_label ?? ''));
                if ($sizeLabel === '') {
                    $sizeLabel = trim((string)($r->taglia_raw ?? ''));
                }
                if ($sizeLabel === '') {
                    $sizeLabel = 'N/D';
                }

                $modello = trim((string)($r->modello ?? ''));
                $tessuto = trim((string)($r->tessuto ?? ''));
                $trattamento = trim((string)($r->trattamento ?? ''));
                $colore = trim((string)($r->colore ?? ''));

                $fk1 = trim((string)($r->fk1 ?? ''));
                $fk2 = trim((string)($r->fk2 ?? ''));
                $fk3 = trim((string)($r->fk3 ?? ''));
                $fk6 = trim((string)($r->fk6 ?? ''));

                // chiave combo richiesta: modello-tessuto-trattamento-colore (+ fk fallback)
                $comboKey = implode('|', [$modello, $tessuto, $trattamento, $colore, $fk1, $fk2, $fk3, $fk6]);

                if (!isset($blocks[$griglia])) {
                    $blocks[$griglia] = [
                        'griglia' => $griglia,
                        'sizes' => $sizes, // ordine castelletto, no sort
                        'rows' => [],      // comboKey => row
                        'col_totals' => array_fill_keys($sizes, 0.0),
                        'block_total' => 0.0,
                    ];
                }

                if (!isset($blocks[$griglia]['rows'][$comboKey])) {
                    $blocks[$griglia]['rows'][$comboKey] = [
                        'modello' => $modello,
                        'tessuto' => $tessuto,
                        'trattamento' => $trattamento,
                        'colore' => $colore,
                        'qty_by_size' => array_fill_keys($blocks[$griglia]['sizes'], 0.0),
                        'row_total' => 0.0,
                    ];
                }

                $qty = (float)($r->ordinato ?? 0);

                // metti qty solo se la size è presente nella griglia; altrimenti fallback N/D (se esiste)
                if (array_key_exists($sizeLabel, $blocks[$griglia]['rows'][$comboKey]['qty_by_size'])) {
                    $blocks[$griglia]['rows'][$comboKey]['qty_by_size'][$sizeLabel] += $qty;
                    $blocks[$griglia]['col_totals'][$sizeLabel] += $qty;
                } else {
                    // size non nel castelletto: la sommiamo solo nel totale riga/blocco
                    // (comportamento conservativo)
                }

                $blocks[$griglia]['rows'][$comboKey]['row_total'] += $qty;
                $blocks[$griglia]['block_total'] += $qty;
                $totaleGenerale += $qty;
            }

            // sort righe dentro blocco (come Java: cod2, descr3, descr6; qui: tessuto, trattamento, colore)
            foreach ($blocks as &$b) {
                $rows = array_values($b['rows']);
                usort($rows, function ($a, $c) {
                    $x = strcasecmp($a['tessuto'], $c['tessuto']);
                    if ($x !== 0) return $x;
                    $y = strcasecmp($a['trattamento'], $c['trattamento']);
                    if ($y !== 0) return $y;
                    return strcasecmp($a['colore'], $c['colore']);
                });
                $b['rows'] = $rows;
            }
            unset($b);

            // sort blocchi griglia
            uksort($blocks, function ($g1, $g2) {
                $a1 = $this->parseGrid($g1);
                $a2 = $this->parseGrid($g2);
                $h1 = $a1[0] ?? '';
                $h2 = $a2[0] ?? '';
                $i1 = is_numeric($h1) ? (int)$h1 : null;
                $i2 = is_numeric($h2) ? (int)$h2 : null;

                if ($i1 !== null && $i2 !== null) {
                    return $i1 <=> $i2 ?: strcasecmp($g1, $g2);
                }
                if ($i1 !== null) return -1;
                if ($i2 !== null) return 1;

                return strcasecmp($h1, $h2) ?: strcasecmp($g1, $g2);
            });

            $pivotBlocks = array_values($blocks);
        }

        return view('ordini-stagione.index', [
            'stagioniDisponibili' => $stagioniDisponibili,
            'stagioniSelezionate' => $stagioniSelezionate,
            'hasSubmittedFilter' => $hasSubmittedFilter,
            'pivotBlocks' => $pivotBlocks,
            'totaleGenerale' => $totaleGenerale,
        ]);
    }

    private function parseGrid(string $grid): array
    {
        $parts = array_map(fn ($x) => trim((string)$x), explode('-', $grid));
        $parts = array_values(array_filter($parts, fn ($x) => $x !== ''));

        // niente sort: mantiene ordine castelletto
        $out = [];
        foreach ($parts as $p) {
            if (!in_array($p, $out, true)) {
                $out[] = $p;
            }
        }

        return $out;
    }
}