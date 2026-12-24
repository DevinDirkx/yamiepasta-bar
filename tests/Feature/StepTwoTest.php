<?php

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\OpeningHour;
use App\Models\Order;
use App\Models\User;
use App\Services\OpeningStatusService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\post;
use function Pest\Laravel\put;
use function Pest\Laravel\travelTo;

uses(RefreshDatabase::class);

function seedStepTwoOpeningHours(): void
{
    foreach (range(0, 6) as $dayOfWeek) {
        OpeningHour::create([
            'day_of_week' => $dayOfWeek,
            'is_open' => true,
            'opens_at' => '16:00',
            'closes_at' => '22:00',
        ]);
    }
}

it('adds and updates items in the cart', function () {
    $customer = User::factory()->create(['role' => 'customer']);
    $category = MenuCategory::create(['name' => 'Pasta']);
    $item = MenuItem::create([
        'menu_category_id' => $category->id,
        'name' => 'Pasta Carbonara',
        'price' => 12.50,
        'is_available' => true,
    ]);

    actingAs($customer)
        ->post("/cart/add/{$item->id}")
        ->assertRedirect('/cart');

    put("/cart/{$item->id}", ['quantity' => 2])
        ->assertRedirect('/cart')
        ->assertSessionHas('cart');

    expect(session('cart')[$item->id]['quantity'])->toBe(2);
});

it('looks up a postcode and calculates a 4.2 kilometer delivery', function () {
    travelTo(Carbon::create(2026, 12, 24, 18, 0, 0));
    seedStepTwoOpeningHours();

    expect(app(OpeningStatusService::class)->statusAt()['is_open'])->toBeTrue();

    $customer = User::factory()->create(['role' => 'customer']);

    Http::fake([
        'https://api.pdok.nl/bzk/locatieserver/search/v3_1/free*' => Http::response([
            'response' => [
                'docs' => [[
                    'straatnaam' => 'Dam',
                    'woonplaatsnaam' => 'Amsterdam',
                    'centroide_ll' => 'POINT(4.9000 52.3700)',
                ]],
            ],
        ]),
        'https://router.project-osrm.org/route/v1/bike/*' => Http::response([
            'routes' => [['distance' => 4200]],
        ]),
    ]);

    actingAs($customer)
        ->post('/checkout/address', [
            'postcode' => '1012 JS',
            'house_number' => '1',
        ])
        ->assertRedirect('/checkout')
        ->assertSessionHas('checkout_address');

    post('/checkout/delivery')
        ->assertRedirect('/checkout')
        ->assertSessionHas('checkout_delivery', function (array $delivery) {
            return $delivery['distance_km'] === 4.2
                && $delivery['delivery_fee'] === 3.5
                && $delivery['deliverable'] === true;
        });
});

it('places an order with the current total', function () {
    travelTo(Carbon::create(2026, 12, 24, 18, 0, 0));
    seedStepTwoOpeningHours();

    Http::preventStrayRequests();

    $customer = User::factory()->create(['role' => 'customer']);
    $category = MenuCategory::create(['name' => 'Pasta']);
    $carbonara = MenuItem::create([
        'menu_category_id' => $category->id,
        'name' => 'Pasta Carbonara',
        'price' => 12.50,
        'is_available' => true,
    ]);
    $cola = MenuItem::create([
        'menu_category_id' => $category->id,
        'name' => 'Cola',
        'price' => 3.25,
        'is_available' => true,
    ]);

    Http::fake([
        'https://router.project-osrm.org/route/v1/bike/*' => Http::response([
            'routes' => [['distance' => 4200]],
        ]),
    ]);

    actingAs($customer)
        ->withSession([
            'cart' => [
                (string) $carbonara->id => [
                    'menu_item_id' => $carbonara->id,
                    'name' => 'Pasta Carbonara',
                    'price' => 12.50,
                    'quantity' => 2,
                ],
                (string) $cola->id => [
                    'menu_item_id' => $cola->id,
                    'name' => 'Cola',
                    'price' => 3.25,
                    'quantity' => 1,
                ],
            ],
            'checkout_address' => [
                'postcode' => '1012JS',
                'house_number' => '1',
                'street' => 'Dam',
                'city' => 'Amsterdam',
                'latitude' => 52.3700,
                'longitude' => 4.9000,
            ],
            'checkout_delivery' => [
                'distance_km' => 4.2,
                'delivery_fee' => 3.50,
                'deliverable' => true,
            ],
        ])
        ->post('/checkout')
        ->assertRedirect();

    assertDatabaseHas('orders', [
        'user_id' => $customer->id,
        'subtotal' => 28.25,
        'delivery_fee' => 3.50,
        'total' => 31.75,
        'status' => 'received',
    ]);
});

it('rejects an unavailable item while placing an order', function () {
    travelTo(Carbon::create(2026, 12, 24, 18, 0, 0));
    seedStepTwoOpeningHours();

    Http::fake([
        'https://router.project-osrm.org/route/v1/bike/*' => Http::response([
            'routes' => [['distance' => 2000]],
        ]),
    ]);

    $customer = User::factory()->create(['role' => 'customer']);
    $category = MenuCategory::create(['name' => 'Pasta']);
    $item = MenuItem::create([
        'menu_category_id' => $category->id,
        'name' => 'Pasta Carbonara',
        'price' => 12.50,
        'is_available' => false,
    ]);

    actingAs($customer)
        ->withSession([
            'cart' => [
                (string) $item->id => [
                    'menu_item_id' => $item->id,
                    'name' => 'Pasta Carbonara',
                    'price' => 12.50,
                    'quantity' => 1,
                ],
            ],
            'checkout_address' => [
                'postcode' => '1012JS',
                'house_number' => '1',
                'street' => 'Dam',
                'city' => 'Amsterdam',
                'latitude' => 52.3700,
                'longitude' => 4.9000,
            ],
            'checkout_delivery' => [
                'distance_km' => 2.0,
                'delivery_fee' => 2.50,
                'deliverable' => true,
            ],
        ])
        ->post('/checkout')
        ->assertRedirect('/cart')
        ->assertSessionHasErrors('cart');
});

it('moves an order through kitchen and delivery statuses', function () {
    $customer = User::factory()->create(['role' => 'customer']);
    $kitchen = User::factory()->create(['role' => 'kitchen']);
    $delivery = User::factory()->create(['role' => 'delivery']);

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
        'subtotal' => 12.50,
        'total' => 16.00,
        'status' => 'received',
    ]);

    actingAs($kitchen)
        ->put("/kitchen/orders/{$order->id}", ['status' => 'preparing'])
        ->assertRedirect('/kitchen/orders');

    actingAs($kitchen)
        ->put("/kitchen/orders/{$order->id}", ['status' => 'ready'])
        ->assertRedirect('/kitchen/orders');

    actingAs($delivery)
        ->put("/delivery/orders/{$order->id}", ['status' => 'on_way'])
        ->assertRedirect('/delivery/orders');

    actingAs($delivery)
        ->put("/delivery/orders/{$order->id}", ['status' => 'delivered'])
        ->assertRedirect('/delivery/orders');

    assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => 'delivered',
    ]);

    actingAs($customer)
        ->get("/orders/{$order->id}")
        ->assertOk()
        ->assertSee('Bezorgd');
});
