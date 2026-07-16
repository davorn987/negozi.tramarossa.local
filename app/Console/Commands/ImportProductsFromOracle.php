<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportProductsFromOracle extends Command
{
    protected $signature = 'products:import-oracle {--chunk=1000}';
    protected $description = 'Importa prodotti da Oracle nel DB locale (full import, upsert su SKU)';

    public function handle(): int
    {
        $chunkSize = (int) $this->option('chunk');

        $runId = DB::table('sync_runs')->insertGetId([
            'channel' => 'oracle_to_local',
            'started_at' => now(),
            'status' => 'running',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $readCount = 0;
        $upsertCount = 0;

        try {
            $sql = <<<'SQL'
SELECT
    substr(gaa.G22_CODE39, 2) AS BARCODE,
    TO_CHAR(gaa.G22_BARCODE) AS EAN,
    gdt.G22_KEY AS SKU,
    ARCH_COLLEZIONI.G40_DESCRIZIONE AS GENERE,
    STILI_GENERI.G46_DESCRIZIONE AS TIPOLOGIA,
    ARCH_STILE.G60_NOTE AS TIPO_MODELLO,
    gdt.G22_DESCRIZIONE_1 AS MODELLO,
    gdt.G22_DESCRIZIONE_2 AS GRUPPOTESSUTO,
    gdt.G22_CODICE_2 AS TESSUTO,
    gdt.G22_DESCRIZIONE_3 AS TRATTAMENTO,
    gdt.G22_DESCRIZIONE_6 AS COLORE,
    gdt.G22_CODICE_4 AS TAGLIA
FROM G22_ANAGRAFICA_ARTICOLI gaa
LEFT OUTER JOIN G22_DESCR_TABLE gdt ON (gdt.G22_KEY = gaa.G22_KEY)
LEFT OUTER JOIN G60_ARCH_STILE ARCH_STILE ON (ARCH_STILE.G60_CODICE = gdt.G22_CODICE_1)
LEFT OUTER JOIN G40_ARCH_COLLEZIONI ARCH_COLLEZIONI ON (ARCH_COLLEZIONI.G40_CODICE = ARCH_STILE.G60_CD_COLLEZIONE)
LEFT OUTER JOIN G46_ARCH_STILI_GENERI STILI_GENERI ON (STILI_GENERI.G46_CODICE = ARCH_STILE.G60_CD_GENERE)
ORDER BY BARCODE
SQL;

            $rows = DB::connection('oracle')->select($sql);
            $readCount = count($rows);

            $now = now();
            $payload = [];

            foreach ($rows as $r) {
                $sku = $this->clean($r->sku ?? null);
                if (!$sku) {
                    continue;
                }

                $ean = $this->clean($r->ean ?? null);
                $barcode = $this->clean($r->barcode ?? null);

                $hashBase = implode('|', [
                    $sku,
                    $ean ?? '',
                    $barcode ?? '',
                    $this->clean($r->genere ?? null) ?? '',
                    $this->clean($r->tipologia ?? null) ?? '',
                    $this->clean($r->tipo_modello ?? null) ?? '',
                    $this->clean($r->modello ?? null) ?? '',
                    $this->clean($r->gruppotessuto ?? null) ?? '', // <-- ora nel hash
                    $this->clean($r->tessuto ?? null) ?? '',
                    $this->clean($r->trattamento ?? null) ?? '',
                    $this->clean($r->colore ?? null) ?? '',
                    $this->clean($r->taglia ?? null) ?? '',
                ]);

                $payload[] = [
                    'sku' => $sku,
                    'ean' => $ean,
                    'barcode' => $barcode,
                    'genere' => $this->clean($r->genere ?? null),
                    'tipologia' => $this->clean($r->tipologia ?? null),
                    'tipo_modello' => $this->clean($r->tipo_modello ?? null),
                    'modello' => $this->clean($r->modello ?? null),
                    'tessuto' => $this->clean($r->tessuto ?? null),
                    'cod_tessuto' => $this->clean($r->gruppotessuto ?? null), // <-- FIX
                    'trattamento' => $this->clean($r->trattamento ?? null),
                    'colore' => $this->clean($r->colore ?? null),
                    'taglia' => $this->clean($r->taglia ?? null),
                    'source_updated_at' => null,
                    'payload_hash' => hash('sha256', $hashBase),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($payload, $chunkSize) as $batch) {
                DB::table('products')->upsert(
                    $batch,
                    ['sku'],
                    [
                        'ean',
                        'barcode',
                        'genere',
                        'tipologia',
                        'tipo_modello',
                        'modello',
                        'tessuto',
                        'cod_tessuto',
                        'trattamento',
                        'colore',
                        'taglia',
                        'source_updated_at',
                        'payload_hash',
                        'updated_at',
                    ]
                );

                $upsertCount += count($batch);
                $this->info('Upsert batch: ' . count($batch));
            }

            DB::table('sync_runs')->where('id', $runId)->update([
                'finished_at' => now(),
                'read_count' => $readCount,
                'upsert_count' => $upsertCount,
                'status' => 'ok',
                'updated_at' => now(),
            ]);

            $this->info("✅ Import completato. Letti Oracle: {$readCount}, Upsert locali: {$upsertCount}");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            DB::table('sync_runs')->where('id', $runId)->update([
                'finished_at' => now(),
                'read_count' => $readCount,
                'upsert_count' => $upsertCount,
                'error_count' => 1,
                'status' => 'error',
                'message' => mb_substr($e->getMessage(), 0, 65000),
                'updated_at' => now(),
            ]);

            $this->error('❌ Errore import: ' . $e->getMessage());
            return self::FAILURE;
        }
    }

    private function clean($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $v = trim((string) $value);
        return $v === '' ? null : $v;
    }
}