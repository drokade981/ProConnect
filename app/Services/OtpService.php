<?php

namespace App\Services;

use App\Contracts\SmsGateway;
use App\Models\OtpVerification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public const MAX_ATTEMPTS = 5;
    public const EXPIRY_MINUTES = 5;
    public const LOCK_MINUTES = 15;

    public function __construct(
        private readonly SmsGateway $smsGateway
    ) {}

    /**
     * Generate and send a 6-digit OTP to the given phone number.
     */
    public function sendOtp(string $phone, ?string $ipAddress = null): array
    {
        $latest = OtpVerification::where('phone', $phone)
            ->latest('id')
            ->first();

        if ($latest && $latest->locked_until && $latest->locked_until->isFuture()) {
            $minutesLeft = max(1, (int) now()->diffInMinutes($latest->locked_until, false));
            throw ValidationException::withMessages([
                'phone' => ["Too many failed OTP attempts. Please try again in {$minutesLeft} minute(s)."],
            ]);
        }

        $code = (string) random_int(100000, 999999);

        OtpVerification::create([
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::EXPIRY_MINUTES),
            'ip_address' => $ipAddress,
        ]);

        $this->smsGateway->send($phone, "Your Hunar verification code is {$code}. Valid for 5 minutes.");

        return [
            'sent' => true,
            'expires_in_seconds' => self::EXPIRY_MINUTES * 60,
            'dev_hint' => app()->environment('local') ? 'Use 123456 in local environment' : null,
        ];
    }

    /**
     * Verify a 6-digit OTP for the given phone number.
     */
    public function verifyOtp(string $phone, string $code): array
    {
        $record = OtpVerification::where('phone', $phone)
            ->latest('id')
            ->first();

        if (! $record) {
            throw ValidationException::withMessages([
                'otp_code' => ['No OTP found for this mobile number. Please request a new OTP.'],
            ]);
        }

        if ($record->locked_until && $record->locked_until->isFuture()) {
            throw ValidationException::withMessages([
                'otp_code' => ['This mobile number is temporarily locked due to too many failed attempts. Please wait 15 minutes.'],
            ]);
        }

        if ($record->expires_at->isPast()) {
            throw ValidationException::withMessages([
                'otp_code' => ['Your OTP has expired. Please request a new one.'],
            ]);
        }

        $isLocalMagicCode = app()->environment('local') && $code === '123456';

        if (! $isLocalMagicCode && ! Hash::check($code, $record->code_hash)) {
            $attempts = $record->attempts + 1;
            $updates = ['attempts' => $attempts];

            if ($attempts >= self::MAX_ATTEMPTS) {
                $updates['locked_until'] = now()->addMinutes(self::LOCK_MINUTES);
            }

            $record->update($updates);

            $message = $attempts >= self::MAX_ATTEMPTS
                ? 'Maximum OTP attempts exceeded. Locked for 15 minutes.'
                : 'Invalid OTP code. Please check and try again.';

            throw ValidationException::withMessages([
                'otp_code' => [$message],
            ]);
        }

        $record->update([
            'verified_at' => now(),
        ]);

        return [
            'verified' => true,
            'phone' => $phone,
        ];
    }

    /**
     * Check whether the phone has a recent verified OTP.
     */
    public function isPhoneVerified(string $phone): bool
    {
        return OtpVerification::where('phone', $phone)
            ->whereNotNull('verified_at')
            ->where('verified_at', '>=', now()->subHours(2))
            ->exists();
    }
}

