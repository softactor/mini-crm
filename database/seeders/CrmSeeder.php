<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Client;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CrmSeeder extends Seeder
{
    private const STANDARD_CLIENT_COUNT = 50;

    private const BENCHMARK_CLIENT_COUNT = 3000;

    private const INSERT_BATCH_SIZE = 500;

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedPhoneScenarios();
            $this->seedStandardClients();
            $this->seedBenchmarkClients();
        });
    }

    private function seedPhoneScenarios(): void
    {
        $scenarios = [
            [
                'name' => 'Phone Sync - Single Number',
                'email' => 'sync-single@example.test',
                'phones' => [
                    '+8801711111111',
                    null,
                    '',
                ],
            ],
            [
                'name' => 'Phone Sync - Conflicting Numbers',
                'email' => 'sync-conflict@example.test',
                'phones' => [
                    '+8801722222222',
                    '+8801733333333',
                    null,
                ],
            ],
            [
                'name' => 'Phone Sync - All Empty',
                'email' => 'sync-empty@example.test',
                'phones' => [
                    null,
                    '',
                    null,
                ],
            ],
            [
                'name' => 'Client Without Accounts',
                'email' => 'no-accounts@example.test',
                'phones' => [],
            ],
        ];

        foreach ($scenarios as $scenario) {
            $client = Client::factory()->create([
                'name' => $scenario['name'],
                'email' => $scenario['email'],
                'phone' => null,
                'created_at' => now(),
            ]);

            foreach ($scenario['phones'] as $phone) {
                Account::factory()
                    ->for($client)
                    ->create([
                        'phone' => $phone,
                        'created_at' => now(),
                    ]);
            }
        }
    }

    private function seedStandardClients(): void
    {
        Client::factory()
            ->count(self::STANDARD_CLIENT_COUNT - 4)
            ->create()
            ->each(function (Client $client): void {
                Account::factory()
                    ->count(fake()->numberBetween(2, 5))
                    ->for($client)
                    ->create([
                        'created_at' => $client->created_at,
                    ]);
            });
    }

    private function seedBenchmarkClients(): void
    {
        $clients = Client::factory()
            ->count(self::BENCHMARK_CLIENT_COUNT)
            ->create();

        $batch = [];

        foreach ($clients as $client) {
            for ($i = 0; $i < 4; $i++) {
                $batch[] = Account::factory()->raw([
                    'client_id' => $client->id,
                    'created_at' => $client->created_at,
                ]);

                if (count($batch) >= self::INSERT_BATCH_SIZE) {
                    DB::table('accounts')->insert($batch);

                    $batch = [];
                }
            }
        }

        if ($batch !== []) {
            DB::table('accounts')->insert($batch);
        }
    }
}
