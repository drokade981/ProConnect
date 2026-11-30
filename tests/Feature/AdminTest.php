<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Provider;
use App\Models\Service;
use App\Models\User;
use Tests\TestCase;

class AdminTest extends TestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/admin');
        $response->assertRedirect('/login');
    }

    public function test_non_admin_gets_forbidden_status(): void
    {
        $customer = User::where('role', 'customer')->first();
        if (!$customer) {
            $customer = User::factory()->create(['role' => 'customer']);
        }

        $response = $this->actingAs($customer)->get('/admin');
        $response->assertStatus(403);
    }

    public function test_admin_can_access_dashboard(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->assertNotNull($admin, 'Admin user should exist from seeding.');

        $response = $this->actingAs($admin)->get('/admin');
        $response->assertStatus(200);
        $response->assertSee('Operational Overview');
        $response->assertSee('Admin Control');
    }

    public function test_admin_can_access_providers_list(): void
    {
        $admin = User::where('role', 'admin')->first();

        $response = $this->actingAs($admin)->get('/admin/providers');
        $response->assertStatus(200);
        $response->assertSee('Professionals &amp; KYC Hub', false);
    }

    public function test_admin_can_view_provider_detail_and_kyc(): void
    {
        $admin = User::where('role', 'admin')->first();
        $provider = Provider::first();
        $this->assertNotNull($provider, 'At least one provider should exist from seeding.');

        $response = $this->actingAs($admin)->get("/admin/providers/{$provider->user_id}");
        $response->assertStatus(200);
        $response->assertSee('Provider Profile &amp; KYC Audit', false);
    }

    public function test_admin_can_access_services_catalog(): void
    {
        $admin = User::where('role', 'admin')->first();

        $response = $this->actingAs($admin)->get('/admin/services');
        $response->assertStatus(200);
        $response->assertSee('Marketplace Services Catalog');
    }

    public function test_admin_can_access_bookings_dispatch(): void
    {
        $admin = User::where('role', 'admin')->first();

        $response = $this->actingAs($admin)->get('/admin/bookings');
        $response->assertStatus(200);
        $response->assertSee('Live Booking &amp; Dispatch Control', false);
    }

    public function test_admin_can_access_support_tickets(): void
    {
        $admin = User::where('role', 'admin')->first();

        $response = $this->actingAs($admin)->get('/admin/tickets');
        $response->assertStatus(200);
        $response->assertSee('Support Tickets &amp; Disputes', false);
    }

    public function test_navigation_hides_admin_console_from_guest(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertDontSee('Admin Console');
    }

    public function test_navigation_hides_admin_console_from_end_user(): void
    {
        $customer = User::where('role', 'customer')->first();
        $this->assertNotNull($customer);

        // Check landing page
        $response = $this->actingAs($customer)->get('/');
        $response->assertStatus(200);
        $response->assertDontSee('Admin Console');

        // Check user dashboard
        $dashResponse = $this->actingAs($customer)->get('/dashboard');
        $dashResponse->assertStatus(200);
        $dashResponse->assertDontSee('Admin Console');
    }

    public function test_navigation_shows_admin_console_to_admin(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->assertNotNull($admin);

        // Check landing page
        $response = $this->actingAs($admin)->get('/');
        $response->assertStatus(200);
        $response->assertSee('Admin Console');

        // Check dashboard
        $dashResponse = $this->actingAs($admin)->get('/dashboard');
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee('Admin Console');
    }

    public function test_navigation_shows_admin_console_to_support(): void
    {
        $support = User::where('email', 'support@urbanapp.com')->first();
        if (!$support) {
            $support = User::create([
                'full_name' => 'Support Agent',
                'email' => 'support@urbanapp.com',
                'phone' => '+919999000000',
                'password' => bcrypt('password'),
                'role' => 'support',
                'status' => 'active',
            ]);
        }

        $response = $this->actingAs($support)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Admin Console');
    }

    public function test_admin_can_toggle_service_status_via_ajax(): void
    {
        $admin = User::where('role', 'admin')->first();
        $service = Service::first();
        $this->assertNotNull($service);

        $originalState = (bool) $service->is_active;

        $response = $this->actingAs($admin)->postJson("/admin/services/{$service->id}/toggle");
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'is_active' => ! $originalState,
            ]);

        // Restore original state
        $this->actingAs($admin)->postJson("/admin/services/{$service->id}/toggle")
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'is_active' => $originalState,
            ]);
    }

    public function test_activating_service_under_inactive_category_returns_error_json(): void
    {
        $admin = User::where('role', 'admin')->first();

        $category = Category::create([
            'name' => 'Inactive Test Category',
            'slug' => 'inactive-test-cat-' . time(),
            'is_active' => false,
        ]);

        $service = Service::create([
            'category_id' => $category->id,
            'name' => 'Blocked Service',
            'pricing_model' => 'fixed',
            'mode' => 'at_customer',
            'duration_min' => 30,
            'is_active' => false,
        ]);

        try {
            $response = $this->actingAs($admin)->postJson("/admin/services/{$service->id}/toggle");
            $response->assertStatus(422)
                ->assertJson([
                    'success' => false,
                    'category_inactive' => true,
                ]);
        } finally {
            $service->delete();
            $category->delete();
        }
    }

    public function test_landing_page_injects_database_data(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('window.__HUNAR_DATA__', false);
        $response->assertSee('Bengaluru');
        $response->assertSee('Foam-Jet AC Service');
        $response->assertSee('Jet-Pump AC Service at');
    }

    public function test_admin_can_access_cities_and_banners_pages(): void
    {
        $admin = User::where('role', 'admin')->first();

        $this->actingAs($admin)->get('/admin/cities')
            ->assertStatus(200)
            ->assertSee('Cities &amp; Arrival ETA', false);

        $this->actingAs($admin)->get('/admin/banners')
            ->assertStatus(200)
            ->assertSee('Spotlight Promo Banners');
    }

    public function test_admin_can_list_view_and_block_unblock_users_and_providers(): void
    {
        $admin = User::where('role', 'admin')->first();
        $providerUser = User::where('role', 'provider')->first();
        $this->assertNotNull($providerUser);

        // List & view details
        $this->actingAs($admin)->get('/admin/users')
            ->assertStatus(200)
            ->assertSee('Users &amp; Account Directory', false);

        $this->actingAs($admin)->get("/admin/users/{$providerUser->id}")
            ->assertStatus(200)
            ->assertSee($providerUser->full_name);

        // Block provider
        $this->actingAs($admin)->post("/admin/users/{$providerUser->id}/toggle-block")
            ->assertRedirect();

        $providerUser->refresh();
        $this->assertEquals('suspended', $providerUser->status);
        $this->assertFalse((bool) $providerUser->provider->is_online);

        // Blocked user cannot log in
        auth()->logout();
        $this->post('/login', [
            'email' => $providerUser->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Blocked user with existing session is logged out by EnsureUserIsActive
        $this->actingAs($providerUser)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();

        // Unblock provider
        $this->actingAs($admin)->post("/admin/users/{$providerUser->id}/toggle-block")
            ->assertRedirect();
        $providerUser->refresh();
        $this->assertEquals('active', $providerUser->status);
    }

    public function test_admin_can_update_service_price_via_ajax(): void
    {
        $admin = User::where('role', 'admin')->first();
        $service = Service::first();
        $this->assertNotNull($service);

        $originalPrice = $service->base_price;

        $this->actingAs($admin)->postJson("/admin/services/{$service->id}/price", [
            'base_price' => 899.50,
        ])->assertStatus(200)->assertJson([
            'success' => true,
            'base_price' => '899.50',
        ]);

        $service->refresh();
        $this->assertEquals('899.50', number_format((float) $service->base_price, 2, '.', ''));

        // Restore original price
        $this->actingAs($admin)->postJson("/admin/services/{$service->id}/price", [
            'base_price' => $originalPrice,
        ])->assertStatus(200);
    }
}
