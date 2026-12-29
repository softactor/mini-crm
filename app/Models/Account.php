<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Account extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'client_id',
        'account_number',
        'balance',
        'currency',
        'phone',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:4',
            'created_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
