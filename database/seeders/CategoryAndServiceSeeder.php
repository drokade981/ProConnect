<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Service;
use Illuminate\Database\Seeder;

class CategoryAndServiceSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            [
                'slug' => 'plumbing',
                'name' => 'Plumber',
                'icon' => 'wrench',
                'requires_license' => false,
                'sort_order' => 1,
                'services' => [
                    ['name' => 'Tap & Pipe Leakage Fix', 'pricing_model' => 'fixed', 'duration_min' => 35, 'base_price' => 249],
                    ['name' => 'Washbasin & Sink Installation', 'pricing_model' => 'fixed', 'duration_min' => 60, 'base_price' => 499],
                    ['name' => 'Water Tank & Motor Plumbing', 'pricing_model' => 'quote', 'duration_min' => 90, 'base_price' => 599],
                ],
            ],
            [
                'slug' => 'electrical',
                'name' => 'Electrician',
                'icon' => 'zap',
                'requires_license' => true,
                'sort_order' => 2,
                'services' => [
                    ['name' => 'Ceiling Fan & Switchboard Repair', 'pricing_model' => 'fixed', 'duration_min' => 30, 'base_price' => 199],
                    ['name' => 'MCB Fuse & Inverter Wiring', 'pricing_model' => 'hourly', 'duration_min' => 60, 'base_price' => 399],
                    ['name' => 'Full Home Rewiring Inspection', 'pricing_model' => 'quote', 'duration_min' => 90, 'base_price' => 499],
                ],
            ],
            [
                'slug' => 'beauty-wellness',
                'name' => "Women's Salon & Spa",
                'icon' => 'sparkles',
                'requires_license' => false,
                'sort_order' => 3,
                'services' => [
                    ['name' => 'Hydra Glow Facial & Wax', 'pricing_model' => 'fixed', 'duration_min' => 75, 'base_price' => 999],
                    ['name' => 'Signature Haircut & Blowdry', 'pricing_model' => 'fixed', 'duration_min' => 45, 'base_price' => 549],
                    ['name' => 'Spa Pedicure & Manicure', 'pricing_model' => 'fixed', 'duration_min' => 65, 'base_price' => 799],
                ],
            ],
            [
                'slug' => 'men-massage',
                'name' => "Men's Salon",
                'icon' => 'scissors',
                'requires_license' => false,
                'sort_order' => 4,
                'services' => [
                    ['name' => 'Men Haircut + Beard Grooming', 'pricing_model' => 'fixed', 'duration_min' => 40, 'base_price' => 349],
                    ['name' => 'Stress-Relief Head & Back Massage', 'pricing_model' => 'fixed', 'duration_min' => 60, 'base_price' => 799],
                    ['name' => 'Deep Tissue Sports Massage', 'pricing_model' => 'fixed', 'duration_min' => 60, 'base_price' => 999],
                ],
            ],
            [
                'slug' => 'cleaning',
                'name' => 'Cleaning',
                'icon' => 'broom',
                'requires_license' => false,
                'sort_order' => 5,
                'services' => [
                    ['name' => 'Full Home Deep Cleaning', 'pricing_model' => 'fixed', 'duration_min' => 180, 'base_price' => 1499],
                    ['name' => 'Bathroom Intense Descaling', 'pricing_model' => 'fixed', 'duration_min' => 60, 'base_price' => 449],
                    ['name' => 'Sofa & Carpet Shampooing', 'pricing_model' => 'per_unit', 'duration_min' => 90, 'base_price' => 699],
                ],
            ],
            [
                'slug' => 'ac-appliance-repair',
                'name' => 'AC & Appliance Repair',
                'icon' => 'wind',
                'requires_license' => false,
                'sort_order' => 6,
                'services' => [
                    ['name' => 'Foam-Jet AC Service', 'pricing_model' => 'fixed', 'duration_min' => 45, 'base_price' => 499],
                    ['name' => 'Washing Machine Diagnosis', 'pricing_model' => 'fixed', 'duration_min' => 40, 'base_price' => 299],
                    ['name' => 'Refrigerator Cooling Check', 'pricing_model' => 'fixed', 'duration_min' => 45, 'base_price' => 349],
                ],
            ],
            [
                'slug' => 'carpenter',
                'name' => 'Carpenter',
                'icon' => 'hammer',
                'requires_license' => false,
                'sort_order' => 7,
                'services' => [
                    ['name' => 'Door Lock & Hinge Carpentry', 'pricing_model' => 'fixed', 'duration_min' => 45, 'base_price' => 299],
                    ['name' => 'Furniture Assembly & Repair', 'pricing_model' => 'hourly', 'duration_min' => 60, 'base_price' => 399],
                    ['name' => 'Custom Wardrobe Shelf Work', 'pricing_model' => 'quote', 'duration_min' => 120, 'base_price' => 699],
                ],
            ],
            [
                'slug' => 'painter',
                'name' => 'Painter',
                'icon' => 'brush',
                'requires_license' => false,
                'sort_order' => 8,
                'services' => [
                    ['name' => 'Single Wall Texture & Repaint', 'pricing_model' => 'fixed', 'duration_min' => 120, 'base_price' => 1299],
                    ['name' => 'Waterproofing Damp Treatment', 'pricing_model' => 'quote', 'duration_min' => 180, 'base_price' => 1999],
                ],
            ],
            [
                'slug' => 'pest-control',
                'name' => 'Pest Control',
                'icon' => 'shield',
                'requires_license' => false,
                'sort_order' => 9,
                'services' => [
                    ['name' => 'Cockroach & Ant Gel Treatment', 'pricing_model' => 'fixed', 'duration_min' => 60, 'base_price' => 799],
                    ['name' => 'Termite Barrier Protection', 'pricing_model' => 'quote', 'duration_min' => 150, 'base_price' => 2499],
                ],
            ],
            [
                'slug' => 'medical-consult',
                'name' => 'Doctor',
                'icon' => 'stethoscope',
                'requires_license' => true,
                'sort_order' => 10,
                'services' => [
                    ['name' => 'MBBS Doctor Home Visit', 'pricing_model' => 'fixed', 'duration_min' => 30, 'base_price' => 599],
                    ['name' => 'Online General Physician Consult', 'pricing_model' => 'fixed', 'duration_min' => 20, 'base_price' => 299],
                ],
            ],
            [
                'slug' => 'nurse',
                'name' => 'Nurse',
                'icon' => 'heart-pulse',
                'requires_license' => false,
                'sort_order' => 11,
                'services' => [
                    ['name' => 'Home Injection & IV Drip Care', 'pricing_model' => 'fixed', 'duration_min' => 30, 'base_price' => 399],
                    ['name' => 'Post-Surgery Elderly Care Shift', 'pricing_model' => 'hourly', 'duration_min' => 240, 'base_price' => 1199],
                ],
            ],
            [
                'slug' => 'engineers-consultants',
                'name' => 'Engineer',
                'icon' => 'compass',
                'requires_license' => true,
                'sort_order' => 12,
                'services' => [
                    ['name' => 'Structural & Civil Site Inspection', 'pricing_model' => 'fixed', 'duration_min' => 90, 'base_price' => 1499],
                    ['name' => 'Home Solar & Load Audit', 'pricing_model' => 'quote', 'duration_min' => 60, 'base_price' => 999],
                ],
            ],
            [
                'slug' => 'labour-helpers',
                'name' => 'Labour/Helper',
                'icon' => 'users',
                'requires_license' => false,
                'sort_order' => 13,
                'services' => [
                    ['name' => 'House Shifting & Loading Helper', 'pricing_model' => 'hourly', 'duration_min' => 120, 'base_price' => 499],
                    ['name' => 'Garden & Debris Clearing Helper', 'pricing_model' => 'fixed', 'duration_min' => 90, 'base_price' => 399],
                ],
            ],
            [
                'slug' => 'driver',
                'name' => 'Driver',
                'icon' => 'car',
                'requires_license' => false,
                'sort_order' => 14,
                'services' => [
                    ['name' => 'City Chauffeur (4 Hours)', 'pricing_model' => 'fixed', 'duration_min' => 240, 'base_price' => 599],
                    ['name' => 'Outstation Full-Day Driver', 'pricing_model' => 'fixed', 'duration_min' => 720, 'base_price' => 1299],
                ],
            ],
        ];

        foreach ($catalog as $catData) {
            $category = Category::updateOrCreate(
                ['slug' => $catData['slug']],
                [
                    'name' => $catData['name'],
                    'icon' => $catData['icon'],
                    'icon_key' => $catData['icon'],
                    'requires_license' => $catData['requires_license'],
                    'sort_order' => $catData['sort_order'],
                    'is_active' => true,
                ]
            );

            foreach ($catData['services'] as $svcData) {
                Service::updateOrCreate(
                    ['name' => $svcData['name'], 'category_id' => $category->id],
                    [
                        'pricing_model' => $svcData['pricing_model'],
                        'mode' => 'at_customer',
                        'duration_min' => $svcData['duration_min'],
                        'base_price' => $svcData['base_price'],
                        'icon_key' => $catData['icon'],
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}

