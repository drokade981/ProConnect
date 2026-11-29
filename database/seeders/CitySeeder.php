<?php

namespace Database\Seeders;

use App\Models\City;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    public function run(): void
    {
        $cities = [
            ['name' => 'Mumbai', 'state' => 'Maharashtra', 'eta_mins' => 38, 'sample_area' => 'Powai, Hiranandani Gardens, Mumbai 400076'],
            ['name' => 'Delhi NCR', 'state' => 'Delhi', 'eta_mins' => 42, 'sample_area' => 'Sector 29, Gurugram, Delhi NCR 122001'],
            ['name' => 'Bengaluru', 'state' => 'Karnataka', 'eta_mins' => 44, 'sample_area' => 'Indiranagar, 100 Feet Rd, Bengaluru 560038'],
            ['name' => 'Hyderabad', 'state' => 'Telangana', 'eta_mins' => 40, 'sample_area' => 'Jubilee Hills, Road No. 36, Hyderabad 500033'],
            ['name' => 'Ahmedabad', 'state' => 'Gujarat', 'eta_mins' => 35, 'sample_area' => 'Satellite, SG Highway, Ahmedabad 380015'],
            ['name' => 'Chennai', 'state' => 'Tamil Nadu', 'eta_mins' => 40, 'sample_area' => 'Adyar, LB Road, Chennai 600020'],
            ['name' => 'Kolkata', 'state' => 'West Bengal', 'eta_mins' => 42, 'sample_area' => 'Salt Lake Sector V, Kolkata 700091'],
            ['name' => 'Surat', 'state' => 'Gujarat', 'eta_mins' => 34, 'sample_area' => 'Vesu, VIP Road, Surat 395007'],
            ['name' => 'Pune', 'state' => 'Maharashtra', 'eta_mins' => 36, 'sample_area' => 'Koregaon Park, Lane 7, Pune 411001'],
            ['name' => 'Jaipur', 'state' => 'Rajasthan', 'eta_mins' => 35, 'sample_area' => 'C-Scheme, Ashok Marg, Jaipur 302001'],
            ['name' => 'Lucknow', 'state' => 'Uttar Pradesh', 'eta_mins' => 36, 'sample_area' => 'Gomti Nagar, Vibhuti Khand, Lucknow 226010'],
            ['name' => 'Kanpur', 'state' => 'Uttar Pradesh', 'eta_mins' => 38, 'sample_area' => 'Swaroop Nagar, Kanpur 208002'],
            ['name' => 'Nagpur', 'state' => 'Maharashtra', 'eta_mins' => 34, 'sample_area' => 'Dharampeth, Nagpur 440010'],
            ['name' => 'Indore', 'state' => 'Madhya Pradesh', 'eta_mins' => 32, 'sample_area' => 'Vijay Nagar, AB Road, Indore 452010'],
            ['name' => 'Thane', 'state' => 'Maharashtra', 'eta_mins' => 39, 'sample_area' => 'Ghodbunder Road, Thane West 400607'],
            ['name' => 'Bhopal', 'state' => 'Madhya Pradesh', 'eta_mins' => 34, 'sample_area' => 'Arera Colony, Bhopal 462016'],
            ['name' => 'Visakhapatnam', 'state' => 'Andhra Pradesh', 'eta_mins' => 36, 'sample_area' => 'MVP Colony, Visakhapatnam 530017'],
            ['name' => 'Patna', 'state' => 'Bihar', 'eta_mins' => 38, 'sample_area' => 'Boring Road, Patna 800001'],
            ['name' => 'Vadodara', 'state' => 'Gujarat', 'eta_mins' => 33, 'sample_area' => 'Alkapuri, RC Dutt Rd, Vadodara 390007'],
            ['name' => 'Ghaziabad', 'state' => 'Uttar Pradesh', 'eta_mins' => 40, 'sample_area' => 'Indirapuram, Ghaziabad 201014'],
            ['name' => 'Ludhiana', 'state' => 'Punjab', 'eta_mins' => 35, 'sample_area' => 'Sarabha Nagar, Ludhiana 141001'],
            ['name' => 'Agra', 'state' => 'Uttar Pradesh', 'eta_mins' => 36, 'sample_area' => 'Civil Lines, Agra 282002'],
            ['name' => 'Nashik', 'state' => 'Maharashtra', 'eta_mins' => 34, 'sample_area' => 'College Road, Nashik 422005'],
            ['name' => 'Faridabad', 'state' => 'Haryana', 'eta_mins' => 40, 'sample_area' => 'Sector 15, Faridabad 121007'],
            ['name' => 'Meerut', 'state' => 'Uttar Pradesh', 'eta_mins' => 36, 'sample_area' => 'Shastri Nagar, Meerut 250004'],
            ['name' => 'Rajkot', 'state' => 'Gujarat', 'eta_mins' => 32, 'sample_area' => 'Kalawad Road, Rajkot 360005'],
            ['name' => 'Varanasi', 'state' => 'Uttar Pradesh', 'eta_mins' => 36, 'sample_area' => 'Sigra, Varanasi 221010'],
            ['name' => 'Jabalpur', 'state' => 'Madhya Pradesh', 'eta_mins' => 32, 'sample_area' => 'Vijay Nagar, Jabalpur 482002'],
            ['name' => 'Coimbatore', 'state' => 'Tamil Nadu', 'eta_mins' => 35, 'sample_area' => 'RS Puram, Coimbatore 641002'],
            ['name' => 'Kochi', 'state' => 'Kerala', 'eta_mins' => 36, 'sample_area' => 'Edappally, Kochi 682024'],
        ];

        foreach ($cities as $city) {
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
    }
}

