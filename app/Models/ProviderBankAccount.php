<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderBankAccount extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'provider_id',
        'account_name',
        'account_holder',
        'account_no_enc',
        'account_number_encrypted',
        'account_last4',
        'ifsc',
        'upi_id',
        'is_primary',
    ];

    protected $hidden = [
        'account_no_enc',
        'account_number_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'account_number_encrypted' => 'encrypted',
            'is_primary' => 'boolean',
        ];
    }

    protected function maskedAccount(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->account_last4
                ? 'XXXXXX' . $this->account_last4
                : null
        );
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class, 'provider_id', 'user_id');
    }
}

