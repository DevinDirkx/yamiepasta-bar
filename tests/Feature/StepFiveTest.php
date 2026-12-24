<?php

use App\Models\Order;
use App\Models\StaffAvailability;
use App\Models\User;
use App\Models\WorkShift;
use App\Services\RosterService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;
use function Pest\Laravel\travelTo;

uses(RefreshDatabase::class);

function createRosterOrder(User $customer, array $attributes = []): Order
{
    return Order::create(array_merge([
        'user_id' => $customer->id,
        'postcode' => '1012JS',
        'house_number' => '1',
        'street' => 'Dam',
        'city' => 'Amsterdam',
        'latitude' => 52.3700,
        'longitude' => 4.9000,
        'distance_km' => 2.0,
        'delivery_fee' => 2.50,
        'subtotal' => 10.00,
        'total' => 12.50,
        'status' => 'delivered',
    ], $attributes));
}

it('lets kitchen and delivery staff save next week availability', function () {
    travelTo(Carbon::create(2026, 12, 24, 12, 0, 0));
    $kitchen = User::factory()->create(['role' => 'kitchen']);
    $monday = app(RosterService::class)->nextWeekStart()->toDateString();

    actingAs($kitchen);

    get('/staff/availability')
        ->assertOk()
        ->assertSee('Beschikbaarheid');

    post('/staff/availability', [
        'availability' => [
            $monday => [
                'selected' => '1',
                'starts_at' => '16:00',
                'ends_at' => '22:00',
            ],
        ],
    ])->assertRedirect('/staff/availability');

    assertDatabaseHas('staff_availabilities', [
        'user_id' => $kitchen->id,
        'date' => $monday.' 00:00:00',
        'starts_at' => '16:00',
        'ends_at' => '22:00',
    ]);
});

it('stores fixed unavailable weekdays with a reason and removes conflicting weekly availability', function () {
    travelTo(Carbon::create(2026, 12, 24, 12, 0, 0));
    $employee = User::factory()->create(['role' => 'delivery']);
    $monday = app(RosterService::class)->nextWeekStart();
    $availability = StaffAvailability::create([
        'user_id' => $employee->id,
        'date' => $monday->toDateString(),
        'starts_at' => '16:00',
        'ends_at' => '22:00',
    ]);
    WorkShift::create([
        'user_id' => $employee->id,
        'date' => $monday->toDateString(),
        'role' => 'delivery',
        'starts_at' => '16:00',
        'ends_at' => '22:00',
        'required_staff' => 1,
    ]);

    actingAs($employee);

    post('/staff/availability/recurring', [
        'days' => [
            $monday->dayOfWeek => [
                'selected' => '1',
                'reason' => 'School',
            ],
        ],
    ])
        ->assertRedirect('/staff/availability');

    assertDatabaseHas('recurring_unavailabilities', [
        'user_id' => $employee->id,
        'day_of_week' => $monday->dayOfWeek,
        'reason' => 'School',
    ]);
    assertDatabaseMissing('staff_availabilities', ['id' => $availability->id]);
    assertDatabaseMissing('work_shifts', ['user_id' => $employee->id]);
});

it('generates next week shifts from four-week weekday order averages', function () {
    travelTo(Carbon::create(2026, 12, 24, 12, 0, 0));
    $customer = User::factory()->create(['role' => 'customer']);
    $owner = User::factory()->create(['role' => 'owner']);
    $monday = app(RosterService::class)->nextWeekStart();

    foreach ([1, 2, 3, 4] as $weeksAgo) {
        $historyDate = $monday->copy()->subWeeks($weeksAgo);

        foreach (range(1, 30) as $orderNumber) {
            $order = createRosterOrder($customer);
            $order->created_at = $historyDate->copy()->setTime(18, $orderNumber % 60);
            $order->save();
        }
    }

    foreach (['kitchen', 'delivery'] as $role) {
        foreach (range(1, 4) as $workerNumber) {
            $worker = User::factory()->create([
                'role' => $role,
                'name' => ucfirst($role).' '.$workerNumber,
            ]);
            StaffAvailability::create([
                'user_id' => $worker->id,
                'date' => $monday->toDateString(),
                'starts_at' => '16:00',
                'ends_at' => '22:00',
            ]);
        }
    }

    $couriers = User::where('role', 'delivery')->get();

    foreach ($couriers as $index => $courier) {
        $duration = ($index + 1) * 10;
        $order = createRosterOrder($customer, [
            'courier_user_id' => $courier->id,
            'on_way_at' => now()->subMinutes($duration),
            'delivered_at' => now(),
        ]);
        $order->created_at = now();
        $order->save();
    }

    actingAs($owner);

    post('/owner/roster/generate')
        ->assertRedirect('/owner/roster');

    get('/owner/roster')
        ->assertOk()
        ->assertSee('Gemiddeld 30,0 bestellingen');

    expect(WorkShift::whereDate('date', $monday->toDateString())->where('role', 'kitchen')->count())->toBe(3)
        ->and(WorkShift::whereDate('date', $monday->toDateString())->where('role', 'delivery')->count())->toBe(3);

    $fastestCourier = $couriers->sortBy('id')->first();

    expect(WorkShift::whereDate('date', $monday->toDateString())
        ->where('role', 'delivery')
        ->where('user_id', $fastestCourier->id)
        ->exists())->toBeTrue();
});

