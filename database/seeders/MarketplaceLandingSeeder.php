<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\City;
use App\Models\Service;
use Illuminate\Database\Seeder;

class MarketplaceLandingSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Cities
        $citiesData = [
            ['name' => 'Bengaluru', 'state' => 'Karnataka', 'eta_mins' => 44, 'sample_area' => 'Indiranagar, 100 Feet Rd, Bengaluru 560038'],
            ['name' => 'Mumbai', 'state' => 'Maharashtra', 'eta_mins' => 38, 'sample_area' => 'Powai, Hiranandani Gardens, Mumbai 400076'],
            ['name' => 'Delhi NCR', 'state' => 'Delhi', 'eta_mins' => 42, 'sample_area' => 'Sector 29, Gurugram, Delhi NCR 122001'],
            ['name' => 'Hyderabad', 'state' => 'Telangana', 'eta_mins' => 40, 'sample_area' => 'Jubilee Hills, Road No. 36, Hyderabad 500033'],
            ['name' => 'Pune', 'state' => 'Maharashtra', 'eta_mins' => 36, 'sample_area' => 'Koregaon Park, Lane 7, Pune 411001'],
            ['name' => 'Jabalpur', 'state' => 'Madhya Pradesh', 'eta_mins' => 32, 'sample_area' => 'Vijay Nagar, Jabalpur, MP 482002'],
        ];

        foreach ($citiesData as $city) {
            City::updateOrCreate(
                ['name' => $city['name']],
                [
                    'state' => $city['state'],
                    'country' => 'IN',
                    'timezone' => 'Asia/Kolkata',
                    'eta_mins' => $city['eta_mins'],
                    'sample_area' => $city['sample_area'],
                    'is_active' => true,
                ]
            );
        }

        // 2. Seed Categories
        $categoriesData = [
            [
                'slug' => 'beauty-wellness',
                'name' => "Women's Salon & Spa",
                'avg_arrival_mins' => 35,
                'icon_key' => 'sparkles',
                'icon_bg' => '#FF4D9D',
                'tile_bg' => 'linear-gradient(135deg, rgba(255,77,157,0.16), rgba(255,159,28,0.14))',
                'row_subtitle' => 'Single-use kits, branded products, at your convenience',
                'show_in_rows' => true,
                'requires_license' => false,
                'sort_order' => 1,
            ],
            [
                'slug' => 'men-massage',
                'name' => "Men's Salon & Massage",
                'avg_arrival_mins' => 32,
                'icon_key' => 'scissors',
                'icon_bg' => '#7C5CFF',
                'tile_bg' => 'linear-gradient(135deg, rgba(124,92,255,0.16), rgba(31,42,107,0.12))',
                'row_subtitle' => 'Relaxing therapies & sharp grooming at home',
                'show_in_rows' => true,
                'requires_license' => false,
                'sort_order' => 2,
            ],
            [
                'slug' => 'cleaning',
                'name' => 'Cleaning',
                'avg_arrival_mins' => 40,
                'icon_key' => 'broom',
                'icon_bg' => '#14B8A6',
                'tile_bg' => 'linear-gradient(135deg, rgba(20,184,166,0.18), rgba(163,230,53,0.14))',
                'row_subtitle' => 'Hospital-grade hygiene for kitchens, baths & sofas',
                'show_in_rows' => true,
                'requires_license' => false,
                'sort_order' => 3,
            ],
            [
                'slug' => 'electrical',
                'name' => 'AC & Appliance Repair',
                'avg_arrival_mins' => 44,
                'icon_key' => 'wind',
                'icon_bg' => '#1F2A6B',
                'tile_bg' => 'linear-gradient(135deg, rgba(31,42,107,0.14), rgba(20,184,166,0.16))',
                'row_subtitle' => 'AC, fridge, washing machine & RO specialists',
                'show_in_rows' => true,
                'requires_license' => true,
                'sort_order' => 4,
            ],
            [
                'slug' => 'plumbing',
                'name' => 'Electrician / Plumber / Carpenter',
                'avg_arrival_mins' => 30,
                'icon_key' => 'wrench',
                'icon_bg' => '#FF5E57',
                'tile_bg' => 'linear-gradient(135deg, rgba(255,94,87,0.16), rgba(255,159,28,0.16))',
                'row_subtitle' => 'Verified electricians, plumbers & carpenters in 30 mins',
                'show_in_rows' => true,
                'requires_license' => false,
                'sort_order' => 5,
            ],
            [
                'slug' => 'medical-consult',
                'name' => 'Doctors at Home',
                'avg_arrival_mins' => 28,
                'icon_key' => 'stethoscope',
                'icon_bg' => '#0D9488',
                'tile_bg' => 'linear-gradient(135deg, rgba(20,184,166,0.16), rgba(124,92,255,0.14))',
                'row_subtitle' => null,
                'show_in_rows' => false,
                'requires_license' => true,
                'sort_order' => 6,
            ],
            [
                'slug' => 'engineers-consultants',
                'name' => 'Engineers & Consultants',
                'avg_arrival_mins' => 55,
                'icon_key' => 'compass',
                'icon_bg' => '#E07D00',
                'tile_bg' => 'linear-gradient(135deg, rgba(255,159,28,0.2), rgba(31,42,107,0.12))',
                'row_subtitle' => null,
                'show_in_rows' => false,
                'requires_license' => true,
                'sort_order' => 7,
            ],
            [
                'slug' => 'labour-helpers',
                'name' => 'Labour & Helpers',
                'avg_arrival_mins' => 45,
                'icon_key' => 'users',
                'icon_bg' => '#65A30D',
                'tile_bg' => 'linear-gradient(135deg, rgba(163,230,53,0.22), rgba(20,184,166,0.14))',
                'row_subtitle' => null,
                'show_in_rows' => false,
                'requires_license' => false,
                'sort_order' => 8,
            ],
        ];

        $categoriesBySlug = [];
        foreach ($categoriesData as $cat) {
            $categoriesBySlug[$cat['slug']] = Category::updateOrCreate(
                ['slug' => $cat['slug']],
                array_merge($cat, ['is_active' => true])
            );
        }

        // 3. Seed Services
        $servicesData = [
            // Most booked + categorized
            ['category' => 'electrical', 'name' => 'Foam-Jet AC Service', 'duration_min' => 45, 'base_price' => 499, 'rating' => 4.9, 'reviews_label' => '12.4k', 'icon_key' => 'wind', 'card_gradient' => 'linear-gradient(135deg, #1F2A6B, #7C5CFF)', 'is_most_booked' => true],
            ['category' => 'cleaning', 'name' => 'Full Home Deep Cleaning', 'duration_min' => 180, 'base_price' => 1499, 'rating' => 4.8, 'reviews_label' => '8.1k', 'icon_key' => 'broom', 'card_gradient' => 'linear-gradient(135deg, #0D9488, #14B8A6)', 'is_most_booked' => true],
            ['category' => 'beauty-wellness', 'name' => 'Hydra Glow Facial & Wax', 'duration_min' => 75, 'base_price' => 999, 'rating' => 4.9, 'reviews_label' => '9.6k', 'icon_key' => 'sparkles', 'card_gradient' => 'linear-gradient(135deg, #FF4D9D, #FF758C)', 'is_most_booked' => true],
            ['category' => 'plumbing', 'name' => 'Tap & Pipe Leakage Fix', 'duration_min' => 35, 'base_price' => 249, 'rating' => 4.8, 'reviews_label' => '6.3k', 'icon_key' => 'wrench', 'card_gradient' => 'linear-gradient(135deg, #FF5E57, #FF9F1C)', 'is_most_booked' => true],
            ['category' => 'men-massage', 'name' => 'Stress-Relief Head & Back Massage', 'duration_min' => 60, 'base_price' => 799, 'rating' => 4.9, 'reviews_label' => '5.2k', 'icon_key' => 'scissors', 'card_gradient' => 'linear-gradient(135deg, #7C5CFF, #1F2A6B)', 'is_most_booked' => true],
            ['category' => 'medical-consult', 'name' => 'MBBS Doctor Home Visit', 'duration_min' => 30, 'base_price' => 599, 'rating' => 4.9, 'reviews_label' => '3.1k', 'icon_key' => 'stethoscope', 'card_gradient' => 'linear-gradient(135deg, #0F766E, #14B8A6)', 'is_most_booked' => true],

            // Cleaning
            ['category' => 'cleaning', 'name' => 'Bathroom Intense Descaling', 'duration_min' => 60, 'base_price' => 449, 'rating' => 4.8, 'reviews_label' => '4.5k', 'icon_key' => 'broom', 'card_gradient' => 'linear-gradient(135deg, #14B8A6, #65A30D)', 'is_most_booked' => false],
            ['category' => 'cleaning', 'name' => 'Chimney & Hob Degreasing', 'duration_min' => 70, 'base_price' => 599, 'rating' => 4.7, 'reviews_label' => '3.4k', 'icon_key' => 'broom', 'card_gradient' => 'linear-gradient(135deg, #0D9488, #1F2A6B)', 'is_most_booked' => false],
            ['category' => 'cleaning', 'name' => 'Sofa & Carpet Shampooing', 'duration_min' => 90, 'base_price' => 699, 'rating' => 4.8, 'reviews_label' => '2.9k', 'icon_key' => 'broom', 'card_gradient' => 'linear-gradient(135deg, #14B8A6, #7C5CFF)', 'is_most_booked' => false],

            // Women Salon
            ['category' => 'beauty-wellness', 'name' => 'Signature Haircut & Blowdry', 'duration_min' => 45, 'base_price' => 549, 'rating' => 4.9, 'reviews_label' => '5.8k', 'icon_key' => 'sparkles', 'card_gradient' => 'linear-gradient(135deg, #FF4D9D, #7C5CFF)', 'is_most_booked' => false],
            ['category' => 'beauty-wellness', 'name' => 'Rica Waxing Full Arms & Legs', 'duration_min' => 50, 'base_price' => 649, 'rating' => 4.8, 'reviews_label' => '7.2k', 'icon_key' => 'sparkles', 'card_gradient' => 'linear-gradient(135deg, #FF5E57, #FF4D9D)', 'is_most_booked' => false],
            ['category' => 'beauty-wellness', 'name' => 'Spa Pedicure & Manicure', 'duration_min' => 65, 'base_price' => 799, 'rating' => 4.9, 'reviews_label' => '4.1k', 'icon_key' => 'sparkles', 'card_gradient' => 'linear-gradient(135deg, #FF9F1C, #FF4D9D)', 'is_most_booked' => false],

            // Appliance Repair
            ['category' => 'electrical', 'name' => 'Washing Machine Diagnosis', 'duration_min' => 40, 'base_price' => 299, 'rating' => 4.7, 'reviews_label' => '4.8k', 'icon_key' => 'wind', 'card_gradient' => 'linear-gradient(135deg, #1F2A6B, #14B8A6)', 'is_most_booked' => false],
            ['category' => 'electrical', 'name' => 'Refrigerator Cooling Check', 'duration_min' => 45, 'base_price' => 349, 'rating' => 4.8, 'reviews_label' => '3.7k', 'icon_key' => 'wind', 'card_gradient' => 'linear-gradient(135deg, #7C5CFF, #14B8A6)', 'is_most_booked' => false],
            ['category' => 'electrical', 'name' => 'RO Water Purifier Filter Service', 'duration_min' => 40, 'base_price' => 499, 'rating' => 4.8, 'reviews_label' => '5.5k', 'icon_key' => 'wind', 'card_gradient' => 'linear-gradient(135deg, #1F2A6B, #FF5E57)', 'is_most_booked' => false],

            // Home Repairs
            ['category' => 'plumbing', 'name' => 'Ceiling Fan & Switchboard Repair', 'duration_min' => 30, 'base_price' => 199, 'rating' => 4.8, 'reviews_label' => '6.9k', 'icon_key' => 'wrench', 'card_gradient' => 'linear-gradient(135deg, #FF9F1C, #FF5E57)', 'is_most_booked' => false],
            ['category' => 'plumbing', 'name' => 'Door Lock & Hinge Carpentry', 'duration_min' => 45, 'base_price' => 299, 'rating' => 4.7, 'reviews_label' => '3.2k', 'icon_key' => 'wrench', 'card_gradient' => 'linear-gradient(135deg, #E07D00, #1F2A6B)', 'is_most_booked' => false],
            ['category' => 'plumbing', 'name' => 'Wall Drill & Curtain Rod Mount', 'duration_min' => 30, 'base_price' => 249, 'rating' => 4.9, 'reviews_label' => '4.4k', 'icon_key' => 'wrench', 'card_gradient' => 'linear-gradient(135deg, #FF5E57, #7C5CFF)', 'is_most_booked' => false],

            // Men Massage
            ['category' => 'men-massage', 'name' => 'Men Haircut + Beard Grooming', 'duration_min' => 40, 'base_price' => 349, 'rating' => 4.9, 'reviews_label' => '9.1k', 'icon_key' => 'scissors', 'card_gradient' => 'linear-gradient(135deg, #1F2A6B, #7C5CFF)', 'is_most_booked' => false],
            ['category' => 'men-massage', 'name' => 'Deep Tissue Sports Massage', 'duration_min' => 60, 'base_price' => 999, 'rating' => 4.8, 'reviews_label' => '3.9k', 'icon_key' => 'scissors', 'card_gradient' => 'linear-gradient(135deg, #7C5CFF, #FF4D9D)', 'is_most_booked' => false],
            ['category' => 'men-massage', 'name' => 'Ayurvedic Abhyanga Therapy', 'duration_min' => 75, 'base_price' => 1199, 'rating' => 4.9, 'reviews_label' => '2.6k', 'icon_key' => 'scissors', 'card_gradient' => 'linear-gradient(135deg, #E07D00, #1F2A6B)', 'is_most_booked' => false],
        ];

        foreach ($servicesData as $svc) {
            $category = $categoriesBySlug[$svc['category']];
            Service::updateOrCreate(
                ['name' => $svc['name'], 'category_id' => $category->id],
                [
                    'pricing_model' => 'fixed',
                    'mode' => 'at_customer',
                    'duration_min' => $svc['duration_min'],
                    'base_price' => $svc['base_price'],
                    'rating' => $svc['rating'],
                    'reviews_label' => $svc['reviews_label'],
                    'icon_key' => $svc['icon_key'],
                    'card_gradient' => $svc['card_gradient'],
                    'is_most_booked' => $svc['is_most_booked'],
                    'is_active' => true,
                ]
            );
        }

        // 4. Seed Spotlight Banners
        $bannersData = [
            [
                'tag' => 'Summer Special',
                'title' => 'Jet-Pump AC Service at ₹499',
                'description' => 'Foam-jet coil wash, drain flush & cooling check with 30-day warranty.',
                'cta_text' => 'Book AC Service',
                'target_url' => '#row-electrical',
                'bg_gradient' => 'linear-gradient(135deg, #1F2A6B 0%, #7C5CFF 100%)',
                'sort_order' => 1,
            ],
            [
                'tag' => 'Glow Package',
                'title' => 'Festive Salon at Home — 25% Off',
                'description' => 'Hyaluronic facial, waxing & pedicure by verified beauticians.',
                'cta_text' => 'Explore Salon',
                'target_url' => '#row-beauty-wellness',
                'bg_gradient' => 'linear-gradient(135deg, #FF4D9D 0%, #FF5E57 100%)',
                'sort_order' => 2,
            ],
            [
                'tag' => 'Deep Clean',
                'title' => '2BHK Move-In Deep Cleaning',
                'description' => 'Eco-safe hospital-grade disinfectants for kitchen, bath & floors.',
                'cta_text' => 'View Cleaning',
                'target_url' => '#row-cleaning',
                'bg_gradient' => 'linear-gradient(135deg, #0D9488 0%, #14B8A6 100%)',
                'sort_order' => 3,
            ],
            [
                'tag' => '30-Min Arrival',
                'title' => 'Emergency Electrician & Plumber',
                'description' => 'MCB trips, leaking taps, geyser fixes — fixed rate card upfront.',
                'cta_text' => 'Book Repair',
                'target_url' => '#row-plumbing',
                'bg_gradient' => 'linear-gradient(135deg, #E07D00 0%, #FF9F1C 100%)',
                'sort_order' => 4,
            ],
        ];

        foreach ($bannersData as $banner) {
            Banner::updateOrCreate(
                ['title' => $banner['title']],
                array_merge($banner, ['is_active' => true])
            );
        }
    }
}

