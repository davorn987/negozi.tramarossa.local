<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProductsPushOnline extends Command
{
    protected $signature = 'products:push-online {--chunk=1000} {--debug}';
    protected $description = 'Push prodotti dal local al web via API';

    public function handle(): int
    {
        $url = config('services.products_sync.url');
        $token = config('services.products_sync.token');
        $timeout = (int) config('services.products_sync.timeout', 60);
        $verify = (bool) config('services.products_sync.verify_ssl', true);
        $chunk = max(1, (int) $this->option('chunk'));
        $debug = (bool) $this->option('debug');

        if (!$url || !$token) {
            $this->error('Config mancante: SYNC_PRODUCTS_URL / SYNC_PRODUCTS_TOKEN');
            return self::FAILURE;
        }

        $total = 0;

        DB::table('products')
            ->select([
                'sku',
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
            ])
            ->orderBy('sku')
            ->chunk($chunk, function ($rows) use ($url, $token, $timeout, $verify, $debug, &$total) {
                $records = $rows->map(function ($r) {
                    return [
                        'sku'               => $r->sku,
                        'ean'               => $r->ean,
                        'barcode'           => $r->barcode,
                        'genere'            => $r->genere,
                        'tipologia'         => $r->tipologia,
                        'tipo_modello'      => $r->tipo_modello,
                        'modello'           => $r->modello,
                        'tessuto'           => $r->tessuto,
                        'cod_tessuto'       => $r->cod_tessuto,
                        'trattamento'       => $r->trattamento,
                        'colore'            => $r->colore,
                        'taglia'            => $r->taglia,
                        'source_updated_at' => $r->source_updated_at,
                    ];
                })->values()->all();

                if ($debug) {
                    $first = $records[0] ?? null;
                    $this->line('DEBUG first record: ' . json_encode($first, JSON_UNESCAPED_UNICODE));
                    Log::info('products:push-online sample payload', ['first' => $first]);
                }

                $resp = Http::timeout($timeout)
                    ->withToken($token)
                    ->acceptJson()
                    ->withOptions(['verify' => $verify])
                    ->post($url, ['records' => $records]);

                if (!$resp->successful()) {
                    Log::error('products:push-online failed response', [
                        'status' => $resp->status(),
                        'body'   => $resp->body(),
                    ]);

                    throw new \RuntimeException(
                        "Push fallito HTTP {$resp->status()}: " . $resp->body()
                    );
                }

                $count = count($records);
                $total += $count;
                $this->info("Push batch: {$count}");
            });

        $this->info("✅ Push completato. Totale inviati: {$total}");
        return self::SUCCESS;
    }
}