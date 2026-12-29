<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientUpdateTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/clients';

    public function test_phone_can_be_updated_without_changing_other_fields(): void
    {
        $client = Client::factory()->create();

        $phone = '+8801799999999';

        $this->patchJson($this->endpoint($client), [
            'phone' => $phone,
        ])
            ->assertOk()
            ->assertJsonPath('data.phone', $phone)
            ->assertJsonPath('data.name', $client->name)
            ->assertJsonPath('data.email', $client->email);

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'name' => $client->name,
            'email' => $client->email,
            'phone' => $phone,
        ]);
    }

    public function test_name_and_email_can_be_updated(): void
    {
        $client = Client::factory()->create();

        $payload = [
            'name' => 'Updated Client',
            'email' => 'updated@example.test',
        ];

        $this->patchJson($this->endpoint($client), $payload)
            ->assertOk()
            ->assertJsonPath('data.name', $payload['name'])
            ->assertJsonPath('data.email', $payload['email']);

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            ...$payload,
        ]);
    }

    public function test_phone_can_be_cleared(): void
    {
        $client = Client::factory()->create([
            'phone' => '+8801711111111',
        ]);

        $this->patchJson($this->endpoint($client), [
            'phone' => null,
        ])
            ->assertOk()
            ->assertJsonPath('data.phone', null);

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'phone' => null,
        ]);
    }

    public function test_invalid_attributes_return_field_errors(): void
    {
        $client = Client::factory()->create();

        $this->patchJson($this->endpoint($client), [
            'name' => '',
            'email' => 'invalid-email',
            'phone' => str_repeat('1', 33),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name',
                'email',
                'phone',
            ]);

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'name' => $client->name,
            'email' => $client->email,
            'phone' => $client->phone,
        ]);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $client = Client::factory()->create();

        $another = Client::factory()->create();

        $this->patchJson($this->endpoint($client), [
            'email' => $another->email,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'email' => $client->email,
        ]);
    }

    public function test_current_email_is_accepted(): void
    {
        $client = Client::factory()->create();

        $this->patchJson($this->endpoint($client), [
            'email' => $client->email,
        ])
            ->assertOk()
            ->assertJsonPath('data.email', $client->email);
    }

    public function test_missing_client_returns_not_found(): void
    {
        $this->patchJson(self::ENDPOINT.'/999999999', [
            'phone' => '+8801711111111',
        ])->assertNotFound();
    }

    public function test_update_preserves_resource_consistency_and_account_data(): void
    {
        $client = Client::factory()->create();

        $account = Account::factory()->for($client)->create([
            'phone' => '+8801711111111',
            'balance' => '1500.2500',
        ]);

        $before = $this->getJson(self::ENDPOINT)
            ->assertOk()
            ->json('data.0');

        $updated = $this->patchJson($this->endpoint($client), [
            'phone' => '+8801722222222',
            'id' => 999999,
            'created_at' => '2020-01-01',
            'accounts_count' => 100,
        ])
            ->assertOk()
            ->json('data');

        $this->assertSame(
            array_keys($before),
            array_keys($updated)
        );

        $this->assertSame($before['id'], $updated['id']);

        $this->assertSame(
            $before['created_at'],
            $updated['created_at']
        );

        $this->assertSame(
            $before['accounts_count'],
            $updated['accounts_count']
        );

        $this->assertSame(
            $before['total_balance'],
            $updated['total_balance']
        );

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'phone' => $account->phone,
            'balance' => $account->balance,
        ]);

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'phone' => '+8801722222222',
        ]);

        $after = $this->getJson(self::ENDPOINT)
            ->assertOk()
            ->json('data.0');

        $this->assertSame($updated, $after);
    }

    private function endpoint(Client $client): string
    {
        return self::ENDPOINT.'/'.$client->id;
    }
}
