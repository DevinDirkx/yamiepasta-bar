<?php

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

uses(RefreshDatabase::class);

it('shows the public menu', function () {
    $category = MenuCategory::create(['name' => 'Pasta']);
    MenuItem::create([
        'menu_category_id' => $category->id,
        'name' => 'Pasta Carbonara',
        'price' => 12.50,
        'is_available' => true,
    ]);

    get('/')
        ->assertOk()
        ->assertSee('Pasta Carbonara')
        ->assertSee('12,50');
});

it('does not let a customer open the owner menu', function () {
    $customer = User::factory()->create(['role' => 'customer']);

    actingAs($customer)
        ->get('/owner/menu')
        ->assertForbidden()
        ->assertSee('Hier mag je niet komen');
});

it('lets an owner change a menu item price', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $category = MenuCategory::create(['name' => 'Pasta']);
    $item = MenuItem::create([
        'menu_category_id' => $category->id,
        'name' => 'Pasta Carbonara',
        'price' => 12.50,
        'is_available' => true,
    ]);

    actingAs($owner)->put("/owner/menu/{$item->id}", [
        'name' => 'Pasta Carbonara',
        'description' => 'Test',
        'price' => 13.00,
        'is_available' => '1',
    ])
        ->assertRedirect('/owner/menu');

    expect((float) $item->fresh()->price)->toBe(13.0);
});

it('lets an owner create a hashed kitchen account', function () {
    $owner = User::factory()->create(['role' => 'owner']);

    actingAs($owner)->post('/owner/staff', [
        'name' => 'Keukenmedewerker',
        'email' => 'keuken@example.com',
        'password' => 'veilig-wachtwoord',
        'role' => 'kitchen',
    ])
        ->assertRedirect('/owner/menu');

    $staff = User::where('email', 'keuken@example.com')->first();

    expect($staff)->not->toBeNull()
        ->and($staff->role)->toBe('kitchen')
        ->and(password_get_info($staff->password)['algo'])->not->toBe(0);
});

it('keeps a login session after login', function () {
    $customer = User::factory()->create([
        'email' => 'sara@example.com',
        'password' => 'password',
        'role' => 'customer',
    ]);

    post('/login', [
        'email' => 'sara@example.com',
        'password' => 'password',
    ])
        ->assertRedirect('/dashboard');

    get('/dashboard')
        ->assertRedirect('/');

    assertAuthenticatedAs($customer);
});
