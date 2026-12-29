<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Client;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AccountPhoneSyncService
{
    private const CHUNK_SIZE = 200;

    private const TRANSACTION_ATTEMPTS = 3;

    public function syncAll(): array
    {
        $summary = [
            'clients_processed' => 0,
            'clients_updated' => 0,
            'accounts_updated' => 0,
            'clients_skipped' => 0,
        ];

        Client::query()
            ->select('id')
            ->whereHas('accounts', function (Builder $query): void {
                $this->whereMissingPhone($query);
            })
            ->whereHas('accounts', function (Builder $query): void {
                $query
                    ->whereNotNull('phone')
                    ->where('phone', '!=', '');
            })
            ->chunkById(
                self::CHUNK_SIZE,
                function ($clients) use (&$summary): void {
                    foreach ($clients as $client) {
                        $updated = $this->syncClient($client->id);

                        $summary['clients_processed']++;
                        $summary['accounts_updated'] += $updated;

                        if ($updated > 0) {
                            $summary['clients_updated']++;
                        } else {
                            $summary['clients_skipped']++;
                        }
                    }
                }
            );

        return $summary;
    }

    public function syncClient(int $clientId): int
    {
        return DB::transaction(
            function () use ($clientId): int {
                $accounts = Account::query()
                    ->where('client_id', $clientId)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get(['id', 'phone']);

                $phones = $accounts
                    ->pluck('phone')
                    ->filter(
                        fn (?string $phone): bool => $phone !== null && $phone !== ''
                    )
                    ->uniqueStrict()
                    ->values();

                if ($phones->count() !== 1) {
                    return 0;
                }

                $phone = $phones->first();

                $query = Account::query()
                    ->where('client_id', $clientId);

                $this->whereMissingPhone($query);

                return $query->update([
                    'phone' => $phone,
                ]);
            },
            self::TRANSACTION_ATTEMPTS
        );
    }

    private function whereMissingPhone(Builder $query): void
    {
        $query->where(function (Builder $builder): void {
            $builder
                ->whereNull('phone')
                ->orWhere('phone', '');
        });
    }
}
