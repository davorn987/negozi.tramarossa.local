<?php

namespace App\Console\Commands;

use App\Models\StockMovementBatch;
use App\Models\StockMovementLine;
use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class StockMovementsImportOracle extends Command
{
    protected $signature = 'stock-movements:import-oracle
                            {--warehouse= : Codice magazzino, es. TR-VI}
                            {--from= : Data inizio YYYY-MM-DD}
                            {--to= : Data fine YYYY-MM-DD}';

    protected $description = 'Importa movimenti da Oracle in stock_movement_batches + stock_movement_lines';

    public function handle(): int
    {
        $warehouse = $this->option('warehouse');
        $from = $this->option('from') ?: now()->startOfMonth()->toDateString();
        $to = $this->option('to') ?: now()->toDateString();

        $this->info(
            "Import movimenti dal {$from} al {$to}"
            . ($warehouse ? " | warehouse: {$warehouse}" : '')
        );

        try {
            /*
             * Importiamo soltanto i magazzini associati ai negozi.
             */
            $stores = Store::query()
                ->whereNotNull('warehouse_id')
                ->with('warehouse:id,code')
                ->get();

            $storeByWarehouseCode = $stores
                ->filter(fn (Store $store) => $store->warehouse?->code)
                ->keyBy(fn (Store $store) => $store->warehouse->code);

            $allowedWarehouseCodes = $storeByWarehouseCode
                ->keys()
                ->values()
                ->all();

            if (empty($allowedWarehouseCodes)) {
                $this->warn(
                    'Nessun magazzino associato ai negozi. Import annullato.'
                );

                return self::SUCCESS;
            }

            $sql = <<<'SQL'
WITH articoli AS (
    SELECT
        a.G22_KEY,
        a.G22_CODICE_1,
        a.G22_CODICE_2,
        a.G22_CODICE_3,
        a.G22_CODICE_6,
        a.G22_CODICE_4,
        a.G22_DESCRIZIONE_1 AS modello,
        a.G22_DESCRIZIONE_2 AS tessuto,
        a.G22_DESCRIZIONE_3 AS trattamento,
        a.G22_DESCRIZIONE_6 AS colore,
        a.G22_CODICE_4 AS taglia
    FROM G22_DESCR_TABLE a
    WHERE a.G22_CD_TIPO_ARTICOLO = 'PF'
),
listini_europa AS (
    SELECT
        t.C30_ID_LISTINO,
        t.SD_DT_INS
    FROM C30_TEST_LIST_CLI t
    WHERE t.C30_CD_AZIENDA = 'AZ1'
      AND t.C30_KEY_C32 = 1
      AND t.C30_ST_RECORD = 'V'
      AND t.C30_FLAG_ATTIVO = 'S'
),
prezzi_ranked AS (
    SELECT
        a.G22_KEY AS g22_key,
        (d.C31_PREZZO_UNI * 3) AS list_price,
        ROW_NUMBER() OVER (
            PARTITION BY a.G22_KEY
            ORDER BY
                (
                    CASE
                        WHEN d.C31_CODICE_1 = a.G22_CODICE_1 THEN 1
                        ELSE 0
                    END
                    + CASE
                        WHEN d.C31_CODICE_2 = a.G22_CODICE_2 THEN 1
                        ELSE 0
                    END
                    + CASE
                        WHEN d.C31_CODICE_3 = a.G22_CODICE_3 THEN 1
                        ELSE 0
                    END
                    + CASE
                        WHEN d.C31_CODICE_6 = a.G22_CODICE_6 THEN 1
                        ELSE 0
                    END
                ) DESC,
                t.SD_DT_INS DESC,
                d.SD_DT_INS DESC
        ) AS rn
    FROM articoli a
    JOIN listini_europa t
        ON 1 = 1
    JOIN C31_DETT_LIST_CLI d
        ON d.C31_CD_AZIENDA = 'AZ1'
       AND d.C31_ID_LISTINO = t.C30_ID_LISTINO
    WHERE d.C31_ST_RECORD = 'V'
      AND d.C31_FLAG_ATTIVO = 'S'
      AND d.C31_CD_VALUTA = 'EUR'
      AND (
            d.C31_CODICE_1 = a.G22_CODICE_1
            OR d.C31_CODICE_1 = '*'
            OR d.C31_CODICE_1 IS NULL
      )
      AND (
            d.C31_CODICE_2 = a.G22_CODICE_2
            OR d.C31_CODICE_2 = '*'
            OR d.C31_CODICE_2 IS NULL
      )
      AND (
            d.C31_CODICE_3 = a.G22_CODICE_3
            OR d.C31_CODICE_3 = '*'
            OR d.C31_CODICE_3 IS NULL
      )
      AND (
            d.C31_CODICE_6 = a.G22_CODICE_6
            OR d.C31_CODICE_6 = '*'
            OR d.C31_CODICE_6 IS NULL
      )
),
prezzi AS (
    SELECT
        g22_key,
        list_price
    FROM prezzi_ranked
    WHERE rn = 1
)
SELECT
    TRUNC(m.M01_DT_MOVIMENTO) AS movement_date,
    m.M01_CD_CAUSALE AS movement_type,
    m.M01_CD_MAGAZZINO AS warehouse_code,
    a.G22_KEY AS sku,
    a.modello AS modello,
    a.tessuto AS tessuto,
    a.trattamento AS trattamento,
    a.colore AS colore,
    a.taglia AS taglia,
    p.list_price AS list_price,
    SUM(
        CASE
            WHEN c.G03_FL_GIACENZA = 0
                THEN (m.M01_QTA_MOVIMENTO * -1)
            ELSE m.M01_QTA_MOVIMENTO
        END
    ) AS quantity
FROM M01_MOVIMENTI_MAGAZZINO m
LEFT JOIN articoli a
    ON a.G22_KEY = m.M01_KEY_G22
LEFT JOIN G03_CAUSALI_MAG c
    ON c.G03_CD_CAUSALE = m.M01_CD_CAUSALE
LEFT JOIN prezzi p
    ON p.g22_key = m.M01_KEY_G22
WHERE m.M01_CD_TIPO_ART = 'PF'
  AND m.M01_CD_CAUSALE IN ('CF', 'CTM')
  AND m.M01_DT_MOVIMENTO >= TO_DATE(:from_date, 'YYYY-MM-DD')
  AND m.M01_DT_MOVIMENTO < TO_DATE(:to_date, 'YYYY-MM-DD') + 1
  AND (:warehouse IS NULL OR m.M01_CD_MAGAZZINO = :warehouse)
GROUP BY
    TRUNC(m.M01_DT_MOVIMENTO),
    m.M01_CD_CAUSALE,
    m.M01_CD_MAGAZZINO,
    a.G22_KEY,
    a.modello,
    a.tessuto,
    a.trattamento,
    a.colore,
    a.taglia,
    p.list_price
ORDER BY
    movement_date,
    movement_type,
    warehouse_code,
    sku
SQL;

            $rows = DB::connection('oracle')->select($sql, [
                'from_date' => $from,
                'to_date' => $to,
                'warehouse' => $warehouse,
            ]);

            if (empty($rows)) {
                $this->warn('Nessun movimento trovato.');

                return self::SUCCESS;
            }

            /*
             * Memorizziamo solo i batch effettivamente modificabili.
             * Servono per ricalcolare conteggi e quantità alla fine.
             */
            $touchedBatchIds = [];

            DB::transaction(function () use (
                $rows,
                $storeByWarehouseCode,
                $allowedWarehouseCodes,
                &$touchedBatchIds
            ): void {
                foreach ($rows as $row) {
                    $warehouseCode = (string) ($row->warehouse_code ?? '');

                    if (! in_array(
                        $warehouseCode,
                        $allowedWarehouseCodes,
                        true
                    )) {
                        continue;
                    }

                    $movementDate = Carbon::parse(
                        $row->movement_date
                    )->toDateString();

                    $movementType = (string) ($row->movement_type ?? '');
                    $sku = (int) ($row->sku ?? 0);

                    if (
                        $movementType === ''
                        || $warehouseCode === ''
                        || $sku <= 0
                    ) {
                        continue;
                    }

                    $modello = $row->modello ?? null;
                    $tessuto = $row->tessuto ?? null;
                    $trattamento = $row->trattamento ?? null;
                    $colore = $row->colore ?? null;
                    $taglia = $row->taglia ?? null;

                    $oracleListPrice = isset($row->list_price)
                        ? (float) $row->list_price
                        : null;

                    $quantity = isset($row->quantity)
                        ? (float) $row->quantity
                        : 0.0;

                    /** @var Store|null $store */
                    $store = $storeByWarehouseCode->get($warehouseCode);
                    $storeId = $store?->id;

                    /*
                     * Ignora i carichi per i negozi configurati
                     * con ignore_inbound_movements.
                     */
                    if (
                        $store
                        && $store->ignore_inbound_movements
                        && $quantity > 0
                    ) {
                        continue;
                    }

                    $batchExternalId = hash(
                        'sha256',
                        implode('|', [
                            $movementDate,
                            $warehouseCode,
                        ])
                    );

                    $batch = StockMovementBatch::query()
                        ->where('external_id', $batchExternalId)
                        ->first();

                    if ($batch) {
                        /*
                         * I batch già trasmessi, ricevuti o sincronizzati
                         * sono definitivi e non devono essere modificati
                         * dall'import Oracle.
                         */
                        if (in_array($batch->status, [
                            StockMovementBatch::STATUS_TRANSMITTED,
                            StockMovementBatch::STATUS_RECEIVED,
                            StockMovementBatch::STATUS_SYNCED,
                        ], true)) {
                            continue;
                        }
                    } else {
                        $batch = StockMovementBatch::query()->create([
                            'external_id' => $batchExternalId,
                            'movement_date' => $movementDate,
                            'receiver_warehouse_code' => $warehouseCode,
                            'status' => StockMovementBatch::STATUS_IMPORTED,
                            'lines_count' => 0,
                            'total_quantity' => 0,
                        ]);
                    }

                    /*
                     * Se il batch esistente non è imported, non deve essere
                     * modificato. Il controllo precedente copre gli stati
                     * avanzati; questo protegge anche eventuali stati anomali.
                     */
                    if (
                        $batch->status !== StockMovementBatch::STATUS_IMPORTED
                    ) {
                        continue;
                    }

                    $finalListPrice = $oracleListPrice;

                    if ($store && $store->store_type === 'factory') {
                        $finalListPrice = $this->computeFactoryPrice(
                            $modello,
                            $tessuto,
                            $trattamento,
                            $colore,
                            $taglia
                        );
                    }

                    $lineExternalId = hash(
                        'sha256',
                        implode('|', [
                            $batch->id,
                            $movementType,
                            $warehouseCode,
                            $sku,
                            number_format(
                                $finalListPrice ?? 0,
                                2,
                                '.',
                                ''
                            ),
                            number_format(
                                $quantity,
                                3,
                                '.',
                                ''
                            ),
                        ])
                    );

                    StockMovementLine::query()->updateOrCreate(
                        ['external_id' => $lineExternalId],
                        [
                            'batch_id' => $batch->id,
                            'movement_type' => $movementType,
                            'warehouse_code' => $warehouseCode,
                            'store_id' => $storeId,
                            'sku' => $sku,
                            'modello' => $modello,
                            'tessuto' => $tessuto,
                            'trattamento' => $trattamento,
                            'colore' => $colore,
                            'taglia' => $taglia,
                            'list_price' => $finalListPrice,
                            'quantity' => $quantity,
                        ]
                    );

                    $touchedBatchIds[$batch->id] = true;
                }
            });

            /*
             * Ricalcoliamo soltanto i batch imported realmente toccati
             * da questo import. Mai transmitted, received o synced.
             */
            $batchIds = array_keys($touchedBatchIds);

            if (! empty($batchIds)) {
                StockMovementBatch::query()
                    ->whereIn('id', $batchIds)
                    ->where(
                        'status',
                        StockMovementBatch::STATUS_IMPORTED
                    )
                    ->each(function (
                        StockMovementBatch $batch
                    ): void {
                        $batch->update([
                            'lines_count' => $batch->lines()->count(),
                            'total_quantity' => (float) $batch
                                ->lines()
                                ->sum('quantity'),
                        ]);
                    });
            }

            $this->info(
                'Import completato. '
                . 'Batch modificabili: ' . count($touchedBatchIds)
            );

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error(
                'Errore import movimenti: '
                . $exception->getMessage()
            );

            return self::FAILURE;
        }
    }

    private function computeFactoryPrice(
        ?string $modello,
        ?string $tessuto,
        ?string $trattamento,
        ?string $colore,
        ?string $taglia
    ): float {
        $text = mb_strtoupper(trim(implode(' ', array_filter([
            $modello,
            $tessuto,
            $trattamento,
            $colore,
            $taglia,
        ]))));

        if (str_contains($text, 'BERMUDA')) {
            return 150.00;
        }

        $isDonna = str_contains($text, 'DONNA')
            || str_contains($text, 'WOMAN');

        if ($isDonna) {
            return 250.00;
        }

        $isUomo = str_contains($text, 'UOMO')
            || str_contains($text, 'MAN');

        if ($isUomo) {
            return 270.00;
        }

        return 150.00;
    }
}