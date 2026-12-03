<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\City;
use App\Models\Notification;
use App\Models\Provider;
use App\Models\ProviderService;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use DatabaseTransactions;

    private function createApprovedProvider(Service $service, string $phone, string $email, string $name): Provider
    {
        $user = User::create([
            'role' => 'provider',
            'full_name' => $name,
            'phone' => $phone,
            'email' => $email,
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $provider = Provider::create([
            'user_id' => $user->id,
            'kind' => 'individual',
            'display_name' => $name,
            'experience_months' => 36,
            'verification' => 'approved',
            'verification_status' => 'approved',
            'is_online' => true,
        ]);

        ProviderService::create([
            'provider_id' => $provider->user_id,
            'service_id' => $service->id,
            'category_id' => $service->category_id,
            'experience_months' => 36,
            'pricing_model' => 'fixed',
            'is_enabled' => true,
        ]);

        return $provider;
    }

    public function test_customer_can_search_service_see_charges_book_online_and_first_provider_accepts_cancelling_others(): void
    {
        $customer = User::where('role', 'customer')->first();
        $city = City::first();
        $service = Service::active()->first();

        $pro1 = $this->createApprovedProvider($service, '9877700011', 'pro1.flow@example.com', 'Pro One');
        $pro2 = $this->createApprovedProvider($service, '9877700022', 'pro2.flow@example.com', 'Pro Two');

        // 1. Customer searches & views transparent charges before booking
        $this->actingAs($customer)->get('/book?q=' . urlencode($service->name))
            ->assertStatus(200)
            ->assertSee($service->name)
            ->assertSee('Booking Summary &amp; Charges', false);

        $quoteRes = $this->actingAs($customer)->getJson('/api/bookings/quote?service_id=' . $service->id . '&quantity=2&city_id=' . $city->id);
        $quoteRes->assertStatus(200)->assertJson(['success' => true]);
        $quote = $quoteRes->json('quote');
        $this->assertEquals(round($quote['subtotal'] * 0.18, 2), $quote['tax']);
        $this->assertEquals(round($quote['subtotal'] + $quote['tax'], 2), $quote['total']);

        // 2. Customer books with Online payment BEFORE any provider accepts
        $bookRes = $this->actingAs($customer)->postJson('/book', [
            'service_id' => $service->id,
            'quantity' => 2,
            'scheduled_start' => now()->addHours(3)->format('Y-m-d H:i:s'),
            'payment_method' => 'upi',
            'city_id' => $city->id,
            'pincode' => '560038',
            'address_line1' => 'Flat 101, HSR Layout',
        ]);

        $bookRes->assertStatus(201)->assertJson(['success' => true]);
        $bookingId = $bookRes->json('booking_id');
        $booking = Booking::with(['payment', 'assignments'])->findOrFail($bookingId);

        // Online payment is captured immediately before provider accepts
        $this->assertEquals('searching', $booking->status);
        $this->assertEquals('upi', $booking->payment->method);
        $this->assertEquals('captured', $booking->payment->status);

        // Both providers received offered assignments & notifications
        $assign1 = BookingAssignment::where('booking_id', $bookingId)->where('provider_id', $pro1->user_id)->first();
        $assign2 = BookingAssignment::where('booking_id', $bookingId)->where('provider_id', $pro2->user_id)->first();
        $this->assertNotNull($assign1);
        $this->assertNotNull($assign2);
        $this->assertEquals('offered', $assign1->status);
        $this->assertEquals('offered', $assign2->status);

        $this->assertTrue(Notification::where('user_id', $pro1->user_id)->exists());
        $this->assertTrue(Notification::where('user_id', $pro2->user_id)->exists());

        // 3. Provider 1 accepts -> Provider 2's offer is cancelled automatically
        $this->actingAs($pro1->user)->post("/provider/requests/{$assign1->id}/accept")
            ->assertRedirect();

        $booking->refresh();
        $assign1->refresh();
        $assign2->refresh();

        $this->assertEquals('accepted', $booking->status);
        $this->assertEquals($pro1->user_id, $booking->provider_id);
        $this->assertEquals('accepted', $assign1->status);
        $this->assertEquals('cancelled', $assign2->status);

        // Provider 2 received auto-cancel notification & Customer received acceptance notification
        $this->assertTrue(
            Notification::where('user_id', $pro2->user_id)
                ->where('title', 'like', '%Closed%')
                ->exists()
        );
        $this->assertTrue(
            Notification::where('user_id', $customer->id)
                ->where('title', 'like', '%Accepted%')
                ->exists()
        );

        // 4. Provider 2 cannot accept an already-cancelled offer
        $this->actingAs($pro2->user)
            ->post("/provider/requests/{$assign2->id}/accept")
            ->assertSessionHasErrors('assignment');
    }

    public function test_cod_booking_is_pending_until_service_completed_by_provider(): void
    {
        $customer = User::where('role', 'customer')->first();
        $city = City::first();
        $service = Service::active()->first();

        $pro = $this->createApprovedProvider($service, '9877700033', 'pro3.cod@example.com', 'COD Pro');

        // 1. Customer books with COD ('cash')
        $bookRes = $this->actingAs($customer)->postJson('/book', [
            'service_id' => $service->id,
            'quantity' => 1,
            'scheduled_start' => now()->addHours(2)->format('Y-m-d H:i:s'),
            'payment_method' => 'cash',
            'city_id' => $city->id,
            'pincode' => '560038',
            'address_line1' => 'Flat 202, Koramangala',
        ]);

        $bookRes->assertStatus(201);
        $booking = Booking::with('payment')->findOrFail($bookRes->json('booking_id'));

        $this->assertEquals('cash', $booking->payment->method);
        $this->assertEquals('pending', $booking->payment->status);

        // 2. Provider accepts and starts service
        $assign = BookingAssignment::where('booking_id', $booking->id)
            ->where('provider_id', $pro->user_id)
            ->firstOrFail();

        $this->actingAs($pro->user)->post("/provider/requests/{$assign->id}/accept")->assertRedirect();
        $this->actingAs($pro->user)->post("/provider/bookings/{$booking->id}/start")->assertRedirect();

        $booking->refresh();
        $this->assertEquals('in_progress', $booking->status);
        $this->assertEquals('pending', $booking->payment->status);

        // 3. Provider completes service with OTP + COD collected
        $this->actingAs($pro->user)->post("/provider/bookings/{$booking->id}/complete", [
            'completion_otp' => $booking->completion_otp,
            'cod_collected' => '1',
        ])->assertRedirect();

        $booking->refresh();
        $this->assertEquals('completed', $booking->status);
        $this->assertEquals('captured', $booking->payment->status);
    }
}
