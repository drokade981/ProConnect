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

    public function test_both_customer_and_provider_receive_lifecycle_notifications_and_redirect_to_booking_detail(): void
    {
        $customer = User::where('role', 'customer')->first();
        $otherCustomer = User::where('role', 'customer')->where('id', '!=', $customer->id)->first();
        $city = City::first();
        $service = Service::active()->first();

        $pro = $this->createApprovedProvider($service, '9877700044', 'pro4.notif@example.com', 'Notif Pro');

        // 1. Booked
        $bookRes = $this->actingAs($customer)->postJson('/book', [
            'service_id' => $service->id,
            'quantity' => 1,
            'scheduled_start' => now()->addHours(2)->format('Y-m-d H:i:s'),
            'payment_method' => 'upi',
            'city_id' => $city->id,
            'pincode' => '560038',
            'address_line1' => 'Flat 303, Indiranagar',
        ])->assertStatus(201);

        $booking = Booking::findOrFail($bookRes->json('booking_id'));
        $assign = BookingAssignment::where('booking_id', $booking->id)
            ->where('provider_id', $pro->user_id)
            ->firstOrFail();

        // 2. Accepted, 3. Started, 4. Completed
        $this->actingAs($pro->user)->post("/provider/requests/{$assign->id}/accept")->assertRedirect();
        $this->actingAs($pro->user)->post("/provider/bookings/{$booking->id}/start")->assertRedirect();
        $this->actingAs($pro->user)->post("/provider/bookings/{$booking->id}/complete", [
            'completion_otp' => $booking->completion_otp,
        ])->assertRedirect();

        // Verify all 4 lifecycle notifications exist for Customer
        foreach (['booking_created', 'booking_accepted', 'booking_started', 'booking_completed'] as $type) {
            $this->assertTrue(
                Notification::where('user_id', $customer->id)
                    ->where('data->booking_id', $booking->id)
                    ->where('data->type', $type)
                    ->exists(),
                "Customer missing notification type: {$type}"
            );
        }

        // Verify all 4 lifecycle notifications exist for Provider
        foreach (['booking_offer', 'booking_accepted', 'booking_started', 'booking_completed'] as $type) {
            $this->assertTrue(
                Notification::where('user_id', $pro->user_id)
                    ->where('data->booking_id', $booking->id)
                    ->where('data->type', $type)
                    ->exists(),
                "Provider missing notification type: {$type}"
            );
        }

        // Clicking customer notification marks read_at and redirects to /bookings/{id}
        $custNote = Notification::where('user_id', $customer->id)
            ->where('data->booking_id', $booking->id)
            ->firstOrFail();
        $this->actingAs($customer)->get("/notifications/{$custNote->id}/open")
            ->assertRedirect(route('bookings.show', $booking->id));
        $this->assertNotNull($custNote->fresh()->read_at);

        // Clicking provider notification marks read_at and redirects to /bookings/{id}
        $proNote = Notification::where('user_id', $pro->user_id)
            ->where('data->booking_id', $booking->id)
            ->firstOrFail();
        $this->actingAs($pro->user)->get("/notifications/{$proNote->id}/open")
            ->assertRedirect(route('bookings.show', $booking->id));
        $this->assertNotNull($proNote->fresh()->read_at);

        // Booking detail page loads for customer and provider, forbidden for unrelated customer
        $this->actingAs($customer)->get("/bookings/{$booking->id}")->assertStatus(200);
        $this->actingAs($pro->user)->get("/bookings/{$booking->id}")->assertStatus(200);
        if ($otherCustomer) {
            $this->actingAs($otherCustomer)->get("/bookings/{$booking->id}")->assertStatus(403);
        }

        // Dedicated notifications page loads separately for both customer and provider
        $this->actingAs($customer)->get('/notifications')->assertStatus(200)->assertSee('Notifications');
        $this->actingAs($pro->user)->get('/notifications')->assertStatus(200)->assertSee('Notifications');
        $this->actingAs($pro->user)->get('/provider/requests')->assertStatus(200)->assertSee('Provider Job Requests');
    }

    public function test_provider_cannot_book_service_and_is_redirected_to_job_requests(): void
    {
        $service = Service::active()->first();
        $city = City::first();
        $pro = $this->createApprovedProvider($service, '9877700055', 'pro5.nobook@example.com', 'No Book Pro');

        // Provider visiting /book or /my-bookings is redirected to /provider/requests
        $this->actingAs($pro->user)->get('/book')->assertRedirect(route('provider.requests'));
        $this->actingAs($pro->user)->get('/my-bookings')->assertRedirect(route('provider.requests'));

        // Provider submitting POST /book gets 403 Forbidden
        $this->actingAs($pro->user)->postJson('/book', [
            'service_id' => $service->id,
            'quantity' => 1,
            'scheduled_start' => now()->addHours(2)->format('Y-m-d H:i:s'),
            'payment_method' => 'upi',
            'city_id' => $city->id,
            'pincode' => '560038',
            'address_line1' => 'Street 1',
        ])->assertStatus(403);
    }

    public function test_customer_can_cancel_before_provider_accepts_or_before_service_starts_but_not_after_start(): void
    {
        $customer = User::where('role', 'customer')->first();
        $customer->update(['credit_balance' => 20]);
        $city = City::first();
        $service = Service::active()->first();
        $pro = $this->createApprovedProvider($service, '9877700066', 'pro6.cancel@example.com', 'Cancel Test Pro');

        // 1. Customer books online using credits; no provider has accepted yet ('searching')
        $book1 = $this->actingAs($customer)->postJson('/book', [
            'service_id' => $service->id,
            'quantity' => 1,
            'scheduled_start' => now()->addHours(3)->format('Y-m-d H:i:s'),
            'payment_method' => 'upi',
            'city_id' => $city->id,
            'pincode' => '560038',
            'address_line1' => 'Flat 10, Koramangala',
            'use_credits' => true,
        ])->assertStatus(201);

        $booking1Id = $book1->json('booking_id');
        $customer->refresh();
        $this->assertEquals(10, $customer->credit_balance);

        // /my-bookings shows Cancel button & Track professional while searching
        $this->actingAs($customer)->get('/my-bookings')
            ->assertStatus(200)
            ->assertSee('Track professional')
            ->assertSee('Cancel')
            ->assertSee('Help');

        // Customer cancels while searching -> cancelled, payment refunded, credits refunded
        $this->actingAs($customer)->postJson("/bookings/{$booking1Id}/cancel")
            ->assertStatus(200)
            ->assertJson(['success' => true, 'status' => 'cancelled']);

        $booking1 = Booking::with(['payment', 'assignments'])->findOrFail($booking1Id);
        $this->assertEquals('cancelled', $booking1->status);
        $this->assertEquals('refunded', $booking1->payment->status);
        $this->assertTrue($booking1->assignments->every(fn ($a) => $a->status === 'cancelled'));

        $customer->refresh();
        $this->assertEquals(20, $customer->credit_balance);

        // /my-bookings and /bookings/{id} show "Cancelled by you" + refund info instead of "Searching..." or "Paid online"
        $this->actingAs($customer)->get('/my-bookings')
            ->assertStatus(200)
            ->assertSee('Cancelled by you')
            ->assertSee('3–5 working days');

        $this->actingAs($customer)->get("/bookings/{$booking1Id}")
            ->assertStatus(200)
            ->assertSee('Cancelled by you')
            ->assertSee('3–5 working days')
            ->assertDontSee('Waiting for a verified professional to accept...')
            ->assertDontSee('Paid online');

        // 2. Customer books again, provider accepts ('accepted'), but has NOT started yet -> still cancellable
        $book2 = $this->actingAs($customer)->postJson('/book', [
            'service_id' => $service->id,
            'quantity' => 1,
            'scheduled_start' => now()->addHours(4)->format('Y-m-d H:i:s'),
            'payment_method' => 'cash',
            'city_id' => $city->id,
            'pincode' => '560038',
            'address_line1' => 'Flat 11, Koramangala',
        ])->assertStatus(201);

        $booking2Id = $book2->json('booking_id');
        $offer2 = BookingAssignment::where('booking_id', $booking2Id)
            ->where('provider_id', $pro->user_id)
            ->firstOrFail();

        $this->actingAs($pro->user)->post("/provider/requests/{$offer2->id}/accept")->assertRedirect();

        $this->actingAs($customer)->postJson("/bookings/{$booking2Id}/cancel")
            ->assertStatus(200)
            ->assertJson(['success' => true, 'status' => 'cancelled']);

        $this->assertEquals('cancelled', Booking::findOrFail($booking2Id)->status);
        $this->assertTrue(
            Notification::where('user_id', $pro->user_id)
                ->where('data->booking_id', $booking2Id)
                ->where('data->type', 'booking_cancelled')
                ->exists()
        );

        // 3. Customer books a third time, provider accepts AND starts ('in_progress') -> CANNOT cancel
        $book3 = $this->actingAs($customer)->postJson('/book', [
            'service_id' => $service->id,
            'quantity' => 1,
            'scheduled_start' => now()->addHours(5)->format('Y-m-d H:i:s'),
            'payment_method' => 'cash',
            'city_id' => $city->id,
            'pincode' => '560038',
            'address_line1' => 'Flat 12, Koramangala',
        ])->assertStatus(201);

        $booking3Id = $book3->json('booking_id');
        $offer3 = BookingAssignment::where('booking_id', $booking3Id)
            ->where('provider_id', $pro->user_id)
            ->firstOrFail();

        $this->actingAs($pro->user)->post("/provider/requests/{$offer3->id}/accept")->assertRedirect();
        $this->actingAs($pro->user)->post("/provider/bookings/{$booking3Id}/start")->assertRedirect();

        $this->actingAs($customer)->postJson("/bookings/{$booking3Id}/cancel")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['booking']);

        $this->assertEquals('in_progress', Booking::findOrFail($booking3Id)->status);
    }

    public function test_status_dependent_actions_rate_reschedule_invoice_and_help(): void
    {
        $customer = User::where('role', 'customer')->first();
        $city = City::first();
        $service = Service::active()->first();
        $pro = $this->createApprovedProvider($service, '9877700077', 'pro7.actions@example.com', 'Actions Test Pro');

        // 1. Upcoming booking -> Track professional, Call, Reschedule, Cancel, Help
        $bookRes = $this->actingAs($customer)->postJson('/book', [
            'service_id' => $service->id,
            'quantity' => 1,
            'scheduled_start' => now()->addHours(4)->format('Y-m-d H:i:s'),
            'payment_method' => 'upi',
            'city_id' => $city->id,
            'pincode' => '560038',
            'address_line1' => 'Flat 22, Indiranagar',
        ])->assertStatus(201);

        $bookingId = $bookRes->json('booking_id');
        $shortRef = strtoupper(substr($bookingId, 0, 8));

        // Live tracking endpoint & tracker UI
        $this->actingAs($customer)->get("/bookings/{$bookingId}")
            ->assertStatus(200)
            ->assertSee('Live Service Request Tracker');
        $this->actingAs($customer)->getJson("/bookings/{$bookingId}/track")
            ->assertStatus(200)
            ->assertJson(['status' => 'searching']);
        $this->actingAs($customer)->get('/track-request')
            ->assertStatus(200)
            ->assertSee('Track Service Request')
            ->assertSee($shortRef);

        $newSlot = now()->addDays(2)->format('Y-m-d H:i:s');
        $this->actingAs($customer)->post("/bookings/{$bookingId}/reschedule", [
            'scheduled_start' => $newSlot,
        ])->assertRedirect();
        $this->assertEquals(
            now()->parse($newSlot)->format('Y-m-d H:i'),
            Booking::findOrFail($bookingId)->scheduled_start->format('Y-m-d H:i')
        );

        // 2. Complete booking -> Rate service, Book again, Invoice, Help
        $offer = BookingAssignment::where('booking_id', $bookingId)->where('provider_id', $pro->user_id)->firstOrFail();
        $this->actingAs($pro->user)->post("/provider/requests/{$offer->id}/accept")->assertRedirect();
        $this->actingAs($pro->user)->post("/provider/bookings/{$bookingId}/start")->assertRedirect();
        $otp = Booking::findOrFail($bookingId)->completion_otp;
        $this->actingAs($pro->user)->post("/provider/bookings/{$bookingId}/complete", [
            'completion_otp' => $otp,
        ])->assertRedirect();

        $this->actingAs($customer)->get('/my-bookings')
            ->assertStatus(200)
            ->assertSee('Rate service')
            ->assertSee('Book again')
            ->assertSee('Invoice')
            ->assertSee('Help');

        $this->actingAs($customer)->post("/bookings/{$bookingId}/rate", [
            'rating' => 5,
        ])->assertRedirect();
        $this->assertDatabaseHas('reviews', [
            'booking_id' => $bookingId,
            'rating' => 5,
        ]);

        $this->actingAs($customer)->get("/bookings/{$bookingId}/invoice")
            ->assertStatus(200)
            ->assertSee('Tax Invoice');

        // 3. Help ticket creation
        $this->actingAs($customer)->post("/bookings/{$bookingId}/help", [
            'category' => 'quality',
            'description' => 'Need follow-up check.',
        ])->assertRedirect();
        $this->assertDatabaseHas('support_tickets', [
            'booking_id' => $bookingId,
            'category' => 'quality',
        ]);

        // Filed dispute/help request appears on /track-request and can be reopened when closed/resolved
        $this->actingAs($customer)->get('/track-request')
            ->assertStatus(200)
            ->assertSee('My Disputes')
            ->assertSee('Need follow-up check.');

        $ticket = \App\Models\SupportTicket::where('booking_id', $bookingId)->firstOrFail();

        // Admin resolving ticket requires a resolution message
        $admin = User::where('role', 'admin')->first();
        if ($admin) {
            $this->actingAs($admin)->post("/admin/tickets/{$ticket->id}", [
                'status' => 'resolved',
            ])->assertSessionHasErrors(['message']);

            $this->actingAs($admin)->post("/admin/tickets/{$ticket->id}", [
                'status' => 'resolved',
                'message' => 'Issued partial refund and scheduled free revisit.',
            ])->assertRedirect();

            $this->assertEquals('resolved', $ticket->fresh()->status);
        } else {
            $ticket->update(['status' => 'resolved', 'resolved_at' => now()]);
        }

        $this->actingAs($customer)->get('/track-request')
            ->assertStatus(200)
            ->assertSee('Reopen Ticket');

        // Reopening requires a reason message
        $this->actingAs($customer)->post("/tickets/{$ticket->id}/reopen", [])
            ->assertSessionHasErrors(['message']);

        $this->actingAs($customer)->post("/tickets/{$ticket->id}/reopen", [
            'message' => 'Issue still persists after revisit.',
        ])->assertRedirect();

        $ticket->refresh();
        $this->assertEquals('open', $ticket->status);
        $this->assertNull($ticket->resolved_at);

        // Both admin resolution message and user reopen message are displayed on the ticket
        $trackHtml = $this->actingAs($customer)->get('/track-request')->assertStatus(200);
        $trackHtml->assertSee('Issue still persists after revisit.');
        if ($admin) {
            $trackHtml->assertSee('Issued partial refund and scheduled free revisit.');
        }

        // Unrelated user cannot reopen someone else's ticket
        $this->actingAs($pro->user)->post("/tickets/{$ticket->id}/reopen", [
            'message' => 'Unauthorized reopen',
        ])->assertStatus(403);
    }
}
