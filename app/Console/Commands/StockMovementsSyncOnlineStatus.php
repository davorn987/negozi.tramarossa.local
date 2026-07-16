<?php

namespace App\Console\Commands;

use App\Models\StockMovementBatch;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

class StockMovementsSyncOnlineStatus extends Command
{
    protected $signature = 'stock-movements:sync-online-status
                            {--warehouse= : Sincronizza un solo magazzino}
                            {--batch_id= : Sincronizza un solo batch}';

    protected $description = 'Aggiorna nel locale lo stato dei batch già presenti online';

    public function handle(): int
    {
        $warehouse = $this->option('warehouse');
        $batchId = $this->option('batch_id');

        /*
         * Consideriamo soltanto i batch locali ancora non sincronizzati.
         * I batch già synced non vengono mai modificati.
         */
        $query = StockMovementBatch::query()
            ->whereIn('status', [
                StockMovementBatch::STATUS_TRANSMITTED,
                StockMovementBatch::STATUS_RECEIVED,
            ])
            ->whereNotNull('online_reference');

        if ($warehouse) {
            $query->where(
                'receiver_warehouse_code',
                $warehouse
            );
        }

        if ($batchId) {
            $query->whereKey($batchId);
        }

        $localBatches = $query
            ->orderBy('movement_date')
            ->orderBy('id')
            ->get();

        if ($localBatches->isEmpty()) {
            $this->info(
                'Nessun batch locale da sincronizzare.'
            );

            return self::SUCCESS;
        }

        $productsUrl = (string) config(
            'services.products_sync.url'
        );

        $apiKey = (string) config(
            'services.products_sync.token'
        );

        $timeout = (int) config(
            'services.products_sync.timeout',
            30
        );

        $verifySsl = (bool) config(
            'services.products_sync.verify_ssl',
            true
        );

        if ($productsUrl === '' || $apiKey === '') {
            $this->error(
                'Config mancante: '
                . 'services.products_sync.url / '
                . 'services.products_sync.token'
            );

            return self::FAILURE;
        }

        $baseUrl = preg_replace(
            '#/api/products/sync$#',
            '',
            rtrim($productsUrl, '/')
        );

        if (! is_string($baseUrl) || $baseUrl === '') {
            $this->error(
                'Impossibile derivare base URL da '
                . 'services.products_sync.url'
            );

            return self::FAILURE;
        }

        $endpoint = $baseUrl . '/api/stock-movements/batches';

        /*
         * Recuperiamo online i batch per magazzino.
         * L'endpoint richiede store_code.
         */
        $onlineByExternalId = collect();
        $errors = 0;

        foreach (
            $localBatches
                ->groupBy('receiver_warehouse_code')
            as $storeCode => $batches
        ) {
            try {
                $response = Http::timeout($timeout)
                    ->withOptions([
                        'verify' => $verifySsl,
                    ])
                    ->acceptJson()
                    ->withToken($apiKey)
                    ->get($endpoint, [
                        'store_code' => $storeCode,
                    ]);

                if (! $response->successful()) {
                    $errors++;

                    $this->error(
                        "Errore lettura online {$storeCode}: "
                        . "HTTP {$response->status()} - "
                        . $response->body()
                    );

                    continue;
                }

                $onlineRows = data_get(
                    $response->json(),
                    'data',
                    []
                );

                if (! is_array($onlineRows)) {
                    $this->warn(
                        "Risposta online non valida per {$storeCode}."
                    );

                    continue;
                }

                foreach ($onlineRows as $onlineBatch) {
                    $externalId = data_get(
                        $onlineBatch,
                        'externalId'
                    );

                    if (
                        is_string($externalId)
                        && $externalId !== ''
                    ) {
                        $onlineByExternalId->put(
                            $externalId,
                            $onlineBatch
                        );
                    }
                }
            } catch (Throwable $exception) {
                $errors++;

                $this->error(
                    "Errore lettura online {$storeCode}: "
                    . $exception->getMessage()
                );
            }
        }

        $synced = 0;

        foreach ($localBatches as $batch) {
            try {
                $onlineBatch = $onlineByExternalId->get(
                    $batch->external_id
                );

                if (! $onlineBatch) {
                    $this->line(
                        "Batch {$batch->id}: "
                        . "non trovato online nell'elenco disponibile."
                    );

                    continue;
                }

                $onlineStatus = (string) data_get(
                    $onlineBatch,
                    'status',
                    ''
                );

                /*
                 * Se online è ancora received, il batch deve rimanere
                 * transmitted nel database locale.
                 */
                if (
                    $onlineStatus
                    !== StockMovementBatch::STATUS_SYNCED
                ) {
                    $this->line(
                        "Batch {$batch->id}: "
                        . "stato online {$onlineStatus}, "
                        . "nessun aggiornamento."
                    );

                    continue;
                }

                $onlineSyncedAt = data_get(
                    $onlineBatch,
                    'syncedAt'
                );

                $syncedAt = $this->normalizeDateTime(
                    $onlineSyncedAt
                );

                $onlineReference = data_get(
                    $onlineBatch,
                    'onlineReference'
                ) ?: $batch->online_reference;

                /*
                 * Protezione contro esecuzioni concorrenti:
                 * aggiorniamo soltanto transmitted o received.
                 * Un batch già synced non viene mai toccato.
                 */
                $updated = StockMovementBatch::query()
                    ->whereKey($batch->id)
                    ->whereIn('status', [
                        StockMovementBatch::STATUS_TRANSMITTED,
                        StockMovementBatch::STATUS_RECEIVED,
                    ])
                    ->update([
                        'status' => StockMovementBatch::STATUS_SYNCED,
                        'synced_at' => $syncedAt,
                        'online_reference' => $onlineReference,
                    ]);

                if ($updated > 0) {
                    $synced++;

                    $this->info(
                        "Batch {$batch->id}: "
                        . "local aggiornato a synced."
                    );
                } else {
                    $this->line(
                        "Batch {$batch->id}: "
                        . "non aggiornato, stato locale già cambiato."
                    );
                }
            } catch (Throwable $exception) {
                $errors++;

                $this->error(
                    "Batch {$batch->id}: errore durante "
                    . "l'aggiornamento locale: "
                    . $exception->getMessage()
                );
            }
        }

        $this->newLine();

        $this->info(
            'Sincronizzazione stati completata. '
            . "Aggiornati: {$synced} | Errori: {$errors}"
        );

        return $errors > 0
            ? self::FAILURE
            : self::SUCCESS;
    }

    /**
     * Converte la data restituita dall'API online, ad esempio:
     *
     * 2026-07-14T10:04:32.000000Z
     *
     * nel formato compatibile con una colonna MySQL DATETIME/TIMESTAMP:
     *
     * 2026-07-14 12:04:32
     */
    private function normalizeDateTime(mixed $value): string
    {
        if (
            ! is_string($value)
            || trim($value) === ''
        ) {
            return now()->format('Y-m-d H:i:s');
        }

        return Carbon::parse($value)
            ->setTimezone(
                config('app.timezone', 'Europe/Rome')
            )
            ->format('Y-m-d H:i:s');
    }
}