<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class WarehousesImportOracle extends Command
{
    protected $signature = 'warehouses:import-oracle';
    protected $description = 'Importa/aggiorna i magazzini da Oracle (MADEVENETO.G02_MAGAZZINI)';

    public function handle(): int
    {
        $this->info('Avvio import magazzini da Oracle...');

        try {
            // Assumo connessione Oracle chiamata "oracle"
            $rows = DB::connection('oracle')->select("
                SELECT
                    G02_CD_MAGAZZINO AS code,
                    G02_DS_MAGAZZINO AS name
                FROM MADEVENETO.G02_MAGAZZINI
                WHERE G02_CD_MAGAZZINO IS NOT NULL
            ");

            if (empty($rows)) {
                $this->warn('Nessun magazzino trovato su Oracle.');
                return self::SUCCESS;
            }

            $now = now();
            $payload = [];

            foreach ($rows as $r) {
                $code = trim((string)($r->code ?? ''));
                $name = trim((string)($r->name ?? ''));

                if ($code === '') {
                    continue;
                }

                $payload[] = [
                    'code' => $code,
                    'name' => $name !== '' ? $name : $code,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (empty($payload)) {
                $this->warn('Nessun record valido da importare.');
                return self::SUCCESS;
            }

            DB::table('warehouses')->upsert(
                $payload,
                ['code'],
                ['name', 'updated_at']
            );

            $this->info('Import completato.');
            $this->line('Record elaborati: ' . count($payload));

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Errore import magazzini: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}