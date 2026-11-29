<?php

namespace App\Http\Requests\Auth;

use App\Models\Setting;
use App\Rules\NotDisposableEmail;
use App\Services\OtpService;
use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $phone = preg_replace('/[\s\-]+/', '', (string) $this->input('phone', ''));
        $phone = preg_replace('/^\+?91/', '', $phone);

        $referral = $this->filled('referral_code')
            ? strtoupper(trim((string) $this->input('referral_code')))
            : null;

        $this->merge([
            'full_name' => trim((string) $this->input('full_name', '')),
            'phone' => $phone,
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
            'pincode' => preg_replace('/\s+/', '', (string) $this->input('pincode', '')),
            'address_line1' => trim((string) $this->input('address_line1', '')),
            'address_line2' => $this->filled('address_line2') ? trim((string) $this->input('address_line2')) : null,
            'landmark' => $this->filled('landmark') ? trim((string) $this->input('landmark')) : null,
            'referral_code' => $referral,
        ]);
    }

    public function rules(): array
    {
        $emailRule = app()->runningUnitTests() ? 'email:rfc' : 'email:rfc,dns';

        return [
            'website' => ['nullable', 'max:0'], // Honeypot
            'full_name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\pL\s\.\'-]+$/u'],
            'phone' => [
                'required',
                'regex:/^[6-9][0-9]{9}$/',
                'unique:users,phone',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (Setting::isOtpEnabled() && ! app(OtpService::class)->isPhoneVerified((string) $value)) {
                        $fail('Please verify your mobile number with OTP before registering.');
                    }
                },
            ],
            'email' => ['nullable', $emailRule, 'max:150', 'unique:users,email', new NotDisposableEmail()],
            'city_id' => ['required', 'exists:cities,id'],
            'pincode' => ['required', 'digits:6'],
            'address_line1' => ['required', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'language' => ['required', 'in:en,hi,mr,gu,ta,te,bn'],
            'referral_code' => ['nullable', 'alpha_num', 'exists:users,referral_code'],
            'terms' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'website.max' => 'Invalid submission detected.',
            'full_name.regex' => 'Full name may only contain letters, spaces, dots, hyphens, and apostrophes.',
            'phone.regex' => 'Enter a valid 10-digit Indian mobile number starting with 6-9.',
            'phone.unique' => 'This mobile number is already registered with Hunar.',
            'pincode.digits' => 'Pincode must be exactly 6 digits.',
            'referral_code.exists' => 'The referral code entered is invalid.',
            'terms.accepted' => 'You must accept the Hunar Terms of Service and Privacy Policy.',
        ];
    }

    public function attributes(): array
    {
        return [
            'full_name' => 'full name',
            'phone' => 'mobile number',
            'city_id' => 'city',
            'address_line1' => 'address line 1',
            'referral_code' => 'referral code',
        ];
    }
}

