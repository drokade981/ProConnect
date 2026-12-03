<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminSettingController extends Controller
{
    /**
     * Toggle OTP verification requirement for customer and provider registration.
     */
    public function toggleOtp(): RedirectResponse
    {
        $newState = ! Setting::isOtpEnabled();
        Setting::setValue('otp_verification_enabled', $newState ? '1' : '0');

        $label = $newState ? 'enabled' : 'disabled';
        return back()->with('success', "OTP verification has been {$label}.");
    }

    /**
     * Update referral bonus and maximum credit redeemable per service request.
     */
    public function updateReferralSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'max_credit_per_booking' => ['required', 'integer', 'min:0', 'max:10000'],
            'referral_bonus_points' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);

        Setting::setValue('max_credit_per_booking', (string) $validated['max_credit_per_booking']);

        if (isset($validated['referral_bonus_points'])) {
            Setting::setValue('referral_bonus_points', (string) $validated['referral_bonus_points']);
        }

        return back()->with('success', "Referral limits updated: Max {$validated['max_credit_per_booking']} credits per service request.");
    }
}

