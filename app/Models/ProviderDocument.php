<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderDocument extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'provider_id',
        'doc_type',
        'doc_number',
        'doc_number_encrypted',
        'doc_number_last4',
        'doc_number_hash',
        'file_url',
        'file_path',
        'issued_by',
        'expires_on',
        'status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $hidden = [
        'doc_number_encrypted',
        'doc_number_hash',
    ];

    protected function casts(): array
    {
        return [
            'doc_number_encrypted' => 'encrypted',
            'expires_on' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    protected function maskedDocNumber(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->doc_number_last4
                ? 'XXXX-XXXX-' . $this->doc_number_last4
                : null
        );
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class, 'provider_id', 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}

