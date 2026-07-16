<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class OracleTestConnection extends Command
{
    protected $signature = 'oracle:test-connection';
    protected $description = 'Test connessione Oracle e query di prova';

    public function handle(): int
    {
        try {
            // Test connessione base
            DB::connection('oracle')->getPdo();
            $this->info('✅ Connessione Oracle OK');

            // Test query minimale
            $row = DB::connection('oracle')->selectOne('SELECT 1 AS test_value FROM DUAL');
            $value = is_object($row) ? ($row->test_value ?? null) : ($row['test_value'] ?? null);

            $this->info('✅ Query su DUAL OK, test_value=' . $value);

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('❌ Errore connessione/query Oracle: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}