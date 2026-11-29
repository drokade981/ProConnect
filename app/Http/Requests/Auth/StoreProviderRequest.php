<?php

namespace App\Http\Requests\Auth;

use App\Models\Category;
use App\Models\ProviderDocument;
use App\Models\Service;
use App\Models\Setting;
use App\Rules\NotDisposableEmail;
use App\Rules\ValidAadhaarVerhoeff;
use App\Services\OtpService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProviderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $phone = preg_replace('/[\s\-]+/', '', (string) $this->input('phone', ''));
        $phone = preg_replace('/^\+?91/', '', $phone);

        $idType = (string) $this->input('id_type', '');
        $idNumber = preg_replace('/\s+/', '', (string) $this->input('id_number', ''));
        if ($idType !== 'aadhaar') {
            $idNumber = strtoupper($idNumber);
        }

        $areas = $this->input('areas', []);
        if (is_array($areas)) {
            foreach ($areas as $idx => $area) {
                if (isset($area['pincodes']) && is_string($area['pincodes'])) {
                    $pins = array_values(array_filter(array_map('trim', explode(',', $area['pincodes']))));
                    $areas[$idx]['pincodes'] = $pins;
                }
            }
        }

        $this->merge([
            'full_name' => trim((string) $this->input('full_name', '')),
            'phone' => $phone,
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
            'id_number' => $idNumber,
            'ifsc' => $this->filled('ifsc') ? strtoupper(trim((string) $this->input('ifsc'))) : null,
            'upi_id' => $this->filled('upi_id') ? trim((string) $this->input('upi_id')) : null,
            'account_holder' => $this->filled('account_holder') ? trim((string) $this->input('account_holder')) : null,
            'areas' => $areas,
        ]);
    }

    public function rules(): array
    {
        $emailRule = app()->runningUnitTests() ? 'email:rfc' : 'email:rfc,dns';
        $minDob = now()->subYears(18)->format('Y-m-d');
        $licensedCategoryIds = Category::where('requires_license', true)->pluck('id')->all();

        $idType = (string) $this->input('id_type', '');
        $idNumberRules = ['required', 'string'];
        if ($idType === 'aadhaar') {
            $idNumberRules[] = 'digits:12';
            $idNumberRules[] = new ValidAadhaarVerhoeff();
        } elseif ($idType === 'pan') {
            $idNumberRules[] = 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/';
        } elseif ($idType === 'driving_licence') {
            $idNumberRules[] = 'regex:/^[A-Z]{2}[0-9]{2}[A-Z0-9]{11,13}$/';
        } elseif ($idType === 'voter_id') {
            $idNumberRules[] = 'regex:/^[A-Z]{3}[0-9]{7}$/';
        }

        $idNumberRules[] = function (string $attribute, mixed $value, \Closure $fail) use ($idType) {
            if (! $idType || empty($value)) {
                return;
            }
            $hash = hash('sha256', $idType . ':' . $value);
            if (ProviderDocument::where('doc_number_hash', $hash)->exists()) {
                $fail('This ID document number is already registered with another Hunar partner.');
            }
        };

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
            'dob' => ['required', 'date', "before_or_equal:{$minDob}"],
            'gender' => ['nullable', 'in:male,female,other'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048', 'dimensions:min_width=200,min_height=200'],

            // Step 2: Services
            'services' => ['required', 'array', 'min:1'],
            'services.*.category_id' => ['required', 'exists:categories,id', 'distinct'],
            'services.*.sub_services' => ['required', 'array', 'min:1'],
            'services.*.sub_services.*' => [
                'required',
                'exists:services,id',
                function (string $attribute, mixed $value, \Closure $fail) {
                    preg_match('/^services\.(\d+)\.sub_services/', $attribute, $m);
                    $idx = $m[1] ?? null;
                    $categoryId = $idx !== null ? $this->input("services.{$idx}.category_id") : null;
                    if ($categoryId && ! Service::where('id', $value)->where('category_id', $categoryId)->exists()) {
                        $fail('Selected sub-service does not belong to the chosen category.');
                    }
                },
            ],
            'services.*.experience_months' => ['required', 'integer', 'min:0', 'max:600'],
            'services.*.pricing_model' => ['required', 'in:fixed,hourly,quote'],
            'services.*.license_number' => ['nullable', 'string', 'max:100'],
            'services.*.license_file' => ['nullable', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],

            // Step 3: Areas
            'areas' => ['required', 'array', 'min:1'],
            'areas.*.city_id' => ['required', 'exists:cities,id', 'distinct'],
            'areas.*.radius_km' => ['required', 'integer', 'between:1,50'],
            'areas.*.pincodes' => ['nullable', 'array'],
            'areas.*.pincodes.*' => ['digits:6'],

            // Step 4: Availability
            'availability' => ['required', 'array', 'min:1'],
            'availability.*.weekday' => ['required', 'integer', 'between:0,6', 'distinct'],
            'availability.*.start_time' => ['required', 'date_format:H:i'],
            'availability.*.end_time' => ['required', 'date_format:H:i', 'after:availability.*.start_time'],
            'emergency_available' => ['nullable', 'boolean'],
            'travel_other_cities' => ['nullable', 'boolean'],

            // Step 5: KYC & Payout
            'id_type' => ['required', 'in:aadhaar,pan,driving_licence,voter_id'],
            'id_number' => $idNumberRules,
            'id_file' => ['required', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],

            'account_holder' => ['required_with:account_number', 'nullable', 'string', 'max:100'],
            'account_number' => ['required_without:upi_id', 'nullable', 'digits_between:9,18', 'confirmed'],
            'ifsc' => ['required_with:account_number', 'nullable', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'],
            'upi_id' => ['required_without:account_number', 'nullable', 'regex:/^[a-zA-Z0-9.\-_]{2,256}@[a-zA-Z]{2,64}$/'],

            'consent_background_check' => ['accepted'],
            'terms' => ['accepted'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $licensedIds = Category::where('requires_license', true)->pluck('id')->all();
            foreach ($this->input('services', []) as $idx => $svc) {
                $catId = (int) ($svc['category_id'] ?? 0);
                if (in_array($catId, $licensedIds, true)) {
                    if (empty(trim((string) ($svc['license_number'] ?? '')))) {
                        $validator->errors()->add("services.{$idx}.license_number", 'A valid licence or registration number is required for this category.');
                    }
                    if (! $this->hasFile("services.{$idx}.license_file")) {
                        $validator->errors()->add("services.{$idx}.license_file", 'A licence certificate upload is required for this category.');
                    }
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'website.max' => 'Invalid submission detected.',
            'phone.regex' => 'Enter a valid 10-digit Indian mobile number starting with 6-9.',
            'phone.unique' => 'This mobile number is already registered with Hunar.',
            'dob.before_or_equal' => 'You must be at least 18 years old to register as a Hunar professional.',
            'photo.dimensions' => 'Profile photo must be at least 200x200 pixels.',
            'services.min' => 'Please select at least one service category.',
            'areas.min' => 'Please select at least one service city.',
            'availability.min' => 'Please configure availability for at least one day.',
            'availability.*.end_time.after' => 'End time must be after start time.',
            'id_number.regex' => 'The ID number format is invalid for the selected ID type.',
            'ifsc.regex' => 'Enter a valid 11-character IFSC code (e.g. HDFC0001234).',
            'upi_id.regex' => 'Enter a valid UPI ID (e.g. name@okaxis).',
            'consent_background_check.accepted' => 'Background verification consent is required.',
            'terms.accepted' => 'You must accept the Hunar Partner Terms of Service.',
        ];
    }

    public function attributes(): array
    {
        return [
            'full_name' => 'full name',
            'phone' => 'mobile number',
            'dob' => 'date of birth',
            'id_type' => 'ID document type',
            'id_number' => 'ID document number',
            'id_file' => 'ID document upload',
            'account_holder' => 'account holder name',
            'account_number' => 'bank account number',
            'ifsc' => 'IFSC code',
            'upi_id' => 'UPI ID',
        ];
    }
}

