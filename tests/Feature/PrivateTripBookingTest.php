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

class PrivateTripBookingTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'email' => 'admin-private@test.com',
        ]);

        $this->customer = User::factory()->create([
            'role' => 'customer',
            'email' => 'customer-private@test.com',
        ]);
    }

    public function test_admin_can_configure_tiered_private_pricing_and_tour_guide_fee(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.packages.store'), [
            'name' => 'Bromo Private & Sharing Test',
            'category' => 'Mountain Trekking & Sunrise',
            'route_type' => 'bromo',
            'price' => 500000,
            'tour_guide_fee' => 400000,
            'private_pricing' => [
                ['min_pax' => 1, 'max_pax' => 1, 'price' => 1500000],
                ['min_pax' => 2, 'max_pax' => 3, 'price' => 1000000],
                ['min_pax' => 4, 'max_pax' => 6, 'price' => 800000],
                ['min_pax' => 7, 'max_pax' => null, 'price' => 650000],
            ],
            'is_active' => 1,
            'itineraries' => [
                ['title' => 'Sunrise Bromo', 'description' => 'Penjemputan dan tur kawah.'],
            ],
        ]);

        $response->assertRedirect(route('admin.packages.index'));

        $package = Package::where('name', 'Bromo Private & Sharing Test')->first();
        $this->assertNotNull($package);
        $this->assertSame(500000, $package->price);
        $this->assertSame(400000, $package->tour_guide_fee);
        $this->assertSame(1500000, $package->getPrivatePricePerPax(1));
        $this->assertSame(1000000, $package->getPrivatePricePerPax(2));
        $this->assertSame(800000, $package->getPrivatePricePerPax(5));
        $this->assertSame(650000, $package->getPrivatePricePerPax(10));
    }

    public function test_admin_validates_that_private_price_exceeds_sharing_and_decreases_with_pax(): void
    {
        // Reject when private tier <= sharing price
        $res1 = $this->actingAs($this->superAdmin)->post(route('admin.packages.store'), [
            'name' => 'Invalid Cheap Private',
            'category' => 'Mountain Trekking & Sunrise',
            'route_type' => 'bromo',
            'price' => 800000,
            'tour_guide_fee' => 350000,
            'private_pricing' => [
                ['min_pax' => 1, 'max_pax' => 1, 'price' => 1200000],
                ['min_pax' => 2, 'max_pax' => null, 'price' => 700000],
            ],
            'itineraries' => [['title' => 'Day 1', 'description' => 'Desc']],
        ]);
        $res1->assertSessionHasErrors('private_pricing');

        // Reject when larger group price >= smaller group price
        $res2 = $this->actingAs($this->superAdmin)->post(route('admin.packages.store'), [
            'name' => 'Invalid Non Decreasing Private',
            'category' => 'Mountain Trekking & Sunrise',
            'route_type' => 'bromo',
            'price' => 500000,
            'tour_guide_fee' => 350000,
            'private_pricing' => [
                ['min_pax' => 1, 'max_pax' => 1, 'price' => 1000000],
                ['min_pax' => 2, 'max_pax' => null, 'price' => 1200000],
            ],
            'itineraries' => [['title' => 'Day 1', 'description' => 'Desc']],
        ]);
        $res2->assertSessionHasErrors('private_pricing');
    }

    public function test_package_detail_renders_trip_type_radio_box_and_private_controls(): void
    {
        $package = Package::create([
            'name' => 'Ijen Explorer Package',
            'slug' => 'ijen-explorer-package',
            'category' => 'Mountain Trekking & Sunrise',
            'route_type' => 'ijen',
            'duration' => '2 Hari 1 Malam',
            'price' => 600000,
            'private_pricing' => [
                ['min_pax' => 1, 'max_pax' => 1, 'price' => 1400000],
                ['min_pax' => 2, 'max_pax' => 3, 'price' => 1000000],
                ['min_pax' => 4, 'max_pax' => null, 'price' => 800000],
            ],
            'tour_guide_fee' => 350000,
            'is_active' => true,
        ]);

        $response = $this->get(route('packages.show', $package->slug));
        $response->assertOk()
            ->assertSee('Sharing Trip')
            ->assertSee('Private Trip')
            ->assertSee('private_departure_date')
            ->assertSee('private_return_date')
            ->assertSee('include_tour_guide')
            ->assertSee('Biaya Driver sudah termasuk (Include)')
            ->assertSee('Tambah Tour Guide (Opsional)');

        $enResponse = $this->get(route('en.packages.show', $package->slug));
        $enResponse->assertOk()
            ->assertSee('Sharing Trip')
            ->assertSee('Private Trip')
            ->assertSee('Add Tour Guide (Optional)');
    }

    public function test_customer_can_book_private_trip_with_tiered_pricing_and_tour_guide_addon(): void
    {
        $package = Package::create([
            'name' => 'Tumpak Sewu Private Package',
            'slug' => 'tumpak-sewu-private',
            'category' => 'Mountain Trekking & Sunrise',
            'route_type' => 'tumpak_sewu',
            'duration' => '2 Hari 1 Malam',
            'price' => 500000,
            'private_pricing' => [
                ['min_pax' => 1, 'max_pax' => 1, 'price' => 1500000],
                ['min_pax' => 2, 'max_pax' => 3, 'price' => 1000000],
                ['min_pax' => 4, 'max_pax' => null, 'price' => 750000],
            ],
            'tour_guide_fee' => 350000,
            'is_active' => true,
        ]);

        $depDate = Carbon::today()->addDays(5)->format('Y-m-d');
        $retDate = Carbon::today()->addDays(6)->format('Y-m-d');

        // 1. Access booking form with Private Trip & Tour Guide
        $formRes = $this->actingAs($this->customer)->get(route('booking.form', [
            'slug' => $package->slug,
            'trip_type' => 'private',
            'private_departure_date' => $depDate,
            'private_return_date' => $retDate,
            'pax' => 4,
            'include_tour_guide' => 1,
        ]));
        $formRes->assertOk()
            ->assertSee('Private Trip')
            ->assertSee('3.350.000'); // 4 * 750.000 + 350.000

        // 2. Store booking with 4 pax + Tour Guide: (4 * 750.000) + 350.000 = 3.350.000
        $storeRes = $this->actingAs($this->customer)->post(route('booking.store'), [
            'package_id' => $package->id,
            'trip_type' => 'private',
            'private_departure_date' => $depDate,
            'private_return_date' => $retDate,
            'pax' => 4,
            'include_tour_guide' => 1,
            'customer_name' => 'Budi Santoso',
            'customer_email' => 'budi@example.com',
            'customer_phone' => '081234567890',
            'pickup_location' => 'Stasiun Malang',
            'participants' => [
                2 => ['name' => 'Siti'],
                3 => ['name' => 'Andi'],
                4 => ['name' => 'Dewi'],
            ],
        ]);
        $storeRes->assertRedirect();

        $bookingWithGuide = Booking::latest('id')->first();
        $this->assertNotNull($bookingWithGuide);
        $this->assertNull($bookingWithGuide->trip_id);
        $this->assertSame('private', $bookingWithGuide->trip_type);
        $this->assertTrue($bookingWithGuide->include_tour_guide);
        $this->assertSame(750000, $bookingWithGuide->unit_price);
        $this->assertSame(350000, $bookingWithGuide->tour_guide_fee);
        $this->assertSame(3350000, $bookingWithGuide->total_price);
        $this->assertSame((int) round(3350000 * 0.30), $bookingWithGuide->down_payment);
        $this->assertSame($depDate, $bookingWithGuide->private_departure_date->format('Y-m-d'));
        $this->assertSame($retDate, $bookingWithGuide->private_return_date->format('Y-m-d'));
        $this->assertSame((int) round(3350000 * 0.30), $bookingWithGuide->transactions()->first()->amount);

        // 3. Store booking with 1 pax WITHOUT Tour Guide: 1 * 1.500.000 = 1.500.000
        $this->actingAs($this->customer)->post(route('booking.store'), [
            'package_id' => $package->id,
            'trip_type' => 'private',
            'private_departure_date' => $depDate,
            'private_return_date' => $retDate,
            'pax' => 1,
            'include_tour_guide' => 0,
            'customer_name' => 'Solo Traveler',
            'customer_email' => 'solo@example.com',
            'customer_phone' => '081234567891',
            'pickup_location' => 'Bandara Juanda',
        ])->assertRedirect();

        $soloBooking = Booking::latest('id')->first();
        $this->assertSame('private', $soloBooking->trip_type);
        $this->assertFalse($soloBooking->include_tour_guide);
        $this->assertSame(1500000, $soloBooking->unit_price);
        $this->assertSame(0, $soloBooking->tour_guide_fee);
        $this->assertSame(1500000, $soloBooking->total_price);

        // 4. Verify Admin booking index & show display Private Trip & Tour Guide info
        $this->actingAs($this->superAdmin)->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee('Private Trip')
            ->assertSee('+ Tour Guide');

        $this->actingAs($this->superAdmin)->get(route('admin.bookings.show', $bookingWithGuide->id))
            ->assertOk()
            ->assertSee('Private Trip')
            ->assertSee('+ Add-on Tour Guide')
            ->assertSee('Termasuk (Include)')
            ->assertSee('3.350.000');
    }

    public function test_sharing_trip_flow_remains_intact(): void
    {
        $vehicle = Vehicle::create([
            'name' => 'Hiace Commuter',
            'slug' => 'hiace-commuter',
            'category' => 'minibus',
            'seats' => 14,
            'price_per_day' => 1200000,
            'is_active' => true,
        ]);

        $unit = VehicleUnit::create([
            'vehicle_id' => $vehicle->id,
            'plate_number' => 'N 7711 SH',
            'status' => VehicleUnit::STATUS_ACTIVE,
        ]);

        $package = Package::create([
            'name' => 'Sharing Bromo Reguler',
            'slug' => 'sharing-bromo-reguler',
            'category' => 'Mountain Trekking & Sunrise',
            'route_type' => 'bromo',
            'duration' => '1 Hari',
            'price' => 450000,
            'private_pricing' => [
                ['min_pax' => 1, 'max_pax' => 1, 'price' => 1200000],
                ['min_pax' => 2, 'max_pax' => null, 'price' => 850000],
            ],
            'tour_guide_fee' => 300000,
            'is_active' => true,
        ]);

        $trip = Trip::create([
            'package_id' => $package->id,
            'batch_name' => 'Batch Sharing #1',
            'departure_date' => Carbon::today()->addDays(4),
            'return_date' => Carbon::today()->addDays(4),
            'quota' => 10,
            'booked_seats' => 0,
            'status' => 'available',
            'vehicle_id' => $vehicle->id,
            'vehicle_unit_id' => $unit->id,
            'meeting_point' => 'Stasiun Probolinggo',
        ]);

        $this->actingAs($this->customer)->post(route('booking.store'), [
            'package_id' => $package->id,
            'trip_id' => $trip->id,
            'pax' => 2,
            'customer_name' => 'Rina Sharing',
            'customer_email' => 'rina@example.com',
            'customer_phone' => '081299988877',
            'pickup_location' => 'Stasiun Probolinggo',
            'participants' => [
                2 => ['name' => 'Tono'],
            ],
        ])->assertRedirect();

        $booking = Booking::latest('id')->first();
        $this->assertSame('sharing', $booking->trip_type);
        $this->assertSame($trip->id, $booking->trip_id);
        $this->assertFalse($booking->include_tour_guide);
        $this->assertSame(0, $booking->tour_guide_fee);
        $this->assertSame(450000, $booking->unit_price);
        $this->assertSame(900000, $booking->total_price);

        $trip->refresh();
        $this->assertSame(2, $trip->booked_seats);
    }
}
