<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleUnit;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFleetScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected VehicleUnit $unit;
    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'super_admin']);

        $vehicle = Vehicle::create([
            'name' => 'Innova Jadwal',
            'slug' => 'innova-jadwal',
            'category' => 'mpv',
            'seats' => 7,
            'price_per_day' => 500000,
            'is_active' => true,
        ]);

        $this->unit = VehicleUnit::create([
            'vehicle_id' => $vehicle->id,
            'plate_number' => 'B 7001 JDW',
            'status' => VehicleUnit::STATUS_ACTIVE,
        ]);

        $this->package = Package::create([
            'name' => 'Bromo Jadwal',
            'slug' => 'bromo-jadwal',
            'category' => 'Mountain Trekking & Sunrise',
            'route_type' => 'bromo',
            'duration' => '2 Hari',
            'price' => 450000,
            'is_active' => true,
        ]);
    }

    private function booking(array $attributes): Booking
    {
        return Booking::create($attributes + [
            'booking_code' => 'JDW-' . fake()->unique()->numerify('######'),
            'user_id' => User::factory()->create(['role' => 'customer'])->id,
            'vehicle_id' => $this->unit->vehicle_id,
            'vehicle_unit_id' => $this->unit->id,
            'pax' => 2,
            'duration' => 2,
            'customer_name' => 'Customer Jadwal',
            'customer_email' => 'jadwal@example.com',
            'customer_phone' => '081234567890',
            'pickup_location' => 'Lobi',
            'total_price' => 1000000,
            'booking_status' => 'confirmed',
            'payment_status' => 'partial',
        ]);
    }

    private function rental(Carbon $start): Booking
    {
        return $this->booking([
            'rental_date' => $start->toDateString(),
            'rental_option' => 'with_driver',
            'pickup_details' => '19.00',
        ]);
    }

    private function save(string $type, int $id, array $data)
    {
        return $this->actingAs($this->admin)
            ->from(route('admin.fleet-schedules.index'))
            ->put(route('admin.fleet-schedules.update', ['type' => $type, 'id' => $id]), $data);
    }

    public function test_driver_can_be_saved_on_past_rental_when_date_is_unchanged(): void
    {
        $start = Carbon::today()->subDays(10);
        $rental = $this->rental($start);

        // Unit yang sekarang diservis tidak boleh menghalangi pengisian supir jadwal lama.
        $this->unit->update(['status' => VehicleUnit::STATUS_MAINTENANCE]);

        $this->save('booking', $rental->id, [
            'start_date' => $start->toDateString(),
            'duration' => 2,
            'time' => '19:00',
            'driver_name' => 'Pak Budi',
        ])->assertSessionHasNoErrors();

        $rental->refresh();
        $this->assertSame('Pak Budi', $rental->driver_name);
        $this->assertSame($start->toDateString(), $rental->rental_date->toDateString());
        $this->assertSame(2, (int) $rental->duration);
    }

    public function test_driver_can_be_saved_on_past_private_and_sharing_trip(): void
    {
        $start = Carbon::today()->subDays(10);
        $end = $start->copy()->addDay();

        $private = $this->booking([
            'package_id' => $this->package->id,
            'trip_type' => 'private',
            'private_departure_date' => $start->toDateString(),
            'private_return_date' => $end->toDateString(),
        ]);

        $trip = Trip::create([
            'package_id' => $this->package->id,
            'batch_name' => 'Batch Jadwal',
            'departure_date' => $start->toDateString(),
            'return_date' => $end->toDateString(),
            'quota' => 7,
            'booked_seats' => 0,
            'status' => 'available',
            'vehicle_id' => $this->unit->vehicle_id,
            'vehicle_unit_id' => $this->unit->id,
        ]);

        $this->save('booking', $private->id, [
            'start_date' => $start->toDateString(),
            'duration' => 2,
            'driver_name' => 'Pak Joko',
        ])->assertSessionHasNoErrors();

        $this->save('trip', $trip->id, [
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'time' => '08:00',
            'driver_name' => 'Pak Seno',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Pak Joko', $private->refresh()->driver_name);
        $this->assertSame($end->toDateString(), $private->private_return_date->toDateString());
        $this->assertSame('Pak Seno', $trip->refresh()->driver_name);
    }

    public function test_schedule_cannot_be_moved_to_another_past_date_or_a_used_range(): void
    {
        $past = $this->rental(Carbon::today()->subDays(10));
        $future = $this->rental(Carbon::today()->addDays(5));

        $data = ['duration' => 2, 'time' => '19:00', 'driver_name' => 'Pak Budi'];

        $this->save('booking', $past->id, $data + ['start_date' => Carbon::today()->subDays(9)->toDateString()])
            ->assertSessionHasErrors('start_date');
        $this->save('booking', $future->id, $data + ['start_date' => Carbon::today()->subDay()->toDateString()])
            ->assertSessionHasErrors('start_date');
        $this->save('booking', $past->id, $data + ['start_date' => Carbon::today()->addDays(6)->toDateString()])
            ->assertSessionHasErrors('start_date');

        $this->assertNull($past->refresh()->driver_name);
        $this->assertNull($future->refresh()->driver_name);
    }

    public function test_only_rental_schedule_detail_has_driver_form(): void
    {
        $rental = $this->rental(Carbon::today()->addDays(5));
        $url = route('admin.fleet-schedules.show-booking', $rental);
        $private = $this->booking([
            'package_id' => $this->package->id,
            'trip_type' => 'private',
            'private_departure_date' => Carbon::today()->addDays(20)->toDateString(),
            'private_return_date' => Carbon::today()->addDays(21)->toDateString(),
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.fleet-schedules.index', ['type' => 'booking']))
            ->assertOk()
            ->assertSee($url, false)
            ->assertSee('data-time="19:00"', false);

        $this->actingAs($this->admin)
            ->get($url)
            ->assertOk()
            ->assertSee('Jadwal Armada')
            ->assertSee('B 7001 JDW')
            ->assertSee('Tambah Driver');

        $this->actingAs($this->admin)
            ->from($url)
            ->patch(route('admin.bookings.update-driver', $rental), ['driver_name' => 'Pak Budi'])
            ->assertRedirect($url);
        $this->assertSame('Pak Budi', $rental->refresh()->driver_name);

        $this->actingAs($this->admin)
            ->get(route('admin.fleet-schedules.show-booking', $private))
            ->assertOk()
            ->assertDontSee('Tambah Driver')
            ->assertDontSee('name="driver_name"', false);
    }

    public function test_only_finished_schedules_can_be_deleted(): void
    {
        $today = Carbon::today();
        $private = fn (Carbon $start, Carbon $end) => $this->booking([
            'package_id' => $this->package->id,
            'trip_type' => 'private',
            'private_departure_date' => $start->toDateString(),
            'private_return_date' => $end->toDateString(),
        ]);
        $trip = fn (Carbon $start, Carbon $end) => Trip::create([
            'package_id' => $this->package->id,
            'batch_name' => 'Batch Hapus',
            'departure_date' => $start->toDateString(),
            'return_date' => $end->toDateString(),
            'quota' => 7,
            'booked_seats' => 0,
            'status' => 'available',
            'vehicle_id' => $this->unit->vehicle_id,
            'vehicle_unit_id' => $this->unit->id,
        ]);
        $delete = fn ($model) => $this->actingAs($this->admin)
            ->from(route('admin.fleet-schedules.index'))
            ->delete(route('admin.fleet-schedules.destroy', [
                'type' => $model instanceof Trip ? 'trip' : 'booking',
                'id' => $model->id,
            ]));

        $yesterday = $today->copy()->subDay();
        $tomorrow = $today->copy()->addDay();

        // Sewa berdurasi 2 hari yang mulai kemarin masih berlangsung sampai hari ini.
        $active = [
            $this->rental($yesterday),
            $this->rental($tomorrow),
            $private($yesterday, $today),
            $private($tomorrow, $tomorrow),
            $trip($yesterday, $today),
            $trip($tomorrow, $tomorrow),
        ];

        foreach ($active as $schedule) {
            $delete($schedule)->assertSessionHasErrors('schedule');
            $this->assertSame($this->unit->id, $schedule->refresh()->vehicle_unit_id);
        }

        $this->get(route('admin.fleet-schedules.index'))
            ->assertOk()
            ->assertDontSee('name="_method" value="DELETE"', false);

        $past = $today->copy()->subDays(3);
        foreach ([$this->rental($past), $private($past, $yesterday), $trip($past, $yesterday)] as $schedule) {
            $delete($schedule)->assertSessionHasNoErrors();
            $this->assertNull($schedule->refresh()->vehicle_unit_id);
        }
    }
}
