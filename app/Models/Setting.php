<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $record = static::where('key', $key)->first();
        return $record ? $record->value : $default;
    }

    public static function setValue(string $key, mixed $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value === null ? null : (string) $value]
        );
    }

    public static function isOtpEnabled(): bool
    {
        $val = static::getValue('otp_verification_enabled', '1');
        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    public static function getReferralBonusPoints(): int
    {
        return max(0, (int) static::getValue('referral_bonus_points', '50'));
    }

    public static function getMaxCreditPerBooking(): int
    {
        return max(0, (int) static::getValue('max_credit_per_booking', '10'));
    }
}

