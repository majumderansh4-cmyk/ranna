<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\FoodCategory;
use App\Models\FoodItem;
use App\Models\SubscriptionPlan;
use App\Support\Enums\FoodType;
use App\Support\Enums\MealPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FoodCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Bengali Thali', 'name_bn' => 'বাঙালি থালা', 'icon' => '🍛', 'sort_order' => 1, 'description' => 'Complete home-style plates with rice, dal, veg and a protein.'],
            ['name' => 'Rice & Biryani', 'name_bn' => 'ভাত ও বিরিয়ানি', 'icon' => '🍚', 'sort_order' => 2, 'description' => 'Fragrant pulao, daily rice and slow-cooked biryani.'],
            ['name' => 'Fish & Prawn', 'name_bn' => 'মাছ ও চিংড়ি', 'icon' => '🐟', 'sort_order' => 3, 'description' => 'River fish and prawn classics from Bengali kitchens.'],
            ['name' => 'Chicken & Mutton', 'name_bn' => 'মাংস', 'icon' => '🍗', 'sort_order' => 4, 'description' => 'Kosha, rezala and Sunday mutton specials.'],
            ['name' => 'Vegetarian', 'name_bn' => 'নিরামিষ', 'icon' => '🥬', 'sort_order' => 5, 'description' => 'Everyday niramish dishes cooked without onion or garlic.'],
            ['name' => 'Breakfast', 'name_bn' => 'জলখাবার', 'icon' => '🥟', 'sort_order' => 6, 'description' => 'Luchi, kochuri and street-style morning favourites.'],
            ['name' => 'Sweets', 'name_bn' => 'মিষ্টি', 'icon' => '🍮', 'sort_order' => 7, 'description' => 'Mishti doi, sandesh and rosogolla to finish the meal.'],
            ['name' => 'Drinks', 'name_bn' => 'পানীয়', 'icon' => '☕', 'sort_order' => 8, 'description' => 'Chai, lassi and seasonal coolers.'],
        ];

        $categoryModels = [];

        foreach ($categories as $category) {
            $categoryModels[$category['name']] = FoodCategory::updateOrCreate(
                ['slug' => Str::slug($category['name'])],
                $category + ['is_active' => true],
            );
        }

        $items = [
            // Bengali thali
            ['Bengali Thali', 'বাঙালি থালা', 'Bengali Thali', FoodType::NonVeg, 'Rice, dal, seasonal veg, fish curry, chutney and mishti doi.'],
            ['Niramish Thali', 'নিরামিষ থালা', 'Bengali Thali', FoodType::Veg, 'Rice, cholar dal, aloo posto, begun bhaja, chutney and sandesh.'],
            ['Sunday Special Thali', 'রবিবারের থালা', 'Bengali Thali', FoodType::NonVeg, 'Basanti pulao, kosha mangsho, aloo dum, chutney and rosogolla.'],
            // Rice
            ['Basanti Pulao', 'বাসন্তী পোলাও', 'Rice & Biryani', FoodType::Veg, 'Sweet saffron-tinted pulao with raisins and cashews.'],
            ['Veg Pulao', 'সবজি পোলাও', 'Rice & Biryani', FoodType::Veg, 'Fragrant gobindobhog rice with seasonal vegetables.'],
            ['Mutton Biryani', 'মটন বিরিয়ানি', 'Rice & Biryani', FoodType::NonVeg, 'Kolkata-style biryani with potato, tender mutton and an egg.'],
            ['Chicken Biryani', 'চিকেন বিরিয়ানি', 'Rice & Biryani', FoodType::NonVeg, 'Long-grain rice layered with marinated chicken and whole spices.'],
            ['Steamed Rice', 'সাদা ভাত', 'Rice & Biryani', FoodType::Veg, 'A generous portion of gobindobhog steamed rice.'],
            // Fish
            ['Shorshe Ilish', 'সর্ষে ইলিশ', 'Fish & Prawn', FoodType::NonVeg, 'Hilsa simmered in a sharp mustard gravy.'],
            ['Doi Katla', 'দই কাতলা', 'Fish & Prawn', FoodType::NonVeg, 'Katla fish in a silky yoghurt and cashew curry.'],
            ['Chingri Malai Curry', 'চিংড়ি মালাইকারি', 'Fish & Prawn', FoodType::NonVeg, 'Prawns cooked in coconut milk with a gentle spice finish.'],
            ['Fish Kalia', 'মাছের কালিয়া', 'Fish & Prawn', FoodType::NonVeg, 'Daily rohu curry with ginger, tomato and mustard oil.'],
            // Meat
            ['Kosha Mangsho', 'কষা মাংস', 'Chicken & Mutton', FoodType::NonVeg, 'Slow-cooked mutton in a dark, deeply spiced gravy.'],
            ['Chicken Kosha', 'চিকেন কষা', 'Chicken & Mutton', FoodType::NonVeg, 'Home-style chicken braised with onion and garam masala.'],
            ['Mutton Curry', 'মটন কারি', 'Chicken & Mutton', FoodType::NonVeg, 'Sunday-style mutton curry with potatoes.'],
            ['Chicken Rezala', 'চিকেন রেজালা', 'Chicken & Mutton', FoodType::NonVeg, 'Creamy chicken rezala with green chilli and kewra.'],
            // Vegetarian
            ['Aloo Posto', 'আলু পোস্ত', 'Vegetarian', FoodType::Veg, 'Potatoes cooked with ground poppy seeds and green chilli.'],
            ['Cholar Dal', 'ছোলার ডাল', 'Vegetarian', FoodType::Veg, 'Bengal gram dal with coconut, raisins and ghee.'],
            ['Begun Bhaja', 'বেগুন ভাজা', 'Vegetarian', FoodType::Veg, 'Thick aubergine slices shallow-fried in mustard oil.'],
            ['Aloo Dum', 'আলু দম', 'Vegetarian', FoodType::Veg, 'Baby potatoes in a rich, slow-cooked tomato gravy.'],
            ['Shukto', 'শুক্তো', 'Vegetarian', FoodType::Veg, 'Bitter-sweet vegetable stew with poppy seed and milk.'],
            // Breakfast
            ['Luchi', 'লুচি', 'Breakfast', FoodType::Veg, 'Four fluffy maida luchis fried to order.'],
            ['Kochuri', 'কচুরি', 'Breakfast', FoodType::Veg, 'Two dal-stuffed kochuris with aloo dum.'],
            ['Ghugni', 'ঘুগনি', 'Breakfast', FoodType::Veg, 'Yellow pea curry with coconut, lemon and coriander.'],
            ['Radhaballabhi', 'রাধাবল্লভী', 'Breakfast', FoodType::Veg, 'Stuffed lentil puris served with aloo dum.'],
            ['Jhalmuri', 'ঝালমুড়ি', 'Breakfast', FoodType::Veg, 'Puffed rice tossed with mustard oil, chanachur and lemon.'],
            // Sweets
            ['Bhapa Doi', 'ভাপা দই', 'Sweets', FoodType::Veg, 'Steamed sweet yoghurt with a caramelised top.'],
            ['Mishti Doi', 'মিষ্টি দই', 'Sweets', FoodType::Veg, 'Traditional caramelised sweet yoghurt in an earthen pot.'],
            ['Rosogolla', 'রসগোল্লা', 'Sweets', FoodType::Veg, 'Two soft chenna balls in light sugar syrup.'],
            ['Sandesh', 'সন্দেশ', 'Sweets', FoodType::Veg, 'Fresh chhena sandesh with a hint of cardamom.'],
            // Drinks
            ['Masala Chai', 'মসলা চা', 'Drinks', FoodType::Veg, 'Strong tea brewed with ginger, cardamom and milk.'],
            ['Aam Panna', 'আম পন্না', 'Drinks', FoodType::Veg, 'Tangy raw mango cooler with roasted cumin.'],
            ['Lassi', 'লাস্যি', 'Drinks', FoodType::Veg, 'Thick sweet yoghurt lassi, served chilled.'],
        ];

        foreach ($items as [$name, $nameBn, $category, $type, $description]) {
            FoodItem::updateOrCreate(
                ['name' => $name],
                [
                    'food_category_id' => $categoryModels[$category]->id,
                    'name_bn' => $nameBn,
                    'description' => $description,
                    'food_type' => $type,
                    'is_active' => true,
                ],
            );
        }

        $plans = [
            ['name' => 'Daily Bengali Lunch', 'meal_period' => MealPeriod::Lunch, 'duration_days' => 30, 'meals_per_week' => 6, 'price' => 85, 'description' => 'A fresh home-style lunch, Monday to Saturday, delivered to your door.'],
            ['name' => 'Daily Bengali Dinner', 'meal_period' => MealPeriod::Dinner, 'duration_days' => 30, 'meals_per_week' => 6, 'price' => 95, 'description' => 'A lighter dinner thali with fish or chicken, dal and seasonal veg.'],
            ['name' => 'Breakfast Club', 'meal_period' => MealPeriod::Breakfast, 'duration_days' => 30, 'meals_per_week' => 7, 'price' => 55, 'description' => 'Luchi, kochuri, ghugni and chai delivered before 8:30 AM.'],
            ['name' => 'Two-Week Lunch Trial', 'meal_period' => MealPeriod::Lunch, 'duration_days' => 14, 'meals_per_week' => 6, 'price' => 90, 'description' => 'Try a fortnight of daily lunches before committing to a month.'],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::updateOrCreate(
                ['name' => $plan['name']],
                $plan + ['is_active' => true],
            );
        }

        $faqs = [
            'Orders & delivery' => [
                ['How far do you deliver?', 'Each kitchen sets its own service radius, usually 5–8 km from its location. Enter your address on the browse page and we only show kitchens that can reach you.'],
                ['Can I order from two kitchens at once?', 'One order can only contain food from a single kitchen. You can place a second order for another kitchen, and each will have its own delivery tracking.'],
                ['How do I track my delivery?', 'Open the order page and watch the live map. When the delivery partner shares location you will see the bike move; the page also refreshes every 20 seconds as a fallback.'],
                ['What if my order is late?', 'Open a support ticket from the order page. We flag late orders for the kitchen and delivery partner and keep you updated in the ticket thread.'],
            ],
            'Payments & refunds' => [
                ['Which payment methods do you accept?', 'Cash on delivery and UPI. For UPI, pay to the displayed UPI ID and submit the transaction reference; our team verifies it manually.'],
                ['When is a UPI payment verified?', 'Usually within a few minutes during support hours. The order page shows the payment status, and you will get a notification once it is marked paid.'],
                ['How do refunds work?', 'Refunds are issued to the original payment method. Cash refunds are recorded by support. Every refund is posted as a compensating ledger entry so the accounts stay auditable.'],
            ],
            'Subscriptions' => [
                ['Can I pause my tiffin subscription?', 'Yes. Pause from the subscriptions page and choose the dates you will be away. Those meals are marked paused and no charge is raised for them.'],
                ['Can I skip a single meal?', 'Yes, any upcoming scheduled meal can be skipped from the subscription page before the kitchen starts preparing it.'],
                ['What happens when my cook takes leave?', 'We approve the leave and assign a verified replacement cook for the affected meals, so your tiffin keeps arriving.'],
            ],
            'Cooks & kitchens' => [
                ['How are kitchens verified?', 'Our team checks identity, kitchen hygiene and food handling before a kitchen goes live. Verified kitchens carry a green badge.'],
                ['How do I join as a home cook?', 'Register as a Home Cook, complete your kitchen profile and service radius, then wait for verification. Once approved you can publish daily menus.'],
                ['Are the dishes really home-style?', 'Every cook sets their own menu and cooks in small batches. Ratings and reviews come only from customers who actually received a delivered order.'],
            ],
        ];

        $faqSort = 0;

        foreach ($faqs as $categoryName => $questions) {
            $category = FaqCategory::updateOrCreate(
                ['slug' => Str::slug($categoryName)],
                ['name' => $categoryName, 'sort_order' => $faqSort++],
            );

            foreach ($questions as $index => [$question, $answer]) {
                Faq::updateOrCreate(
                    ['faq_category_id' => $category->id, 'question' => $question],
                    ['answer' => $answer, 'is_active' => true, 'sort_order' => $index],
                );
            }
        }
    }
}
