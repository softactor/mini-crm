<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    protected $model = Account::class;

    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'account_number' => fake()
                ->unique()
                ->numerify('ACC-############'),
            'balance' => fake()->randomFloat(4, 0, 100000),
            'currency' => fake()->randomElement([
                'USD',
                'EUR',
                'GBP',
                'AUD',
                'CAD',
            ]),
            'phone' => fake()->optional(0.6)->e164PhoneNumber(),
            'created_at' => fake()->dateTimeBetween(
                '2025-01-01',
                'now'
            ),
        ];
    }

    public function withoutPhone(): static
    {
        return $this->state(fn (array $attributes) => [
            'phone' => null,
        ]);
    }

    public function withPhone(string $phone): static
    {
        return $this->state(fn (array $attributes) => [
            'phone' => $phone,
        ]);
    }

    public function inCurrency(string $currency): static
    {
        return $this->state(fn (array $attributes) => [
            'currency' => $currency,
        ]);
    }
}
