<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\OpeningHour;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Eigenaresse',
            'email' => 'owner@yamiesta.nl',
            'password' => 'password',
            'role' => 'owner',
        ]);

        User::factory()->create([
            'name' => 'Keukenmedewerker',
            'email' => 'keuken@yamiesta.nl',
            'password' => 'password',
            'role' => 'kitchen',
        ]);

        User::factory()->create([
            'name' => 'Bezorger',
            'email' => 'bezorger@yamiesta.nl',
            'password' => 'password',
            'role' => 'delivery',
        ]);

        User::factory()->create([
            'name' => 'Sara',
            'email' => 'sara@example.com',
            'password' => 'password',
            'role' => 'customer',
        ]);

        $pasta = MenuCategory::create(['name' => 'Pasta']);
        $drinks = MenuCategory::create(['name' => 'Drinken']);
        $burgers = MenuCategory::create(['name' => 'Burgers']);

        MenuItem::create([
            'menu_category_id' => $pasta->id,
            'name' => 'Pasta Carbonara',
            'description' => 'Spaghetti, room, pecorino en pancetta.',
            'price' => 12.50,
            'is_available' => true,
        ]);

        MenuItem::create([
            'menu_category_id' => $pasta->id,
            'name' => 'Pasta Pesto',
            'description' => 'Pasta met verse basilicumpesto.',
            'price' => 11.50,
            'is_available' => true,
        ]);

        MenuItem::create([
            'menu_category_id' => $drinks->id,
            'name' => 'Cola',
            'description' => '33 cl.',
            'price' => 3.25,
            'is_available' => true,
        ]);

        $cheeseburger = MenuItem::create([
            'menu_category_id' => $burgers->id,
            'name' => 'Cheeseburger',
            'description' => 'Broodje, burger, kaas en tomaat.',
            'price' => 10.50,
            'is_available' => true,
        ]);

        $bread = Ingredient::create(['name' => 'Broodje', 'stock' => 40, 'low_stock_threshold' => 5]);
        $burger = Ingredient::create(['name' => 'Burger', 'stock' => 30, 'low_stock_threshold' => 5]);
        $cheese = Ingredient::create(['name' => 'Kaas', 'stock' => 50, 'low_stock_threshold' => 10]);
        $tomato = Ingredient::create(['name' => 'Tomaat', 'stock' => 60, 'low_stock_threshold' => 10]);

        $cheeseburger->ingredients()->attach([
            $bread->id => ['quantity' => 1, 'out_of_stock_behavior' => 'whole_dish'],
            $burger->id => ['quantity' => 1, 'out_of_stock_behavior' => 'whole_dish'],
            $cheese->id => ['quantity' => 1, 'out_of_stock_behavior' => 'ingredient_only'],
            $tomato->id => ['quantity' => 2, 'out_of_stock_behavior' => 'ingredient_only'],
        ]);

        foreach (range(0, 6) as $dayOfWeek) {
            OpeningHour::create([
                'day_of_week' => $dayOfWeek,
                'is_open' => true,
                'opens_at' => '16:00',
                'closes_at' => '22:00',
            ]);
        }
    }
}
