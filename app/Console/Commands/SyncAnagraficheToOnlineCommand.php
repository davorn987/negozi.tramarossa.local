<?php

namespace App\Console\Commands;

use App\Services\AnagraficheSyncPayloadService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SyncAnagraficheToOnlineCommand extends Command
{
    protected $signature = 'anagrafiche:sync-online';
    protected $description = 'Sync anagrafiche (warehouses + stores) verso online';

    public function handle(AnagraficheSyncPayloadService $payloadService): int
    {
        $productsUrl = (string) config('services.products_sync.url');   // es: https://.../api/products/sync
        $token = (string) config('services.products_sync.token');
        $timeout = (int) config('services.products_sync.timeout', 30);
        $verifySsl = (bool) config('services.products_sync.verify_ssl', true);

        if ($productsUrl === '' || $token === '') {
            $this->error('Config mancante: services.products_sync.url / token');
            return self::FAILURE;
        }

        // Derivo base host da /api/products/sync
        $baseUrl = preg_replace('#/api/products/sync$#', '', rtrim($productsUrl, '/'));
        if (!is_string($baseUrl) || $baseUrl === '') {
            $this->error('Impossibile derivare base URL da services.products_sync.url');
            return self::FAILURE;
        }

        $payload = $payloadService->buildPayload();

        $response = Http::timeout($timeout)
            ->withToken($token)
            ->withOptions(['verify' => $verifySsl])
            ->post($baseUrl . '/api/anagrafiche/sync', $payload);

        if (! $response->successful()) {
            $this->error("KO HTTP {$response->status()}");
            $this->line($response->body());
            return self::FAILURE;
        }

        $this->info('Sync anagrafiche completato');
        $this->line($response->body());

        return self::SUCCESS;
    }
}