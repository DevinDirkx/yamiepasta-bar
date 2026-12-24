<?php

use App\Models\Holiday;
use App\Models\OpeningHour;
use App\Models\SpecialOpeningHour;
use App\Models\User;
use App\Services\OpeningStatusService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\travelTo;

uses(RefreshDatabase::class);

function seedEveryDayHours(): void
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

it('shows open at 21:30 and closed at 22:15', function () {
    seedEveryDayHours();

    $service = app(OpeningStatusService::class);

    expect($service->statusAt(now()->setDate(2026, 12, 24)->setTime(21, 30))['label'])
        ->toBe('Nu open tot 22:00');

    expect($service->statusAt(now()->setDate(2026, 12, 24)->setTime(22, 15))['label'])
        ->toContain('Gesloten');
});

it('uses a special date only on that date', function () {
    seedEveryDayHours();

    SpecialOpeningHour::create([
        'date' => '2026-12-31',
        'is_open' => true,
        'opens_at' => '16:00',
        'closes_at' => '20:00',
        'reason' => 'Oudejaarsavond',
    ]);

    $service = app(OpeningStatusService::class);

    expect($service->statusAt(now()->setDate(2026, 12, 31)->setTime(19, 30))['label'])
        ->toBe('Nu open tot 20:00');

    expect($service->statusAt(now()->setDate(2027, 1, 1)->setTime(17, 30))['label'])
        ->toBe('Nu open tot 22:00');
});

it('supports opening past midnight', function () {
    OpeningHour::create([
        'day_of_week' => 5,
        'is_open' => true,
        'opens_at' => '16:00',
        'closes_at' => '02:00',
    ]);

    $service = app(OpeningStatusService::class);

    expect($service->statusAt(now()->setDate(2026, 12, 25)->setTime(1, 30))['label'])
        ->toBe('Nu open tot 02:00');

    expect($service->statusAt(now()->setDate(2026, 12, 25)->setTime(3, 0))['label'])
        ->toContain('Gesloten');
});

it('uses a closed holiday instead of normal hours', function () {
    seedEveryDayHours();

    Holiday::create([
        'date' => '2026-12-25',
        'name' => 'Eerste Kerstdag',
        'is_open' => false,
    ]);

    $status = app(OpeningStatusService::class)
        ->statusAt(now()->setDate(2026, 12, 25)->setTime(18, 0));

    expect($status['is_open'])->toBeFalse()
        ->and($status['label'])->toContain('Gesloten');
});

it('blocks checkout outside opening hours', function () {
    travelTo(Carbon::create(2026, 12, 24, 23, 0, 0));
    seedEveryDayHours();

    $customer = User::factory()->create(['role' => 'customer']);

    actingAs($customer)
        ->withSession([
            'cart' => [
                1 => [
                    'menu_item_id' => 1,
                    'name' => 'Pasta Carbonara',
                    'price' => 12.50,
                    'quantity' => 1,
                ],
            ],
        ])
        ->get('/checkout')
        ->assertRedirect('/');
});

it('lets the owner sync holidays from Nager', function () {
    Http::fake([
        'https://nagerholidays.com/api/v4/Holidays/NL/*' => Http::sequence()
            ->push([['date' => '2026-12-25', 'name' => 'Eerste Kerstdag']])
            ->push([['date' => '2027-12-25', 'name' => 'Eerste Kerstdag']]),
    ]);

    $owner = User::factory()->create(['role' => 'owner']);

    actingAs($owner)
        ->post('/owner/opening-hours/holidays/sync')
        ->assertRedirect('/owner/opening-hours');

    assertDatabaseHas('holidays', [
        'date' => '2026-12-25 00:00:00',
        'name' => 'Eerste Kerstdag',
    ]);
});
