<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Services\AccountPhoneSyncService;
use Illuminate\Console\Command;

class SyncAccountPhones extends Command
{
    protected $signature = 'clients:sync-account-phones
                            {--client= : Synchronize a specific client ID}';

    protected $description =
        'Synchronize missing trading account phone numbers';

    public function handle(
        AccountPhoneSyncService $service
    ): int {
        $clientId = $this->option('client');

        if ($clientId !== null) {
            return $this->syncSingleClient(
                $service,
                $clientId
            );
        }

        $this->info('Starting account phone synchronization...');

        $startedAt = microtime(true);

        $summary = $service->syncAll();

        $this->table(
            ['Metric', 'Result'],
            [
                [
                    'Candidate clients processed',
                    $summary['clients_processed'],
                ],
                [
                    'Clients updated',
                    $summary['clients_updated'],
                ],
                [
                    'Accounts updated',
                    $summary['accounts_updated'],
                ],
                [
                    'Candidate clients skipped',
                    $summary['clients_skipped'],
                ],
                [
                    'Duration',
                    round(microtime(true) - $startedAt, 3).' seconds',
                ],
            ]
        );

        $this->info('Synchronization completed.');

        return self::SUCCESS;
    }

    private function syncSingleClient(
        AccountPhoneSyncService $service,
        mixed $clientId
    ): int {
        $id = filter_var(
            $clientId,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($id === false) {
            $this->error('Client ID must be a positive integer.');

            return self::FAILURE;
        }

        if (! Client::query()->whereKey($id)->exists()) {
            $this->error('Client not found.');

            return self::FAILURE;
        }

        $updated = $service->syncClient($id);

        $this->info("Accounts updated: {$updated}");

        return self::SUCCESS;
    }
}
