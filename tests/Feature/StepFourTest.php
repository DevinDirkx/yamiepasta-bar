<?php

use App\Models\Ingredient;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

uses(RefreshDatabase::class);

function makeStockMenuItem(array $ingredients): MenuItem
{
    $category = MenuCategory::create(['name' => 'Burgers']);
    $menuItem = MenuItem::create([
        'menu_category_id' => $category->id,
        'name' => 'Cheeseburger',
        'price' => 10.50,
        'is_available' => true,
    ]);

    foreach ($ingredients as $ingredientData) {
        $ingredient = Ingredient::create([
            'name' => $ingredientData['name'],
            'stock' => $ingredientData['stock'],
            'low_stock_threshold' => 5,
        ]);

        $menuItem->ingredients()->attach($ingredient->id, [
            'quantity' => $ingredientData['quantity'],
            'out_of_stock_behavior' => $ingredientData['behavior'],
        ]);
    }

    return $menuItem->fresh('ingredients');
}

it('marks the whole dish unavailable when a whole dish ingredient is empty', function () {
    $menuItem = makeStockMenuItem([
        ['name' => 'Burger', 'stock' => 0, 'quantity' => 1, 'behavior' => 'whole_dish'],
    ]);

    $status = $menuItem->stockStatus();

    expect($status['available'])->toBeFalse()
        ->and($status['missing_ingredients'])->toBe([]);
});

it('shows only a missing ingredient when ingredient only behavior is chosen', function () {
    $menuItem = makeStockMenuItem([
        ['name' => 'Tomaat', 'stock' => 0, 'quantity' => 2, 'behavior' => 'ingredient_only'],
    ]);

    $status = $menuItem->stockStatus();

    expect($status['available'])->toBeTrue()
        ->and($status['missing_ingredients'])->toContain('Tomaat');
});

it('adds a new ingredient through Open Food Facts lookup', function () {
    Http::fake([
        'https://world.openfoodfacts.org/api/v2/product/*' => Http::response([
            'status' => 1,
            'product' => ['product_name' => 'Tomatenketchup'],
        ]),
    ]);

    $owner = User::factory()->create(['role' => 'owner']);

    actingAs($owner)
        ->post('/owner/inventory/barcode', ['barcode' => '8718901234567'])
        ->assertRedirect()
        ->assertSessionHas('barcode_lookup_name', 'Tomatenketchup');
});

it('adds a delivery to ingredient stock', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $ingredient = Ingredient::create([
        'name' => 'Broodje',
        'stock' => 40,
        'low_stock_threshold' => 5,
    ]);

    actingAs($owner)
        ->post("/owner/inventory/{$ingredient->id}/stock", ['amount' => 6])
        ->assertRedirect('/owner/inventory');

    expect((float) $ingredient->fresh()->stock)->toBe(46.0);
    assertDatabaseHas('stock_movements', [
        'ingredient_id' => $ingredient->id,
        'change' => 6,
        'reason' => 'Nieuwe levering',
    ]);
});

it('deducts ingredients once when an order is delivered', function () {
    $customer = User::factory()->create(['role' => 'customer']);
    $delivery = User::factory()->create(['role' => 'delivery']);
    $menuItem = makeStockMenuItem([
        ['name' => 'Broodje', 'stock' => 40, 'quantity' => 1, 'behavior' => 'whole_dish'],
        ['name' => 'Burger', 'stock' => 30, 'quantity' => 1, 'behavior' => 'whole_dish'],
        ['name' => 'Tomaat', 'stock' => 60, 'quantity' => 2, 'behavior' => 'ingredient_only'],
    ]);

    $order = Order::create([
        'user_id' => $customer->id,
        'postcode' => '1012JS',
        'house_number' => '1',
        'street' => 'Dam',
        'city' => 'Amsterdam',
        'latitude' => 52.3700,
        'longitude' => 4.9000,
        'distance_km' => 4.2,
        'delivery_fee' => 3.50,
        'subtotal' => 21.00,
        'total' => 24.50,
        'status' => 'on_way',
    ]);

    $order->items()->create([
        'menu_item_id' => $menuItem->id,
        'name' => 'Cheeseburger',
        'price' => 10.50,
        'quantity' => 2,
        'line_total' => 21.00,
    ]);

    actingAs($delivery)
        ->put("/delivery/orders/{$order->id}", ['status' => 'delivered'])
        ->assertRedirect('/delivery/orders');

    actingAs($delivery)
        ->put("/delivery/orders/{$order->id}", ['status' => 'delivered'])
        ->assertRedirect('/delivery/orders');

    expect((float) Ingredient::where('name', 'Broodje')->first()->stock)->toBe(38.0)
        ->and((float) Ingredient::where('name', 'Burger')->first()->stock)->toBe(28.0)
        ->and((float) Ingredient::where('name', 'Tomaat')->first()->stock)->toBe(56.0);

    assertDatabaseCount('stock_movements', 3);
});
