<?php

namespace App\Services;

use App\Models\Provider;
use App\Models\ProviderAvailability;
use App\Models\ProviderBankAccount;
use App\Models\ProviderDocument;
use App\Models\ProviderService;
use App\Models\ProviderServiceArea;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ProviderRegistrationService
{
    public function register(array $data, array $files = []): Provider
    {
        return DB::transaction(function () use ($data, $files) {
            $photoPath = null;
            if (isset($files['photo']) && $files['photo'] instanceof UploadedFile) {
                $photoPath = $this->storePrivateFile($files['photo'], 'kyc/photos');
            }

            $user = User::create([
                'role' => 'provider',
                'full_name' => $data['full_name'],
                'phone' => $data['phone'],
                'phone_verified_at' => Setting::isOtpEnabled() ? now() : null,
                'email' => $data['email'] ?? null,
                'password' => Hash::make(Str::random(32)),
                'avatar_path' => $photoPath,
                'language' => 'en',
                'status' => 'active',
                'referral_code' => $this->generateUniqueReferralCode(),
            ]);

            $maxExp = collect($data['services'] ?? [])->max('experience_months') ?? 0;

            $provider = Provider::create([
                'user_id' => $user->id,
                'kind' => 'individual',
                'display_name' => $data['full_name'],
                'dob' => $data['dob'],
                'gender' => $data['gender'] ?? null,
                'experience_months' => (int) $maxExp,
                'verification' => 'pending',
                'verification_status' => 'pending',
                'is_online' => false,
                'emergency_available' => (bool) ($data['emergency_available'] ?? false),
                'travel_other_cities' => (bool) ($data['travel_other_cities'] ?? false),
            ]);

            // Services & License Documents
            foreach ($data['services'] as $idx => $svcGroup) {
                $categoryId = (int) $svcGroup['category_id'];
                $expMonths = (int) ($svcGroup['experience_months'] ?? 0);
                $pricingModel = $svcGroup['pricing_model'] ?? 'fixed';
                $licenseNumber = $svcGroup['license_number'] ?? null;

                foreach ($svcGroup['sub_services'] as $serviceId) {
                    ProviderService::create([
                        'provider_id' => $provider->user_id,
                        'service_id' => (int) $serviceId,
                        'category_id' => $categoryId,
                        'experience_months' => $expMonths,
                        'pricing_model' => $pricingModel,
                        'license_number' => $licenseNumber,
                        'is_enabled' => true,
                    ]);
                }

                $licenseFile = $files['services'][$idx]['license_file'] ?? null;
                if ($licenseFile instanceof UploadedFile || ! empty($licenseNumber)) {
                    $licensePath = $licenseFile instanceof UploadedFile
                        ? $this->storePrivateFile($licenseFile, 'kyc/licenses')
                        : null;

                    $cleanLic = preg_replace('/\s+/', '', (string) $licenseNumber);
                    ProviderDocument::create([
                        'provider_id' => $provider->user_id,
                        'doc_type' => 'professional_license',
                        'doc_number_encrypted' => $cleanLic ?: null,
                        'doc_number_last4' => $cleanLic ? substr($cleanLic, -4) : null,
                        'file_path' => $licensePath,
                        'file_url' => $licensePath ?? 'private://license',
                        'status' => 'pending',
                    ]);
                }
            }

            // Service Areas
            foreach ($data['areas'] as $area) {
                ProviderServiceArea::create([
                    'provider_id' => $provider->user_id,
                    'city_id' => (int) $area['city_id'],
                    'radius_km' => (int) $area['radius_km'],
                    'pincodes' => ! empty($area['pincodes']) ? array_values($area['pincodes']) : null,
                ]);
            }

            // Availability
            foreach ($data['availability'] as $slot) {
                ProviderAvailability::create([
                    'provider_id' => $provider->user_id,
                    'weekday' => (int) $slot['weekday'],
                    'start_time' => $slot['start_time'],
                    'end_time' => $slot['end_time'],
                ]);
            }

            // Primary Identity KYC Document
            $idFilePath = $this->storePrivateFile($files['id_file'], 'kyc/ids');
            $rawIdNumber = (string) $data['id_number'];
            $idHash = hash('sha256', $data['id_type'] . ':' . $rawIdNumber);

            ProviderDocument::create([
                'provider_id' => $provider->user_id,
                'doc_type' => $data['id_type'],
                'doc_number_encrypted' => $rawIdNumber,
                'doc_number_last4' => substr($rawIdNumber, -4),
                'doc_number_hash' => $idHash,
                'file_path' => $idFilePath,
                'file_url' => $idFilePath,
                'status' => 'pending',
            ]);

            // Bank / UPI Payout Account
            $rawAccount = ! empty($data['account_number']) ? (string) $data['account_number'] : null;
            ProviderBankAccount::create([
                'provider_id' => $provider->user_id,
                'account_holder' => $data['account_holder'] ?? $data['full_name'],
                'account_name' => $data['account_holder'] ?? $data['full_name'],
                'account_number_encrypted' => $rawAccount,
                'account_last4' => $rawAccount ? substr($rawAccount, -4) : null,
                'ifsc' => $data['ifsc'] ?? null,
                'upi_id' => $data['upi_id'] ?? null,
                'is_primary' => true,
            ]);

            return $provider;
        });
    }

    private function storePrivateFile(UploadedFile $file, string $directory): string
    {
        $ext = $file->getClientOriginalExtension() ?: 'bin';
        $filename = Str::uuid()->toString() . '.' . strtolower($ext);

        return $file->storeAs($directory, $filename, 'local');
    }

    private function generateUniqueReferralCode(): string
    {
        do {
            $code = 'HNR' . strtoupper(Str::random(6));
        } while (User::where('referral_code', $code)->exists());

        return $code;
    }
}

