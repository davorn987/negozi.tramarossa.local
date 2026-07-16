<?php

namespace App\Console\Commands;

use App\Models\StockMovementBatch;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class StockMovementsTransmitOnline extends Command
{
    protected $signature = 'stock-movements:transmit-online
                            {--batch_id= : Trasmette solo un batch specifico}
                            {--date= : Trasmette solo i batch di una data YYYY-MM-DD}';

    protected $description = 'Trasmette solo i nuovi batch imported al sistema online';

    public function handle(): int
    {
        $batchId = $this->option('batch_id');
        $date = $this->option('date');

        $query = StockMovementBatch::query()
            ->with('lines')
            ->where('status', StockMovementBatch::STATUS_IMPORTED);

        if (! empty($batchId)) {
            $query->whereKey($batchId);
        }

        if (! empty($date)) {
            $query->whereDate('movement_date', $date);
        }

        $batches = $query
            ->orderBy('movement_date')
            ->orderBy('id')
            ->get();

        if ($batches->isEmpty()) {
            $this->warn('Nessun batch imported da trasmettere.');
            return self::SUCCESS;
        }

        $productsUrl = (string) config('services.products_sync.url');
        $apiKey = (string) config('services.products_sync.token');
        $timeout = (int) config('services.products_sync.timeout', 30);
        $verifySsl = (bool) config('services.products_sync.verify_ssl', true);

        if ($productsUrl === '' || $apiKey === '') {
            $this->error('Config mancante: services.products_sync.url / services.products_sync.token');
            return self::FAILURE;
        }

        $baseUrl = preg_replace(
            '#/api/products/sync$#',
            '',
            rtrim($productsUrl, '/')
        );

        if (! is_string($baseUrl) || $baseUrl === '') {
            $this->error('Impossibile derivare base URL da services.products_sync.url');
            return self::FAILURE;
        }

        $endpoint = $baseUrl . '/api/stock-movements/batches';

        $ok = 0;
        $ko = 0;

        foreach ($batches as $batch) {
            try {
                $payload = [
                    'batch_id' => $batch->id,
                    'external_id' => $batch->external_id,
                    'movement_date' => $batch->movement_date?->toDateString(),
                    'receiver_warehouse_code' => $batch->receiver_warehouse_code,
                    'status' => $batch->status,
                    'lines_count' => (int) $batch->lines_count,
                    'total_quantity' => (float) $batch->total_quantity,
                    'lines' => $batch->lines->map(fn ($line) => [
                        'external_id' => $line->external_id,
                        'movement_type' => $line->movement_type,
                        'warehouse_code' => $line->warehouse_code,
                        'store_id' => $line->store_id,
                        'sku' => $line->sku,
                        'modello' => $line->modello,
                        'tessuto' => $line->tessuto,
                        'trattamento' => $line->trattamento,
                        'colore' => $line->colore,
                        'taglia' => $line->taglia,
                        'quantity' => (float) $line->quantity,
                        'list_price' => $line->list_price !== null
                            ? (float) $line->list_price
                            : null,
                    ])->values()->all(),
                ];

                $response = Http::timeout($timeout)
                    ->withOptions(['verify' => $verifySsl])
                    ->acceptJson()
                    ->withToken($apiKey)
                    ->post($endpoint, $payload);

                if (! $response->successful()) {
                    $ko++;
                    $this->error(
                        "Batch {$batch->id} KO: HTTP {$response->status()} - {$response->body()}"
                    );
                    continue;
                }

                $responseData = $response->json();

                $onlineStatus = (string) data_get(
                    $responseData,
                    'status',
                    StockMovementBatch::STATUS_RECEIVED
                );

                $onlineReference = data_get($responseData, 'reference')
                    ?? data_get($responseData, 'id')
                    ?? data_get($responseData, 'data.reference')
                    ?? $batch->external_id;

                $onlineSyncedAt = data_get($responseData, 'syncedAt');

                DB::transaction(function () use (
                    $batch,
                    $onlineStatus,
                    $onlineReference,
                    $onlineSyncedAt
                ): void {
                    /*
                     * Protezione contro esecuzioni concorrenti:
                     * aggiorniamo solo se il batch è ancora imported.
                     */
                    $update = [
                        'status' => StockMovementBatch::STATUS_TRANSMITTED,
                        'transmitted_at' => now(),
                        'online_reference' => $onlineReference,
                    ];

                    /*
                     * Se il server risponde già synced, ad esempio per un
                     * retry di un batch già completato, allineiamo subito
                     * anche il locale.
                     */
                    if ($onlineStatus === StockMovementBatch::STATUS_SYNCED) {
                        $update['status'] = StockMovementBatch::STATUS_SYNCED;
                        $update['synced_at'] = $onlineSyncedAt
                            ? $onlineSyncedAt
                            : now();
                    }

                    StockMovementBatch::query()
                        ->whereKey($batch->id)
                        ->where(
                            'status',
                            StockMovementBatch::STATUS_IMPORTED
                        )
                        ->update($update);
                });

                $ok++;
                $this->info(
                    "Batch {$batch->id} trasmesso. Stato online: {$onlineStatus}"
                );
            } catch (Throwable $e) {
                $ko++;
                $this->error("Batch {$batch->id} errore: {$e->getMessage()}");
            }
        }

        $this->newLine();
        $this->info("Trasmissione completata. OK: {$ok} | KO: {$ko}");

        return $ko > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}