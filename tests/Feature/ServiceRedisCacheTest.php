<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Service;
use App\Models\User;
use App\Services\ServiceCacheService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ServiceRedisCacheTest extends TestCase
{
    use DatabaseTransactions;

    public function test_clicking_service_caches_service_data_in_redis_and_invalidates_on_admin_price_update(): void
    {
        $customer = User::where('role', 'customer')->first();
        $city = City::first();
        $service = Service::active()->first();

        $cacheService = app(ServiceCacheService::class);
        $cacheService->forget($service->id);
        $cacheKey = $cacheService->cacheKey($service->id);

        $this->assertFalse(Cache::store('redis')->has($cacheKey));

        // 1. First click / quote fetch populates Redis
        $res1 = $this->actingAs($customer)->getJson(
            '/api/bookings/quote?service_id=' . $service->id . '&quantity=1&city_id=' . $city->id
        );
        $res1->assertStatus(200)->assertJson(['success' => true]);

        $this->assertTrue(Cache::store('redis')->has($cacheKey));
        $cached = Cache::store('redis')->get($cacheKey);
        $this->assertEquals($service->name, $cached['name']);

        // 2. Second click reads service & city_prices from Redis without querying services/city_service_prices
        DB::flushQueryLog();
        DB::enableQueryLog();

        $res2 = $this->actingAs($customer)->getJson(
            '/api/bookings/quote?service_id=' . $service->id . '&quantity=2&city_id=' . $city->id
        );
        $res2->assertStatus(200)->assertJson(['success' => true]);

        $queries = collect(DB::getQueryLog())->pluck('query')->implode(' | ');
        DB::disableQueryLog();

        $this->assertStringNotContainsString('select * from `services`', $queries);
        $this->assertStringNotContainsString('from `city_service_prices`', $queries);

        // 3. Admin updates service price -> Redis cache is invalidated and refreshed on next click
        $admin = User::where('role', 'admin')->first() ?? User::create([
            'role' => 'admin',
            'full_name' => 'Cache Test Admin',
            'phone' => '9899900088',
            'email' => 'cache.admin@example.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->actingAs($admin)->postJson('/admin/services/' . $service->id . '/price', [
            'base_price' => 777,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertFalse(Cache::store('redis')->has($cacheKey));

        $res3 = $this->actingAs($customer)->getJson(
            '/api/bookings/quote?service_id=' . $service->id . '&quantity=1'
        );
        $res3->assertStatus(200);
        $this->assertEquals(777.0, $res3->json('quote.unit_price'));
        $this->assertTrue(Cache::store('redis')->has($cacheKey));
    }
}
