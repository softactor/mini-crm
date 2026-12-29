<?php

namespace App\Queries;

use App\Models\Client;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ClientQuery
{
    public const PER_PAGE = 20;

    public const DEFAULT_SORT = 'desc';

    /**
     * Build the reusable client summary query.
     *
     * @return Builder<Client>
     */
    public function withSummary(): Builder
    {
        return Client::query()
            ->withCount('accounts')
            ->withSum('accounts as total_balance', 'balance');
    }

    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $query = $this->withSummary();

        $this->applySearch(
            $query,
            $filters['search'] ?? null
        );

        $this->applyCurrencyFilter(
            $query,
            $filters['currency'] ?? null
        );

        $sort = $filters['sort'] ?? self::DEFAULT_SORT;

        return $query
            ->orderBy('created_at', $sort)
            ->orderBy('id', $sort)
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    private function applySearch(
        Builder $query,
        ?string $search
    ): void {
        if ($search === null || $search === '') {
            return;
        }

        $pattern = '%'.str_replace(
            ['!', '%', '_'],
            ['!!', '!%', '!_'],
            $search
        ).'%';

        $query->where(function (Builder $builder) use ($pattern): void {
            $builder
                ->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("email LIKE ? ESCAPE '!'", [$pattern]);
        });
    }

    private function applyCurrencyFilter(
        Builder $query,
        ?string $currency
    ): void {
        if ($currency === null || $currency === '') {
            return;
        }

        $query->whereHas(
            'accounts',
            function (Builder $builder) use ($currency): void {
                $builder->where('currency', $currency);
            }
        );
    }
}
