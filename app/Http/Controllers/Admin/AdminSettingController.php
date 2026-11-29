<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;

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
}

