<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Client;
use App\Queries\ClientQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClientIndexTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/clients';

    public function test_clients_are_paginated_by_twenty(): void
    {
        Client::factory()->count(25)->create();

        $this->getJson(self::ENDPOINT)
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.total', 25)
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson(self::ENDPOINT.'?page=2')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_client_summary_contains_correct_aggregates(): void
    {
        $client = Client::factory()->create();

        Account::factory()->for($client)->create([
            'balance' => '1000.2500',
        ]);

        Account::factory()->for($client)->create([
            'balance' => '500.5000',
        ]);

        $this->getJson(self::ENDPOINT)
            ->assertOk()
            ->assertJsonPath('data.0.id', $client->id)
            ->assertJsonPath('data.0.accounts_count', 2)
            ->assertJsonPath('data.0.total_balance', '1500.7500');
    }

    public function test_currency_filter_preserves_all_account_aggregates(): void
    {
        $matching = Client::factory()->create();

        $excluded = Client::factory()->create();

        Account::factory()->for($matching)->create([
            'currency' => 'USD',
            'balance' => '1000.0000',
        ]);

        Account::factory()->for($matching)->create([
            'currency' => 'EUR',
            'balance' => '2000.0000',
        ]);

        Account::factory()->for($excluded)->create([
            'currency' => 'GBP',
        ]);

        $this->getJson(self::ENDPOINT.'?currency=USD')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matching->id)
            ->assertJsonPath('data.0.accounts_count', 2)
            ->assertJsonPath('data.0.total_balance', '3000.0000');
    }

    public function test_clients_can_be_searched_by_name_or_email(): void
    {
        $matching = Client::factory()->create([
            'name' => 'Unique Trading Client',
            'email' => 'special@example.test',
        ]);

        Client::factory()->create([
            'name' => 'Another Customer',
            'email' => 'another@example.test',
        ]);

        $this->getJson(self::ENDPOINT.'?search=Trading')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matching->id);

        $this->getJson(self::ENDPOINT.'?search=special')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matching->id);
    }

    public function test_clients_can_be_sorted_by_creation_date(): void
    {
        $older = Client::factory()->create([
            'created_at' => '2026-01-01 10:00:00',
        ]);

        $newer = Client::factory()->create([
            'created_at' => '2026-02-01 10:00:00',
        ]);

        $this->getJson(self::ENDPOINT)
            ->assertOk()
            ->assertJsonPath('data.0.id', $newer->id);

        $this->getJson(self::ENDPOINT.'?sort=asc')
            ->assertOk()
            ->assertJsonPath('data.0.id', $older->id);
    }

    public function test_invalid_filters_return_validation_errors(): void
    {
        $this->getJson(
            self::ENDPOINT.'?currency=US&sort=invalid&page=0'
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'currency',
                'sort',
                'page',
            ]);
    }

    public function test_summary_query_avoids_n_plus_one(): void
    {
        Client::factory()
            ->count(20)
            ->has(Account::factory()->count(3))
            ->create();

        DB::enableQueryLog();
        DB::flushQueryLog();

        try {
            $result = app(ClientQuery::class)->paginate();

            $this->assertCount(20, $result->items());

            $this->assertCount(2, DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }
}
