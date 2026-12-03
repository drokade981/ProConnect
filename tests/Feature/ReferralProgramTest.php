<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\City;
use App\Models\Notification;
use App\Models\OtpVerification;
use App\Models\ReferralTransaction;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReferralProgramTest extends TestCase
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

    public function test_referral_link_prefills_code_and_awards_50_credits_on_registration(): void
    {
        $referrer = User::create([
            'role' => 'customer',
            'full_name' => 'Referrer User',
            'phone' => '9899900001',
            'email' => 'referrer.user@example.com',
            'password' => Hash::make('password'),
            'status' => 'active',
            'referral_code' => 'HUNARREF50',
            'credit_balance' => 0,
        ]);

        // 1. Visiting registration page with ?ref= pre-fills referral code
        $this->get('/register?ref=hunarref50')
            ->assertStatus(200)
            ->assertSee('HUNARREF50');

        // 2. Referred user registers using the referral code
        $city = City::first();
        $phone = '9833344455';
        $this->createVerifiedOtp($phone);

        $response = $this->postJson('/register/customer', [
            'full_name' => 'Referred Friend',
            'phone' => $phone,
            'email' => 'referred.friend@example.com',
            'city_id' => $city->id,
            'pincode' => '560038',
            'address_line1' => '12 MG Road',
            'referral_code' => 'HUNARREF50',
            'language' => 'en',
            'terms' => '1',
        ]);

        $response->assertStatus(201)->assertJson(['success' => true]);

        $referrer->refresh();
        $this->assertEquals(50, $referrer->credit_balance);

        $this->assertDatabaseHas('referral_transactions', [
            'user_id' => $referrer->id,
            'type' => 'earned',
            'points' => 50,
        ]);

        $this->assertTrue(
            Notification::where('user_id', $referrer->id)
                ->where('title', 'You earned 50 Referral Credits!')
                ->exists()
        );
    }

    public function test_referrer_can_redeem_credits_capped_at_default_10_and_admin_can_adjust_max_limit(): void
    {
        $referrer = User::create([
            'role' => 'customer',
            'full_name' => 'Credit Spender',
            'phone' => '9899900002',
            'email' => 'credit.spender@example.com',
            'password' => Hash::make('password'),
            'status' => 'active',
            'referral_code' => 'SPENDREF',
            'credit_balance' => 50,
        ]);

        $city = City::first();
        $service = Service::active()->first();

        // 1. Refer & Earn dashboard loads and displays balance + referral link
        $this->actingAs($referrer)
            ->get('/referrals')
            ->assertStatus(200)
            ->assertSee('SPENDREF')
            ->assertSee('50');

        // 2. Quote with use_credits=1 caps discount at default 10 credits
        $quoteRes = $this->actingAs($referrer)->getJson(
            '/api/bookings/quote?service_id=' . $service->id . '&quantity=1&city_id=' . $city->id . '&use_credits=1'
        );
        $quoteRes->assertStatus(200)->assertJson(['success' => true]);
        $quote = $quoteRes->json('quote');
        $this->assertEquals(10, $quote['credits_applied']);
        $this->assertEquals(10.0, $quote['discount']);
        $this->assertEquals(10, $quote['max_credit_per_booking']);

        // 3. Booking with use_credits=true deducts 10 credits from balance
        $bookRes1 = $this->actingAs($referrer)->postJson('/book', [
            'service_id' => $service->id,
            'quantity' => 1,
            'scheduled_start' => now()->addHours(4)->format('Y-m-d H:i:s'),
            'payment_method' => 'upi',
            'city_id' => $city->id,
            'pincode' => '560038',
            'address_line1' => 'Flat 101, HSR Layout',
            'use_credits' => true,
        ]);
        $bookRes1->assertStatus(201)->assertJson(['success' => true]);
        $booking1 = Booking::findOrFail($bookRes1->json('booking_id'));
        $this->assertEquals(10.0, (float) $booking1->discount);

        $referrer->refresh();
        $this->assertEquals(40, $referrer->credit_balance);

        $this->assertDatabaseHas('referral_transactions', [
            'user_id' => $referrer->id,
            'booking_id' => $booking1->id,
            'type' => 'redeemed',
            'points' => -10,
        ]);

        // 4. Non-admin cannot change referral credit settings
        $this->actingAs($referrer)->post('/admin/settings/referral', [
            'max_credit_per_booking' => 25,
            'referral_bonus_points' => 60,
        ])->assertStatus(403);

        // 5. Admin increases max_credit_per_booking to 25
        $admin = User::where('role', 'admin')->first() ?? User::create([
            'role' => 'admin',
            'full_name' => 'Test Admin',
            'phone' => '9899900099',
            'email' => 'test.admin.ref@example.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->actingAs($admin)->post('/admin/settings/referral', [
            'max_credit_per_booking' => 25,
            'referral_bonus_points' => 60,
        ])->assertRedirect();

        $this->assertEquals(25, Setting::getMaxCreditPerBooking());
        $this->assertEquals(60, Setting::getReferralBonusPoints());

        // 6. Next booking by referrer applies up to 25 credits (balance 40 -> 15)
        $bookRes2 = $this->actingAs($referrer)->postJson('/book', [
            'service_id' => $service->id,
            'quantity' => 1,
            'scheduled_start' => now()->addHours(5)->format('Y-m-d H:i:s'),
            'payment_method' => 'upi',
            'city_id' => $city->id,
            'pincode' => '560038',
            'address_line1' => 'Flat 101, HSR Layout',
            'use_credits' => true,
        ]);
        $bookRes2->assertStatus(201)->assertJson(['success' => true]);
        $booking2 = Booking::findOrFail($bookRes2->json('booking_id'));
        $this->assertEquals(25.0, (float) $booking2->discount);

        $referrer->refresh();
        $this->assertEquals(15, $referrer->credit_balance);
    }
}
