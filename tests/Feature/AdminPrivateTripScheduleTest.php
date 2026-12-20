<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use App\Models\Trip;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPrivateTripScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $customer;
    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'email' => 'admin-private-schedule@test.com',
        ]);

        $this->customer = User::factory()->create([
            'role' => 'customer',
            'name' => 'Budi Santoso',
            'email' => 'customer-private-schedule@test.com',
        ]);

        $this->package = Package::create([
            'name' => 'Bromo Private Sunrise Tour',
            'slug' => 'bromo-private-sunrise-tour',
            'category' => 'Mountain Trekking & Sunrise',
            'route_type' => 'bromo',
            'duration' => '2 Hari 1 Malam',
            'badge' => 'PRIVATE READY',
            'price' => 550000,
            'tour_guide_fee' => 300000,
            'private_pricing' => [
                ['min_pax' => 1, 'max_pax' => 1, 'price' => 1400000],
                ['min_pax' => 2, 'max_pax' => 5, 'price' => 950000],
            ],
            'description' => 'Tur private ke Gunung Bromo.',
            'image' => 'https://example.com/bromo.jpg',
            'is_active' => true,
        ]);
    }

    public function test_private_trip_booking_automatically_appears_in_admin_trips_with_sharing_distinction(): void
    {
        $depDate = Carbon::today()->addDays(10);
        $retDate = $depDate->copy()->addDay();

        $sharingTrip = Trip::create([
            'package_id' => $this->package->id,
            'batch_name' => 'Batch Sharing #1',
            'departure_date' => $depDate->toDateString(),
            'return_date' => $retDate->toDateString(),
            'quota' => 12,
            'booked_seats' => 3,
            'status' => 'available',
        ]);

        $privateBooking = Booking::create([
            'booking_code' => 'DJV-PRIV-001',
            'user_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'trip_type' => 'private',
            'private_departure_date' => $depDate->toDateString(),
            'private_return_date' => $retDate->toDateString(),
            'include_tour_guide' => true,
            'tour_guide_fee' => 300000,
            'unit_price' => 950000,
            'pax' => 2,
            'duration' => 2,
            'customer_name' => 'Budi Santoso',
            'customer_email' => 'customer-private-schedule@test.com',
            'customer_phone' => '081234567890',
            'pickup_location' => 'Stasiun Malang',
            'total_price' => 2200000,
            'booking_status' => 'pending',
            'payment_status' => 'unpaid',
            'private_schedule_status' => Booking::PRIVATE_SCHEDULE_PENDING,
        ]);

        $calendar = $this->actingAs($this->superAdmin)->get(route('admin.trips.index', ['month' => $depDate->format('Y-m')]));
        $calendar->assertOk();
        $calendar->assertSee(route('admin.trips.private.show', $privateBooking), false);

        $this->actingAs($this->superAdmin)
            ->get(route('admin.trips.index', ['private_booking_id' => $privateBooking->id]))
            ->assertRedirect(route('admin.trips.private.show', $privateBooking));

        $response = $this->actingAs($this->superAdmin)->get(route('admin.trips.private.show', $privateBooking));

        $response->assertStatus(200);
        $calendar->assertSee('Sharing Trip');
        $response->assertSee('Private Trip');
        $response->assertSee('DJV-PRIV-001');
        $response->assertSee('Budi Santoso');
        $calendar->assertSee($sharingTrip->batch_name);
        $response->assertSee('Belum ACC / Perlu Diskusi Jadwal');
        $response->assertSee('https://wa.me/6281234567890', false);
    }

    public function test_admin_can_mark_private_trip_as_needs_discussion_and_later_approve_with_adjusted_dates(): void
    {
        $depDate = Carbon::today()->addDays(12);
        $retDate = $depDate->copy()->addDay();

        $privateBooking = Booking::create([
            'booking_code' => 'DJV-PRIV-002',
            'user_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'trip_type' => 'private',
            'private_departure_date' => $depDate->toDateString(),
            'private_return_date' => $retDate->toDateString(),
            'include_tour_guide' => false,
            'tour_guide_fee' => 0,
            'unit_price' => 950000,
            'pax' => 3,
            'duration' => 2,
            'customer_name' => 'Budi Santoso',
            'customer_email' => 'customer-private-schedule@test.com',
            'customer_phone' => '081234567890',
            'pickup_location' => 'Hotel Tugu Malang',
            'total_price' => 2850000,
            'booking_status' => 'pending',
            'payment_status' => 'partial',
            'private_schedule_status' => Booking::PRIVATE_SCHEDULE_PENDING,
        ]);

        // 1. Admin marks Belum ACC / Perlu Diskusi Jadwal (not rejecting booking)
        $discussionRes = $this->actingAs($this->superAdmin)->put(
            route('admin.trips.private.update', $privateBooking),
            [
                'private_departure_date' => $depDate->toDateString(),
                'private_return_date' => $retDate->toDateString(),
                'private_schedule_status' => Booking::PRIVATE_SCHEDULE_PENDING,
                'private_schedule_notes' => 'Armada penuh pada tanggal tersebut, mohon diskusi geser ke H+2.',
            ]
        );

        $discussionRes->assertRedirect();
        $privateBooking->refresh();
        $this->assertSame('pending', $privateBooking->booking_status);
        $this->assertSame(Booking::PRIVATE_SCHEDULE_PENDING, $privateBooking->private_schedule_status);
        $this->assertSame('Armada penuh pada tanggal tersebut, mohon diskusi geser ke H+2.', $privateBooking->private_schedule_notes);
        $this->assertSame($this->superAdmin->id, $privateBooking->private_schedule_reviewed_by);

        // Customer sees Menunggu ACC / Diskusi Jadwal + admin note (ID & EN)
        $this->actingAs($this->customer)
            ->get(route('customer.bookings.index'))
            ->assertStatus(200)
            ->assertSee('Menunggu ACC / Diskusi Jadwal')
            ->assertSee('Armada penuh pada tanggal tersebut, mohon diskusi geser ke H+2.');

        $this->actingAs($this->customer)
            ->get(route('customer.bookings.detail', $privateBooking->booking_code))
            ->assertStatus(200)
            ->assertSee('Menunggu ACC Admin / Perlu Diskusi Jadwal')
            ->assertSee('Armada penuh pada tanggal tersebut, mohon diskusi geser ke H+2.');

        $this->actingAs($this->customer)
            ->get('/en/riwayat-transaksi/' . $privateBooking->booking_code)
            ->assertStatus(200)
            ->assertSee('Schedule Approval / Discussion')
            ->assertSee('Armada penuh pada tanggal tersebut, mohon diskusi geser ke H+2.');

        // 2. After WhatsApp agreement, Admin adjusts dates and marks ACC (Jadwal Disetujui)
        $agreedDep = $depDate->copy()->addDays(2);
        $agreedRet = $agreedDep->copy()->addDays(2);

        $approveRes = $this->actingAs($this->superAdmin)->put(
            route('admin.trips.private.update', $privateBooking),
            [
                'private_departure_date' => $agreedDep->toDateString(),
                'private_return_date' => $agreedRet->toDateString(),
                'private_schedule_status' => Booking::PRIVATE_SCHEDULE_APPROVED,
                'private_schedule_notes' => 'Jadwal disepakati dan di-ACC untuk keberangkatan H+2.',
            ]
        );

        $approveRes->assertRedirect();
        $privateBooking->refresh();
        $this->assertSame(Booking::PRIVATE_SCHEDULE_APPROVED, $privateBooking->private_schedule_status);
        $this->assertSame($agreedDep->toDateString(), $privateBooking->private_departure_date->toDateString());
        $this->assertSame($agreedRet->toDateString(), $privateBooking->private_return_date->toDateString());
        $this->assertSame(3, $privateBooking->duration);

        // Customer sees Jadwal Di-ACC Admin
        $this->actingAs($this->customer)
            ->get(route('customer.bookings.index'))
            ->assertStatus(200)
            ->assertSee('Jadwal Di-ACC Admin')
            ->assertSee('Jadwal disepakati dan di-ACC untuk keberangkatan H+2.');

        $this->actingAs($this->customer)
            ->get(route('customer.bookings.detail', $privateBooking->booking_code))
            ->assertStatus(200)
            ->assertSee('Jadwal Private Trip Di-ACC Admin')
            ->assertSee('Jadwal disepakati dan di-ACC untuk keberangkatan H+2.');

        $this->actingAs($this->customer)
            ->get('/en/riwayat-transaksi/' . $privateBooking->booking_code)
            ->assertStatus(200)
            ->assertSee('Private Trip Schedule Approved by Admin');
    }

    public function test_customer_cannot_update_private_schedule_and_sharing_booking_returns_404(): void
    {
        $privateBooking = Booking::create([
            'booking_code' => 'DJV-PRIV-003',
            'user_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'trip_type' => 'private',
            'private_departure_date' => Carbon::today()->addDays(5)->toDateString(),
            'private_return_date' => Carbon::today()->addDays(6)->toDateString(),
            'pax' => 2,
            'duration' => 2,
            'customer_name' => 'Budi Santoso',
            'customer_email' => 'customer-private-schedule@test.com',
            'customer_phone' => '081234567890',
            'total_price' => 1900000,
            'booking_status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($this->customer)
            ->put(route('admin.trips.private.update', $privateBooking), [
                'private_departure_date' => Carbon::today()->addDays(5)->toDateString(),
                'private_return_date' => Carbon::today()->addDays(6)->toDateString(),
                'private_schedule_status' => Booking::PRIVATE_SCHEDULE_APPROVED,
            ])
            ->assertRedirect('/');

        $sharingBooking = Booking::create([
            'booking_code' => 'DJV-SHR-001',
            'user_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'trip_type' => 'sharing',
            'pax' => 2,
            'customer_name' => 'Budi Santoso',
            'customer_email' => 'customer-private-schedule@test.com',
            'customer_phone' => '081234567890',
            'total_price' => 1100000,
            'booking_status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($this->superAdmin)
            ->put(route('admin.trips.private.update', $sharingBooking), [
                'private_departure_date' => Carbon::today()->addDays(5)->toDateString(),
                'private_return_date' => Carbon::today()->addDays(6)->toDateString(),
                'private_schedule_status' => Booking::PRIVATE_SCHEDULE_APPROVED,
            ])
            ->assertStatus(404);
    }

    public function test_private_trip_dp_is_locked_until_admin_acc_while_sharing_trip_allows_dp_immediately(): void
    {
        $depDate = Carbon::today()->addDays(14);
        $retDate = $depDate->copy()->addDay();

        // 1. Submit Private Trip via booking.store -> redirects to detail, NOT pembayaran.mulai
        $privateStoreRes = $this->actingAs($this->customer)->post(route('booking.store'), [
            'package_id' => $this->package->id,
            'trip_type' => 'private',
            'private_departure_date' => $depDate->toDateString(),
            'private_return_date' => $retDate->toDateString(),
            'pax' => 2,
            'customer_name' => 'Budi Santoso',
            'customer_email' => 'customer-private-schedule@test.com',
            'customer_phone' => '081234567890',
            'pickup_location' => 'Stasiun Malang',
            'participants' => [
                1 => ['name' => 'Budi Santoso'],
                2 => ['name' => 'Siti'],
            ],
        ]);

        $privateBooking = Booking::where('trip_type', 'private')->latest('id')->firstOrFail();
        $privateStoreRes->assertRedirect(route('customer.bookings.detail', [
            'bookingCode' => $privateBooking->booking_code,
        ]));
        $privateStoreRes->assertSessionHas('success');

        // 2. Customer views riwayat-transaksi & detail before Admin ACC -> DP disabled & notice shown
        $indexRes = $this->actingAs($this->customer)->get(route('customer.bookings.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Menunggu ACC jadwal dari admin sebelum dapat melakukan pembayaran DP.');
        $indexRes->assertDontSee(route('pembayaran.mulai', ['bookingCode' => $privateBooking->booking_code, 'stage' => 'dp']), false);

        $detailRes = $this->actingAs($this->customer)->get(route('customer.bookings.detail', $privateBooking->booking_code));
        $detailRes->assertStatus(200);
        $detailRes->assertSee('Bayar DP Belum Tersedia (Menunggu ACC Jadwal)');
        $detailRes->assertDontSee('Bayar DP Sekarang');

        $enIndexRes = $this->actingAs($this->customer)->get('/en/riwayat-transaksi');
        $enIndexRes->assertStatus(200);
        $enIndexRes->assertSee('Awaiting admin schedule approval before you can proceed with DP payment.');

        $enDetailRes = $this->actingAs($this->customer)->get('/en/riwayat-transaksi/' . $privateBooking->booking_code);
        $enDetailRes->assertStatus(200);
        $enDetailRes->assertSee('Pay DP Unavailable (Awaiting Admin Approval)');

        // 3. Backend payment endpoints block DP attempts for unapproved Private Trip
        $expectedDetailUrl = route('customer.bookings.detail', ['bookingCode' => $privateBooking->booking_code]);

        $this->actingAs($this->customer)
            ->get(route('pembayaran.mulai', ['bookingCode' => $privateBooking->booking_code]))
            ->assertRedirect($expectedDetailUrl)
            ->assertSessionHas('error');

        $this->actingAs($this->customer)
            ->post(route('pembayaran.buat', ['bookingCode' => $privateBooking->booking_code]), [
                'channel_code' => 'QRIS',
            ])
            ->assertRedirect($expectedDetailUrl)
            ->assertSessionHas('error');

        $this->actingAs($this->customer)
            ->post(route('pembayaran.xendit', ['bookingCode' => $privateBooking->booking_code]), [
                'channel_code' => 'QRIS',
            ])
            ->assertRedirect($expectedDetailUrl)
            ->assertSessionHas('error');

        $this->actingAs($this->customer)
            ->get(route('pembayaran.instruksi', ['bookingCode' => $privateBooking->booking_code, 'stage' => 'dp']))
            ->assertRedirect($expectedDetailUrl)
            ->assertSessionHas('error');

        // 4. Sharing Trip booking still goes straight to DP payment without ACC restriction
        $sharingTrip = Trip::create([
            'package_id' => $this->package->id,
            'batch_name' => 'Open Batch Sharing DP Test',
            'departure_date' => $depDate->toDateString(),
            'return_date' => $retDate->toDateString(),
            'quota' => 10,
            'booked_seats' => 0,
            'status' => 'available',
        ]);

        $sharingStoreRes = $this->actingAs($this->customer)->post(route('booking.store'), [
            'package_id' => $this->package->id,
            'trip_type' => 'sharing',
            'trip_id' => $sharingTrip->id,
            'pax' => 1,
            'customer_name' => 'Budi Santoso',
            'customer_email' => 'customer-private-schedule@test.com',
            'customer_phone' => '081234567890',
            'pickup_location' => 'Stasiun Malang',
        ]);

        $sharingBooking = Booking::where('trip_type', 'sharing')->latest('id')->firstOrFail();
        $sharingStoreRes->assertRedirect(route('pembayaran.mulai', [
            'bookingCode' => $sharingBooking->booking_code,
        ]));

        $this->actingAs($this->customer)
            ->get(route('pembayaran.mulai', ['bookingCode' => $sharingBooking->booking_code]))
            ->assertStatus(200);

        // 5. After Admin ACCs Private Trip schedule, DP payment unlocks on UI and backend
        $this->actingAs($this->superAdmin)->put(
            route('admin.trips.private.update', $privateBooking),
            [
                'private_departure_date' => $depDate->toDateString(),
                'private_return_date' => $retDate->toDateString(),
                'private_schedule_status' => Booking::PRIVATE_SCHEDULE_APPROVED,
                'private_schedule_notes' => 'Jadwal cocok, silakan lanjut bayar DP.',
            ]
        )->assertRedirect();

        $this->actingAs($this->customer)
            ->get(route('customer.bookings.index'))
            ->assertStatus(200)
            ->assertSee(route('pembayaran.mulai', ['bookingCode' => $privateBooking->booking_code, 'stage' => 'dp']), false)
            ->assertDontSee('Menunggu ACC jadwal dari admin sebelum dapat melakukan pembayaran DP.');

        $this->actingAs($this->customer)
            ->get(route('customer.bookings.detail', $privateBooking->booking_code))
            ->assertStatus(200)
            ->assertSee('Bayar DP Sekarang');

        $this->actingAs($this->customer)
            ->get(route('pembayaran.mulai', ['bookingCode' => $privateBooking->booking_code]))
            ->assertStatus(200);
    }
}
