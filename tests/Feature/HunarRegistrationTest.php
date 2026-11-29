<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\City;
use App\Models\OtpVerification;
use App\Models\ProviderBankAccount;
use App\Models\ProviderDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HunarRegistrationTest extends TestCase
{
    use DatabaseTransactions;

    private function createVerifiedOtp(string $phone): void
    {
        OtpVerification::create([
            'phone' => $phone,
            'code_hash' => Hash::make('654321'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(5),
            'verified_at' => now(),
            'ip_address' => '127.0.0.1',
        ]);
    }

    public function test_registration_page_and_catalog_apis_load(): void
    {
        $this->get('/register')->assertStatus(200)->assertSee('Skilled hands, at your door.');
        $this->get('/api/cities')->assertStatus(200)->assertJsonStructure(['cities']);
        $this->get('/api/categories')->assertStatus(200)->assertJsonStructure(['categories']);
    }

    public function test_customer_can_register_successfully_after_otp_verification(): void
    {
        $city = City::first();
        $phone = '9811122233';
        $this->createVerifiedOtp($phone);

        $response = $this->postJson('/register/customer', [
            'full_name' => 'Aarav Mehta',
            'phone' => '+91 98111-22233',
            'email' => 'aarav.mehta@example.com',
            'city_id' => $city->id,
            'pincode' => '560038',
            'address_line1' => 'Flat 12, Indiranagar',
            'language' => 'en',
            'terms' => '1',
        ]);

        $response->assertStatus(201)->assertJson(['success' => true]);
        $this->assertDatabaseHas('users', [
            'phone' => $phone,
            'role' => 'customer',
        ]);
    }

    public function test_provider_can_register_and_sensitive_data_is_encrypted(): void
    {
        Storage::fake('local');

        $city = City::first();
        $doctorCat = Category::where('slug', 'medical-consult')->first();
        $doctorService = $doctorCat->services()->first();
        $phone = '9822233344';
        $this->createVerifiedOtp($phone);

        $rawPan = 'ABCDE1234F';
        $rawAccount = '123456789012';

        $response = $this->postJson('/register/provider', [
            'full_name' => 'Dr. Meera Iyer',
            'phone' => $phone,
            'email' => 'dr.meera@example.com',
            'dob' => now()->subYears(30)->format('Y-m-d'),
            'gender' => 'female',
            'photo' => UploadedFile::fake()->image('avatar.png', 300, 300),
            'services' => [
                [
                    'category_id' => $doctorCat->id,
                    'sub_services' => [$doctorService->id],
                    'experience_months' => 48,
                    'pricing_model' => 'fixed',
                    'license_number' => 'MCI-2020-9911',
                    'license_file' => UploadedFile::fake()->create('license.pdf', 100, 'application/pdf'),
                ],
            ],
            'areas' => [
                [
                    'city_id' => $city->id,
                    'radius_km' => 15,
                    'pincodes' => ['560038', '560001'],
                ],
            ],
            'availability' => [
                [
                    'weekday' => 1,
                    'start_time' => '09:00',
                    'end_time' => '18:00',
                ],
            ],
            'id_type' => 'pan',
            'id_number' => $rawPan,
            'id_file' => UploadedFile::fake()->create('pan.pdf', 100, 'application/pdf'),
            'account_holder' => 'Meera Iyer',
            'account_number' => $rawAccount,
            'account_number_confirmation' => $rawAccount,
            'ifsc' => 'HDFC0001234',
            'consent_background_check' => '1',
            'terms' => '1',
        ]);

        $response->assertStatus(201)->assertJson([
            'success' => true,
            'verification_status' => 'pending',
        ]);

        $user = User::where('phone', $phone)->firstOrFail();

        // Raw database columns must NOT contain plaintext PAN or bank account number
        $rawDoc = DB::table('provider_documents')
            ->where('provider_id', $user->id)
            ->where('doc_type', 'pan')
            ->first();
        $this->assertNotNull($rawDoc);
        $this->assertNotEquals($rawPan, $rawDoc->doc_number_encrypted);
        $this->assertEquals('234F', $rawDoc->doc_number_last4);

        $rawBank = DB::table('provider_bank_accounts')
            ->where('provider_id', $user->id)
            ->first();
        $this->assertNotNull($rawBank);
        $this->assertNotEquals($rawAccount, $rawBank->account_number_encrypted);
        $this->assertEquals('9012', $rawBank->account_last4);

        // Eloquent model decrypts transparently and masks correctly
        $bankModel = ProviderBankAccount::where('provider_id', $user->id)->first();
        $this->assertEquals('XXXXXX9012', $bankModel->masked_account);
    }

    public function test_duplicate_phone_and_email_are_rejected(): void
    {
        $existing = User::first();
        $city = City::first();
        $this->createVerifiedOtp($existing->phone);

        $res = $this->postJson('/register/customer', [
            'full_name' => 'Test User',
            'phone' => $existing->phone,
            'email' => $existing->email,
            'city_id' => $city->id,
            'pincode' => '560038',
            'address_line1' => 'Street 1',
            'language' => 'en',
            'terms' => '1',
        ]);

        $res->assertStatus(422)->assertJsonValidationErrors(['phone', 'email']);
    }

    public function test_under_18_provider_and_invalid_pan_ifsc_pincode_and_missing_doctor_license_are_rejected(): void
    {
        $city = City::first();
        $doctorCat = Category::where('slug', 'medical-consult')->first();
        $doctorService = $doctorCat->services()->first();
        $phone = '9833344455';
        $this->createVerifiedOtp($phone);

        // Invalid pincode on customer
        $this->postJson('/register/customer', [
            'full_name' => 'Bad Pincode',
            'phone' => $phone,
            'city_id' => $city->id,
            'pincode' => '123',
            'address_line1' => 'Street 1',
            'language' => 'en',
            'terms' => '1',
        ])->assertStatus(422)->assertJsonValidationErrors(['pincode']);

        // Under 18 + invalid PAN + invalid IFSC + missing doctor license
        $res = $this->postJson('/register/provider', [
            'full_name' => 'Young Doctor',
            'phone' => $phone,
            'dob' => now()->subYears(16)->format('Y-m-d'),
            'photo' => UploadedFile::fake()->image('avatar.png', 250, 250),
            'services' => [
                [
                    'category_id' => $doctorCat->id,
                    'sub_services' => [$doctorService->id],
                    'experience_months' => 12,
                    'pricing_model' => 'fixed',
                ],
            ],
            'areas' => [['city_id' => $city->id, 'radius_km' => 10]],
            'availability' => [['weekday' => 1, 'start_time' => '09:00', 'end_time' => '17:00']],
            'id_type' => 'pan',
            'id_number' => 'INVALIDPAN',
            'id_file' => UploadedFile::fake()->create('pan.pdf', 50, 'application/pdf'),
            'account_holder' => 'Young Doctor',
            'account_number' => '1234567890',
            'account_number_confirmation' => '1234567890',
            'ifsc' => 'BADIFSC',
            'consent_background_check' => '1',
            'terms' => '1',
        ]);

        $res->assertStatus(422)->assertJsonValidationErrors([
            'dob',
            'id_number',
            'ifsc',
            'services.0.license_number',
            'services.0.license_file',
        ]);
    }

    public function test_otp_expiry_and_attempt_limit_lockout(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        $phone = '9844455566';

        // 1. Expired OTP rejected
        OtpVerification::create([
            'phone' => $phone,
            'code_hash' => Hash::make('654321'),
            'attempts' => 0,
            'expires_at' => now()->subMinute(),
            'ip_address' => '127.0.0.1',
        ]);

        $this->postJson('/otp/verify', ['phone' => $phone, 'otp_code' => '654321'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['otp_code']);

        // 2. 5 wrong attempts lock for 15 minutes (use distinct IP to avoid 1-min route throttle)
        $lockPhone = '9855566677';
        OtpVerification::create([
            'phone' => $lockPhone,
            'code_hash' => Hash::make('654321'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(5),
            'ip_address' => '10.0.0.99',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
                ->postJson('/otp/verify', ['phone' => $lockPhone, 'otp_code' => '000000'])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['otp_code']);
        }

        // Subsequent sendOtp should be locked
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
            ->postJson('/otp/send', ['phone' => $lockPhone])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);
    }

    public function test_admin_can_disable_otp_and_register_without_otp(): void
    {
        $admin = User::where('role', 'admin')->first();
        $city = City::first();

        // Admin disables OTP
        $this->actingAs($admin)->post('/admin/settings/otp/toggle')->assertRedirect();
        $this->assertFalse(\App\Models\Setting::isOtpEnabled());

        // Registration page should not show Send OTP button
        auth()->logout();
        $this->get('/register')
            ->assertStatus(200)
            ->assertDontSee('Send OTP');

        // Customer registers without any OTP record
        $phone = '9866677788';
        $this->postJson('/register/customer', [
            'full_name' => 'No Otp Customer',
            'phone' => $phone,
            'city_id' => $city->id,
            'pincode' => '560038',
            'address_line1' => 'Street 9',
            'language' => 'en',
            'terms' => '1',
        ])->assertStatus(201)->assertJson(['success' => true]);

        $user = User::where('phone', $phone)->firstOrFail();
        $this->assertNull($user->phone_verified_at);
    }
}

