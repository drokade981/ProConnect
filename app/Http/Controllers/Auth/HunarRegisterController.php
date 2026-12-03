<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\StoreCustomerRequest;
use App\Http\Requests\Auth\StoreProviderRequest;
use App\Models\Category;
use App\Models\City;
use App\Models\Setting;
use App\Services\CustomerRegistrationService;
use App\Services\OtpService;
use App\Services\ProviderRegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HunarRegisterController extends Controller
{
    public function show(Request $request): View
    {
        $cities = City::active()->orderBy('name')->get(['id', 'name', 'state']);
        $categories = Category::active()
            ->with(['services' => fn ($q) => $q->active()->orderBy('name')])
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'icon', 'icon_key', 'requires_license']);

        $otpEnabled = Setting::isOtpEnabled();
        $referralCode = strtoupper(trim((string) $request->query('ref', '')));

        return view('auth.register', compact('cities', 'categories', 'otpEnabled', 'referralCode'));
    }

    public function sendOtp(Request $request, OtpService $otpService): JsonResponse
    {
        if (! Setting::isOtpEnabled()) {
            return response()->json([
                'success' => true,
                'otp_disabled' => true,
                'message' => 'OTP verification is disabled by administrator.',
            ]);
        }
        $phone = preg_replace('/[\s\-]+/', '', (string) $request->input('phone', ''));
        $phone = preg_replace('/^\+?91/', '', $phone);
        $request->merge(['phone' => $phone]);

        $validated = $request->validate([
            'phone' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
        ], [
            'phone.regex' => 'Enter a valid 10-digit Indian mobile number starting with 6-9.',
        ]);

        $result = $otpService->sendOtp($validated['phone'], $request->ip());

        return response()->json([
            'success' => true,
            'message' => 'OTP sent to +91 ' . $validated['phone'] . '.',
            'data' => $result,
        ]);
    }

    public function verifyOtp(Request $request, OtpService $otpService): JsonResponse
    {
        if (! Setting::isOtpEnabled()) {
            return response()->json([
                'success' => true,
                'otp_disabled' => true,
                'message' => 'OTP verification is disabled by administrator.',
            ]);
        }
        $phone = preg_replace('/[\s\-]+/', '', (string) $request->input('phone', ''));
        $phone = preg_replace('/^\+?91/', '', $phone);
        $request->merge(['phone' => $phone]);

        $validated = $request->validate([
            'phone' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'otp_code' => ['required', 'digits:6'],
        ], [
            'otp_code.digits' => 'OTP must be a 6-digit code.',
        ]);

        $result = $otpService->verifyOtp($validated['phone'], $validated['otp_code']);

        return response()->json([
            'success' => true,
            'message' => 'Mobile number verified successfully.',
            'data' => $result,
        ]);
    }

    public function registerCustomer(
        StoreCustomerRequest $request,
        CustomerRegistrationService $service
    ): JsonResponse|RedirectResponse {
        $user = $service->register($request->validated());
        Auth::login($user);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Welcome to Hunar! Your customer account is ready.',
                'reference_id' => 'CUS-' . strtoupper(substr($user->id, 0, 8)),
                'redirect' => route('dashboard'),
            ], 201);
        }

        return redirect()->route('dashboard')->with('success', 'Welcome to Hunar! Your account is ready.');
    }

    public function registerProvider(
        StoreProviderRequest $request,
        ProviderRegistrationService $service
    ): JsonResponse|RedirectResponse {
        $files = [
            'photo' => $request->file('photo'),
            'id_file' => $request->file('id_file'),
            'services' => $request->file('services', []),
        ];

        $provider = $service->register($request->validated(), $files);
        $referenceId = 'PRO-' . strtoupper(substr($provider->user_id, 0, 8));

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Application submitted! Your profile is pending admin KYC review.',
                'reference_id' => $referenceId,
                'verification_status' => $provider->verification_status,
            ], 201);
        }

        return back()->with('success', "Application {$referenceId} submitted! Pending KYC review.");
    }

    public function cities(): JsonResponse
    {
        return response()->json([
            'cities' => City::active()->orderBy('name')->get(['id', 'name', 'state', 'eta_mins']),
        ]);
    }

    public function categories(): JsonResponse
    {
        $categories = Category::active()
            ->with(['services' => fn ($q) => $q->active()->orderBy('name')->select('id', 'category_id', 'name', 'pricing_model', 'duration_min', 'base_price')])
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'icon', 'icon_key', 'requires_license']);

        return response()->json([
            'categories' => $categories,
        ]);
    }
}

