<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Client;
use App\Services\AccountPhoneSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountPhoneSyncTest extends TestCase
{
    use RefreshDatabase;

    private AccountPhoneSyncService $service;

    private const PHONE_A = '+8801711111111';

    private const PHONE_B = '+8801722222222';

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(AccountPhoneSyncService::class);
    }

    public function test_single_distinct_phone_fills_missing_phones(): void
    {
        $client = $this->createClientWithPhones([
            self::PHONE_A,
            null,
            '',
        ]);

        $updated = $this->service->syncClient($client->id);

        $this->assertSame(2, $updated);

        $this->assertPhones($client, [
            self::PHONE_A,
            self::PHONE_A,
            self::PHONE_A,
        ]);
    }

    public function test_conflicting_phones_remain_unchanged(): void
    {
        $phones = [
            self::PHONE_A,
            self::PHONE_B,
            null,
        ];

        $client = $this->createClientWithPhones($phones);

        $updated = $this->service->syncClient($client->id);

        $this->assertSame(0, $updated);

        $this->assertPhones($client, $phones);
    }

    public function test_all_empty_phones_remain_unchanged(): void
    {
        $phones = [null, '', null];

        $client = $this->createClientWithPhones($phones);

        $updated = $this->service->syncClient($client->id);

        $this->assertSame(0, $updated);

        $this->assertPhones($client, $phones);
    }

    public function test_identical_populated_phones_are_not_conflicts(): void
    {
        $client = $this->createClientWithPhones([
            self::PHONE_A,
            self::PHONE_A,
            null,
        ]);

        $updated = $this->service->syncClient($client->id);

        $this->assertSame(1, $updated);

        $this->assertPhones($client, [
            self::PHONE_A,
            self::PHONE_A,
            self::PHONE_A,
        ]);
    }

    public function test_synchronization_is_idempotent(): void
    {
        $client = $this->createClientWithPhones([
            self::PHONE_A,
            null,
        ]);

        $this->assertSame(
            1,
            $this->service->syncClient($client->id)
        );

        $this->assertSame(
            0,
            $this->service->syncClient($client->id)
        );

        $this->assertPhones($client, [
            self::PHONE_A,
            self::PHONE_A,
        ]);
    }

    public function test_client_phone_is_not_used_as_source(): void
    {
        $client = Client::factory()->create([
            'phone' => self::PHONE_A,
        ]);

        Account::factory()
            ->count(2)
            ->for($client)
            ->withoutPhone()
            ->create();

        $this->assertSame(
            0,
            $this->service->syncClient($client->id)
        );

        $this->assertPhones($client, [null, null]);
    }

    public function test_client_without_accounts_is_unchanged(): void
    {
        $client = Client::factory()->create();

        $this->assertSame(
            0,
            $this->service->syncClient($client->id)
        );
    }

    public function test_command_synchronizes_only_eligible_clients(): void
    {
        $eligible = $this->createClientWithPhones([
            self::PHONE_A,
            null,
        ]);

        $conflicting = $this->createClientWithPhones([
            self::PHONE_A,
            self::PHONE_B,
            null,
        ]);

        $empty = $this->createClientWithPhones([
            null,
            null,
        ]);

        $this->artisan('clients:sync-account-phones')
            ->assertExitCode(0);

        $this->assertPhones($eligible, [
            self::PHONE_A,
            self::PHONE_A,
        ]);

        $this->assertPhones($conflicting, [
            self::PHONE_A,
            self::PHONE_B,
            null,
        ]);

        $this->assertPhones($empty, [
            null,
            null,
        ]);
    }

    private function createClientWithPhones(array $phones): Client
    {
        $client = Client::factory()->create();

        foreach ($phones as $phone) {
            Account::factory()
                ->for($client)
                ->create(['phone' => $phone]);
        }

        return $client;
    }

    private function assertPhones(
        Client $client,
        array $expected
    ): void {
        $actual = $client->accounts()
            ->orderBy('id')
            ->pluck('phone')
            ->all();

        $this->assertSame($expected, $actual);
    }
}
