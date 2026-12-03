<?php

namespace App\Http\Controllers;

use App\Models\ReferralTransaction;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReferralController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        if (! $user->referral_code) {
            do {
                $code = 'HNR' . strtoupper(Str::random(6));
            } while (User::where('referral_code', $code)->exists());

            $user->update(['referral_code' => $code]);
        }

        $shareUrl = url('/register?ref=' . $user->referral_code);
        $bonusPoints = Setting::getReferralBonusPoints();
        $maxCreditPerBooking = Setting::getMaxCreditPerBooking();

        $transactions = ReferralTransaction::with(['relatedUser', 'booking'])
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(15);

        return view('referrals.index', compact(
            'user',
            'shareUrl',
            'bonusPoints',
            'maxCreditPerBooking',
            'transactions'
        ));
    }
}
