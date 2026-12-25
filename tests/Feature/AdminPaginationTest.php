<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use App\Models\Refund;
use App\Models\Review;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleUnit;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPaginationTest extends TestCase
{
    use RefreshDatabase;

    private Vehicle $vehicle;
    private Package $package;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-10 09:00:00');

        $this->actingAs(User::factory()->create(['role' => 'super_admin']));

        foreach (range(1, 12) as $i) {
            $this->vehicle = Vehicle::create([
                'name' => "Armada $i", 'slug' => "armada-$i", 'category' => 'mpv',
                'seats' => 7, 'price_per_day' => 500000, 'is_active' => true,
            ]);
        }

        $this->package = Package::create([
            'name' => 'Bromo', 'slug' => 'bromo', 'category' => 'Mountain Trekking & Sunrise',
            'route_type' => 'bromo', 'duration' => '1 Hari', 'price' => 450000, 'is_active' => true,
        ]);
    }

    private function assertPages(string $route, string $key, int $first, int $second, string $pageName = 'page', array $query = []): void
    {
        $this->assertCount($first, $this->get(route($route, $query))->assertOk()->assertSee('Selanjutnya')->viewData($key));

        $page2 = $this->get(route($route, $query + [$pageName => 2]))->assertOk();
        $this->assertCount($second, $page2->viewData($key));
        $this->assertStringContainsString(http_build_query($query), $page2->viewData($key)->url(1));
    }

    private function units(int $count): void
    {
        foreach (range(1, $count) as $i) {
            VehicleUnit::create([
                'vehicle_id' => $this->vehicle->id,
                'plate_number' => sprintf('B %04d PG', $i),
                'status' => VehicleUnit::STATUS_ACTIVE,
            ]);
        }
    }

    private function trips(int $count): void
    {
        $units = VehicleUnit::orderBy('id')->get();
        foreach (range(1, $count) as $i) {
            $date = Carbon::create(2026, 12, 11 + $i)->toDateString();
            Trip::create([
                'package_id' => $this->package->id, 'batch_name' => "Batch $i",
                'departure_date' => $date, 'return_date' => $date,
                'quota' => 10, 'booked_seats' => 0, 'status' => 'available',
                'vehicle_id' => $this->vehicle->id, 'vehicle_unit_id' => $units[$i - 1]->id,
            ]);
        }
    }

    public function test_fleet_units_and_schedules_show_ten_rows_per_page(): void
    {
        $this->units(13);
        $this->trips(12);

        $this->assertPages('admin.armada.index', 'vehicles', 10, 2);
        $this->assertPages('admin.units.index', 'units', 10, 3);
        $this->assertPages('admin.fleet-schedules.index', 'schedules', 10, 2, 'page', ['type' => 'trip']);

        // Halaman yang sudah tidak ada menampilkan halaman terakhir, bukan daftar kosong.
        $this->assertSame(2, $this->get(route('admin.fleet-schedules.index', ['page' => 9]))->viewData('schedules')->currentPage());
    }

    public function test_fleet_schedules_list_ongoing_then_nearest_then_latest_finished(): void
    {
        $this->units(5);
        foreach (['2026-12-01', '2026-12-20', '2026-12-10', '2026-12-05', '2026-12-12'] as $i => $date) {
            Trip::create([
                'package_id' => $this->package->id, 'batch_name' => "Batch $i",
                'departure_date' => $date, 'return_date' => $date,
                'quota' => 10, 'booked_seats' => 0, 'status' => 'available',
                'vehicle_id' => $this->vehicle->id, 'vehicle_unit_id' => VehicleUnit::orderBy('id')->skip($i)->first()->id,
            ]);
        }

        $dates = $this->get(route('admin.fleet-schedules.index'))->viewData('schedules')->pluck('start_date_input')->all();

        $this->assertSame(['2026-12-10', '2026-12-12', '2026-12-20', '2026-12-05', '2026-12-01'], $dates);
    }

    public function test_trip_page_has_separate_pagination_for_trips_and_fleet_log(): void
    {
        $this->units(17);
        $this->trips(9);

        $this->assertPages('admin.trips.index', 'scheduledTrips', 7, 2, 'trip_page', ['month' => '2026-12']);
        $this->assertPages('admin.trips.index', 'fleetLog', 15, 2, 'log_page', ['month' => '2026-12']);

        // Pindah halaman log tidak mereset halaman trip.
        $response = $this->get(route('admin.trips.index', ['trip_page' => 2, 'log_page' => 2]));
        $this->assertCount(2, $response->viewData('scheduledTrips'));
        $this->assertStringContainsString('trip_page=2', $response->viewData('fleetLog')->url(1));
        $response->assertSee('R17');
    }

    public function test_customers_refunds_and_reviews_show_ten_rows_and_keep_filter(): void
    {
        foreach (range(1, 12) as $i) {
            $user = User::factory()->create(['role' => 'customer', 'is_blacklisted' => false]);
            $booking = Booking::create([
                'booking_code' => "PG-$i", 'user_id' => $user->id, 'package_id' => $this->package->id,
                'pax' => 1, 'customer_name' => "Customer $i", 'customer_email' => "c$i@example.com",
                'customer_phone' => '0812', 'total_price' => 1000, 'booking_status' => 'confirmed', 'payment_status' => 'paid',
            ]);
            Refund::create(['refund_code' => "RF-$i", 'booking_id' => $booking->id, 'amount' => 1000, 'reason' => 'Batal', 'status' => 'pending']);
            Review::create([
                'package_id' => $this->package->id, 'user_id' => $user->id, 'customer_name' => "Customer $i",
                'rating' => 5, 'comment' => 'Bagus', 'is_approved' => true, 'is_hidden' => false,
            ]);
        }

        $this->assertPages('admin.customers.index', 'customers', 10, 2, 'page', ['status' => 'active']);
        $this->assertPages('admin.refunds.index', 'refunds', 10, 2, 'page', ['status' => 'pending']);
        $this->assertPages('admin.reviews.index', 'reviews', 10, 2, 'page', ['status' => 'approved']);
    }
}
