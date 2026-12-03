<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Enums\Role;
use App\Support\Enums\UserStatus;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = $this->user('Sujit Banerjee', 'admin@rannabari.test', '9830000001', Role::Admin);

        $customers = [
            ['Ayesha Rahman', 'ayesha@example.com', '9830012345', 'No beef; loves fish.'],
            ['Sourav Das', 'sourav@example.com', '9830023456', 'Prefers less spicy food.'],
            ['Priyanka Ghosh', 'priyanka@example.com', '9830034567', 'Vegetarian on Tuesdays and Thursdays.'],
            ['Rittika Sen', 'rittika@example.com', '9830045678', 'Loves Bengali sweets.'],
            ['Imran Hossain', 'imran@example.com', '9830056789', 'High-protein meals preferred.'],
        ];

        foreach ($customers as [$name, $email, $phone, $diet]) {
            $user = $this->user($name, $email, $phone, Role::Customer);
            $user->customerProfile()->updateOrCreate([], [
                'dietary_preferences' => $diet,
                'notes' => 'Please call before leaving the parcel at the gate.',
            ]);
        }

        $cooks = [
            [
                'name' => 'Anjali Ghosh',
                'email' => 'anjali@example.com',
                'phone' => '9830067890',
                'kitchen_name' => "Maa'r Rannaghar",
                'tagline' => 'Everyday Bengali food, cooked the way maa makes it.',
                'bio' => 'I have been cooking for my family for 22 years. My kitchen specialises in shorshe ilish, kosha mangsho and simple niramish thalis.',
                'cuisine' => 'Bengali home-style',
                'lat' => 22.5750,
                'lng' => 88.3680,
                'address' => 'BA-42, Salt Lake Sector 1, Kolkata 700064',
                'radius' => 6.5,
                'capacity' => 35,
                'commission' => 15,
                'verified' => true,
            ],
            [
                'name' => 'Sharmila Debnath',
                'email' => 'sharmila@example.com',
                'phone' => '9830078901',
                'kitchen_name' => 'Thakur Bari Ranna',
                'tagline' => 'Old-family recipes from a north Kolkata kitchen.',
                'bio' => 'Our family has cooked for Durga Puja for four generations. Expect honest spices, mustard oil and no shortcuts.',
                'cuisine' => 'North Kolkata Bengali',
                'lat' => 22.6010,
                'lng' => 88.3720,
                'address' => '18/2 Shyambazar Street, Kolkata 700004',
                'radius' => 6,
                'capacity' => 28,
                'commission' => 14,
                'verified' => true,
            ],
            [
                'name' => 'Rukmini Halder',
                'email' => 'rukmini@example.com',
                'phone' => '9830089012',
                'kitchen_name' => "Dida'r Biryani Ghar",
                'tagline' => 'Kolkata biryani and Sunday mutton, cooked in small batches.',
                'bio' => 'Dida taught me to layer rice and meat with patience. We cook only 25 portions a day so nothing sits around.',
                'cuisine' => 'Bengali & Mughlai',
                'lat' => 22.5180,
                'lng' => 88.3660,
                'address' => '8H Gariahat Road, Kolkata 700019',
                'radius' => 5.5,
                'capacity' => 25,
                'commission' => 16,
                'verified' => true,
            ],
            [
                'name' => 'Madhabi Pal',
                'email' => 'madhabi@example.com',
                'phone' => '9830090123',
                'kitchen_name' => 'Ranna Ghor',
                'tagline' => 'Fresh tiffin for students and working folks.',
                'bio' => 'A small Behala kitchen preparing simple, affordable lunch boxes. Waiting for platform verification.',
                'cuisine' => 'Bengali home-style',
                'lat' => 22.4980,
                'lng' => 88.3100,
                'address' => '27 James Long Sarani, Behala, Kolkata 700034',
                'radius' => 5,
                'capacity' => 20,
                'commission' => 15,
                'verified' => false,
            ],
        ];

        foreach ($cooks as $cook) {
            $user = $this->user($cook['name'], $cook['email'], $cook['phone'], Role::Cook);
            $user->cookProfile()->updateOrCreate([], [
                'kitchen_name' => $cook['kitchen_name'],
                'tagline' => $cook['tagline'],
                'bio' => $cook['bio'],
                'cuisine_type' => $cook['cuisine'],
                'rating_avg' => 0,
                'rating_count' => 0,
                'service_radius_km' => $cook['radius'],
                'latitude' => $cook['lat'],
                'longitude' => $cook['lng'],
                'address' => $cook['address'],
                'is_verified' => $cook['verified'],
                'is_available' => true,
                'capacity_per_day' => $cook['capacity'],
                'commission_rate' => $cook['commission'],
            ]);
        }

        $restaurants = [
            [
                'name' => 'Arindam Chatterjee',
                'email' => 'sonartori@example.com',
                'phone' => '9830011223',
                'restaurant' => 'Sonar Tori Thali House',
                'description' => 'A neighbourhood thali house serving a different Bengali spread every day.',
                'cuisine' => 'Bengali thali',
                'lat' => 22.5720,
                'lng' => 88.4310,
                'address' => 'Sector 5, Salt Lake, Kolkata 700091',
                'radius' => 10,
                'verified' => true,
                'open' => '10:30',
                'close' => '22:30',
                'commission' => 12,
            ],
            [
                'name' => 'Debasish Roy',
                'email' => 'kosha@example.com',
                'phone' => '9830022334',
                'restaurant' => 'Kosha Mangsho Kitchen',
                'description' => 'Slow-cooked meat, biryani and Bengali comfort food from New Town.',
                'cuisine' => 'Bengali & Mughlai',
                'lat' => 22.5850,
                'lng' => 88.4600,
                'address' => 'Action Area II, New Town, Kolkata 700161',
                'radius' => 12,
                'verified' => true,
                'open' => '11:00',
                'close' => '23:00',
                'commission' => 13,
            ],
        ];

        foreach ($restaurants as $restaurant) {
            $user = $this->user($restaurant['name'], $restaurant['email'], $restaurant['phone'], Role::Restaurant);
            $user->restaurantProfile()->updateOrCreate([], [
                'name' => $restaurant['restaurant'],
                'description' => $restaurant['description'],
                'cuisine' => $restaurant['cuisine'],
                'address' => $restaurant['address'],
                'latitude' => $restaurant['lat'],
                'longitude' => $restaurant['lng'],
                'rating_avg' => 0,
                'rating_count' => 0,
                'service_radius_km' => $restaurant['radius'],
                'is_verified' => $restaurant['verified'],
                'is_open' => true,
                'opening_time' => $restaurant['open'],
                'closing_time' => $restaurant['close'],
                'commission_rate' => $restaurant['commission'],
            ]);
        }

        $partners = [
            ['Bikash Mondal', 'bikash@example.com', '9830033445', 'bike', 'WB 02 AB 1234', 22.5726, 88.3639, 4.8, 212],
            ['Rahul Naskar', 'rahul@example.com', '9830044556', 'bike', 'WB 06 CD 5678', 22.5400, 88.3700, 4.6, 148],
            ['Tanmoy Sardar', 'tanmoy@example.com', '9830055667', 'scooter', 'WB 24 EF 9012', 22.6000, 88.3700, 4.7, 96],
        ];

        foreach ($partners as [$name, $email, $phone, $vehicle, $number, $lat, $lng, $rating, $deliveries]) {
            $user = $this->user($name, $email, $phone, Role::Delivery);
            $user->deliveryProfile()->updateOrCreate([], [
                'vehicle_type' => $vehicle,
                'vehicle_number' => $number,
                'is_available' => true,
                'current_latitude' => $lat,
                'current_longitude' => $lng,
                'rating_avg' => $rating,
                'rating_count' => $deliveries,
                'total_deliveries' => $deliveries,
            ]);
        }

        $addresses = [
            'ayesha@example.com' => ['Home', 'Flat 3B, Lake View Apartments', 'Salt Lake Sector 2', '700091', 22.5726, 88.3639],
            'sourav@example.com' => ['Home', '12/1 Ballygunge Place', 'Ballygunge', '700019', 22.5244, 88.3656],
            'priyanka@example.com' => ['Home', '45A Shyambazar Street', 'Shyambazar', '700004', 22.6004, 88.3745],
            'rittika@example.com' => ['Home', '8H Gariahat Road', 'Gariahat', '700019', 22.5190, 88.3670],
            'imran@example.com' => ['Home', '23 Park Circus Lane', 'Park Circus', '700017', 22.5400, 88.3700],
        ];

        foreach ($addresses as $email => [$label, $line, $area, $pincode, $lat, $lng]) {
            $user = User::where('email', $email)->firstOrFail();
            $address = $user->addresses()->updateOrCreate(
                ['label' => $label],
                [
                    'recipient_name' => $user->name,
                    'phone' => $user->phone,
                    'address_line' => $line,
                    'area' => $area,
                    'city' => 'Kolkata',
                    'state' => 'West Bengal',
                    'pincode' => $pincode,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'is_default' => true,
                ],
            );

            $user->customerProfile?->update(['default_address_id' => $address->id]);
        }

        // Keep the admin available for the final summary line.
        unset($admin);
    }

    private function user(string $name, string $email, string $phone, Role $role): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'phone' => $phone,
                'password' => 'password',
                'role' => $role,
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
            ],
        );
    }
}