it('allows the owner to change a shift only to an available employee', function () {
    travelTo(Carbon::create(2026, 12, 24, 12, 0, 0));
    $owner = User::factory()->create(['role' => 'owner']);
    $current = User::factory()->create(['role' => 'kitchen']);
    $replacement = User::factory()->create(['role' => 'kitchen']);
    $monday = app(RosterService::class)->nextWeekStart()->toDateString();
    $shift = WorkShift::create([
        'user_id' => $current->id,
        'date' => $monday,
        'role' => 'kitchen',
        'starts_at' => '16:00',
        'ends_at' => '22:00',
        'required_staff' => 1,
    ]);
    StaffAvailability::create([
        'user_id' => $replacement->id,
        'date' => $monday,
        'starts_at' => '17:00',
        'ends_at' => '21:00',
    ]);

    actingAs($owner);

    put("/owner/roster/{$shift->id}", [
        'user_id' => $replacement->id,
        'starts_at' => '17:00',
        'ends_at' => '21:00',
    ])
        ->assertRedirect('/owner/roster');

    expect($shift->fresh()->user_id)->toBe($replacement->id);

    put("/owner/roster/{$shift->id}", [
        'user_id' => $replacement->id,
        'starts_at' => '15:00',
        'ends_at' => '22:00',
    ])->assertSessionHasErrors('starts_at');
});

it('records kitchen and courier names and completion times on orders', function () {
    $customer = User::factory()->create(['role' => 'customer']);
    $kitchen = User::factory()->create(['role' => 'kitchen']);
    $courier = User::factory()->create(['role' => 'delivery']);
    $order = createRosterOrder($customer, ['status' => 'received']);

    travelTo(Carbon::create(2026, 12, 24, 16, 0, 0));
    actingAs($kitchen);
    put("/kitchen/orders/{$order->id}", ['status' => 'preparing'])
        ->assertRedirect('/kitchen/orders');

    travelTo(Carbon::create(2026, 12, 24, 16, 25, 0));
    actingAs($kitchen);
    put("/kitchen/orders/{$order->id}", ['status' => 'ready'])
        ->assertRedirect('/kitchen/orders');

    actingAs($courier);
    put("/delivery/orders/{$order->id}", ['status' => 'on_way'])
        ->assertRedirect('/delivery/orders');

    travelTo(Carbon::create(2026, 12, 24, 16, 40, 0));
    put("/delivery/orders/{$order->id}", ['status' => 'delivered'])
        ->assertRedirect('/delivery/orders');

    $deliveredAt = $order->fresh()->delivered_at;

    travelTo(Carbon::create(2026, 12, 24, 17, 0, 0));
    put("/delivery/orders/{$order->id}", ['status' => 'delivered'])
        ->assertRedirect('/delivery/orders');

    $order->refresh();

    expect($order->kitchen_user_id)->toBe($kitchen->id)
        ->and($order->courier_user_id)->toBe($courier->id)
        ->and($order->preparing_at->format('H:i'))->toBe('16:00')
        ->and($order->ready_at->format('H:i'))->toBe('16:25')
        ->and($order->on_way_at->format('H:i'))->toBe('16:25')
        ->and($order->delivered_at->equalTo($deliveredAt))->toBeTrue();
});
