<?php

namespace Database\Seeders;

use App\Models\MenuCategory;
use App\Models\MenuItem;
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
    }
}
