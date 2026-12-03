<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Notification;
use App\Models\ReferralTransaction;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CustomerRegistrationService
{
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $referrer = null;
            if (! empty($data['referral_code'])) {
                $referrer = User::where('referral_code', $data['referral_code'])->lockForUpdate()->first();
            }

            $user = User::create([
                'role' => 'customer',
                'full_name' => $data['full_name'],
                'phone' => $data['phone'],
                'phone_verified_at' => Setting::isOtpEnabled() ? now() : null,
                'email' => $data['email'] ?? null,
                'password' => Hash::make(Str::random(32)),
                'language' => $data['language'] ?? 'en',
                'status' => 'active',
                'referral_code' => $this->generateUniqueReferralCode(),
                'referred_by' => $referrer?->id,
            ]);

            if ($referrer) {
                $bonus = Setting::getReferralBonusPoints();
                if ($bonus > 0) {
                    $referrer->increment('credit_balance', $bonus);

                    ReferralTransaction::create([
                        'user_id' => $referrer->id,
                        'related_user_id' => $user->id,
                        'type' => 'earned',
                        'points' => $bonus,
                        'description' => "Referral bonus for {$user->full_name} registering on Hunar",
                    ]);

                    Notification::create([
                        'user_id' => $referrer->id,
                        'channel' => 'push',
                        'title' => "You earned {$bonus} Referral Credits!",
                        'body' => "{$user->full_name} joined Hunar using your referral link. {$bonus} credits added to your wallet.",
                        'data' => ['type' => 'referral_bonus'],
                        'sent_at' => now(),
                    ]);
                }
            }

            $lat = isset($data['latitude']) && $data['latitude'] !== '' ? (float) $data['latitude'] : 19.0760;
            $lng = isset($data['longitude']) && $data['longitude'] !== '' ? (float) $data['longitude'] : 72.8777;

            Address::create([
                'user_id' => $user->id,
                'label' => 'Home',
                'line1' => $data['address_line1'],
                'line2' => $data['address_line2'] ?? null,
                'landmark' => $data['landmark'] ?? null,
                'city_id' => $data['city_id'],
                'pincode' => $data['pincode'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'location' => DB::raw("ST_SRID(Point({$lng}, {$lat}), 4326)"),
                'is_default' => true,
            ]);

            return $user;
        });
    }

    private function generateUniqueReferralCode(): string
    {
        do {
            $code = 'HNR' . strtoupper(Str::random(6));
        } while (User::where('referral_code', $code)->exists());

        return $code;
    }
}

