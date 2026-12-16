<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use App\Models\Refund;
use App\Models\Review;
use App\Models\Transaction;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardRealtimeTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'email' => 'admin-dash@test.com',
        ]);

        $this->customer = User::factory()->create([
            'role' => 'customer',
            'name' => 'Rina Kusuma',
            'email' => 'rina@test.com',
        ]);
    }

    public function test_dashboard_renders_zero_and_honest_empty_states_without_dummy_data(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Rp 0');
        $response->assertSee('Belum ada pemesanan paket');
        $response->assertSee('Belum ada ulasan');
        $response->assertSee('Semua Aman');
        $response->assertSee('Monitor Keberangkatan H-1');
        $response->assertSee('Operasional Terkendali');

        // Pastikan dummy lama sudah benar-benar hilang
        $response->assertDontSee('Status Cuaca Maritim BMKG');
        $response->assertDontSee('Target Q4');
        $response->assertDontSee('4.9');
    }

    public function test_dashboard_displays_realtime_revenue_service_breakdown_reviews_actions_and_departures(): void
    {
        $package = Package::create([
            'name' => 'Bromo Gold Sunrise',
            'slug' => 'bromo-gold-sunrise',
            'category' => 'Mountain Trekking & Sunrise',
            'route_type' => 'bromo',
            'duration' => '2 Hari 1 Malam',
            'price' => 600000,
            'is_active' => true,
        ]);

        $vehicle = Vehicle::create([
            'name' => 'Toyota Innova Reborn',
            'slug' => 'toyota-innova-reborn',
            'category' => 'mpv',
            'seats' => 6,
            'luggage_capacity' => 4,
            'transmission' => 'Automatic',
            'price_per_day' => 800000,
            'is_active' => true,
        ]);

        $today = Carbon::today();
        $tomorrow = Carbon::tomorrow();

        $tripToday = Trip::create([
            'package_id' => $package->id,
            'batch_name' => 'Batch Bromo Today',
            'departure_date' => $today->toDateString(),
            'return_date' => $tomorrow->toDateString(),
            'quota' => 10,
            'booked_seats' => 3,
            'status' => 'available',
            'driver_name' => 'Pak Hendra',
        ]);

        // 1. Sharing booking (DP paid Rp 540.000 + Pelunasan paid Rp 1.260.000 = Rp 1.800.000)
        $sharingBooking = Booking::create([
            'booking_code' => 'DJV-SH-101',
            'user_id' => $this->customer->id,
            'trip_id' => $tripToday->id,
            'package_id' => $package->id,
            'trip_type' => 'sharing',
            'pax' => 3,
            'customer_name' => 'Rina Kusuma',
            'customer_email' => 'rina@test.com',
            'customer_phone' => '08123456789',
            'total_price' => 1800000,
            'payment_status' => 'paid',
            'booking_status' => 'confirmed',
        ]);

        Transaction::create([
            'booking_id' => $sharingBooking->id,
            'transaction_code' => 'TRX-DP-1',
            'amount' => 540000,
            'payment_method' => 'QRIS',
            'payment_stage' => 'dp',
            'status' => 'success',
            'paid_at' => now(),
        ]);

        Transaction::create([
            'booking_id' => $sharingBooking->id,
            'transaction_code' => 'TRX-LN-1',
            'amount' => 1260000,
            'payment_method' => 'QRIS',
            'payment_stage' => 'pelunasan',
            'status' => 'success',
            'paid_at' => now(),
        ]);

        // 2. Approved Private booking departing tomorrow (H-1)
        Booking::create([
            'booking_code' => 'DJV-PR-ACC',
            'user_id' => $this->customer->id,
            'package_id' => $package->id,
            'trip_type' => 'private',
            'private_departure_date' => $tomorrow->toDateString(),
            'private_return_date' => $tomorrow->copy()->addDay()->toDateString(),
            'private_schedule_status' => Booking::PRIVATE_SCHEDULE_APPROVED,
            'pax' => 2,
            'customer_name' => 'Andi Pratama',
            'customer_email' => 'andi@test.com',
            'customer_phone' => '082233445566',
            'pickup_location' => 'Hotel Tugu',
            'total_price' => 2200000,
            'payment_status' => 'pending',
            'booking_status' => 'pending',
        ]);

        // 3. Unapproved Private booking waiting ACC (must NOT appear as departing in monitor)
        Booking::create([
            'booking_code' => 'DJV-PR-WAIT',
            'user_id' => $this->customer->id,
            'package_id' => $package->id,
            'trip_type' => 'private',
            'private_departure_date' => $tomorrow->toDateString(),
            'private_return_date' => $tomorrow->copy()->addDay()->toDateString(),
            'private_schedule_status' => Booking::PRIVATE_SCHEDULE_PENDING,
            'pax' => 4,
            'customer_name' => 'Dina Sari',
            'customer_email' => 'dina@test.com',
            'customer_phone' => '083344556677',
            'total_price' => 3000000,
            'payment_status' => 'pending',
            'booking_status' => 'pending',
        ]);

        // 4. Sewa Armada booking (DP paid Rp 240.000)
        $armadaBooking = Booking::create([
            'booking_code' => 'DJV-ARM-1',
            'user_id' => $this->customer->id,
            'vehicle_id' => $vehicle->id,
            'rental_date' => $tomorrow->toDateString(),
            'pax' => 5,
            'duration' => 1,
            'customer_name' => 'Budi Arma',
            'customer_email' => 'budi@test.com',
            'customer_phone' => '085566778899',
            'pickup_location' => 'Bandara Juanda',
            'total_price' => 800000,
            'payment_status' => 'partial',
            'booking_status' => 'confirmed',
        ]);

        Transaction::create([
            'booking_id' => $armadaBooking->id,
            'transaction_code' => 'TRX-ARM-DP',
            'amount' => 240000,
            'payment_method' => 'BCA',
            'payment_stage' => 'dp',
            'status' => 'success',
            'paid_at' => now(),
        ]);

        // 5. Real approved Review
        Review::create([
            'booking_id' => $sharingBooking->id,
            'package_id' => $package->id,
            'user_id' => $this->customer->id,
            'customer_name' => 'Rina Kusuma',
            'rating' => 4,
            'comment' => 'Sangat teratur dan tepat waktu.',
            'is_approved' => true,
            'is_hidden' => false,
        ]);

        // 6. Real pending Refund
        Refund::create([
            'booking_id' => $armadaBooking->id,
            'refund_code' => 'RFD-001',
            'reason' => 'Perubahan rencana',
            'amount' => 240000,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));

        $response->assertOk();
        // Total actual revenue: 540.000 + 1.260.000 + 240.000 = Rp 2.040.000
        $response->assertSee('Rp 2.040.000');
        // DP Masuk: 540.000 + 240.000 = Rp 780.000; Pelunasan: Rp 1.260.000
        $response->assertSee('Rp 780.000');
        $response->assertSee('Rp 1.260.000');
        // Total Pax: 3 + 2 + 4 + 5 = 14 Pax
        $response->assertSee('14');
        // Top Package + real 4.0 rating (1 Ulasan)
        $response->assertSee('Bromo Gold Sunrise');
        $response->assertSee('4.0');
        $response->assertSee('(1 Ulasan)');
        // Pending refund & Private Trip waiting ACC
        $response->assertSee('Rp 240.000');
        // Departures today & tomorrow H-1 include Pak Hendra, DJV-PR-ACC, and DJV-ARM-1
        $response->assertSee('Pak Hendra');
        $response->assertSee('DJV-PR-ACC');
        $response->assertSee('DJV-ARM-1');
    }

    public function test_period_filter_csv_export_and_pdf_summary_reflect_filtered_database_data(): void
    {
        $package = Package::create([
            'name' => 'Ijen Blue Fire Expedition',
            'slug' => 'ijen-blue-fire',
            'category' => 'Mountain Trekking & Sunrise',
            'route_type' => 'ijen',
            'duration' => '2 Hari 1 Malam',
            'price' => 500000,
            'is_active' => true,
        ]);

        // Recent booking (today)
        $recent = Booking::create([
            'booking_code' => 'DJV-NEW-7D',
            'user_id' => $this->customer->id,
            'package_id' => $package->id,
            'trip_type' => 'sharing',
            'pax' => 2,
            'customer_name' => 'Rina Terbaru',
            'customer_email' => 'new@test.com',
            'customer_phone' => '0811111111',
            'total_price' => 1000000,
            'payment_status' => 'paid',
            'booking_status' => 'confirmed',
        ]);

        // Old booking (20 days ago)
        $old = Booking::create([
            'booking_code' => 'DJV-OLD-20D',
            'user_id' => $this->customer->id,
            'package_id' => $package->id,
            'trip_type' => 'sharing',
            'pax' => 3,
            'customer_name' => 'Tamu Lama',
            'customer_email' => 'old@test.com',
            'customer_phone' => '0822222222',
            'total_price' => 1500000,
            'payment_status' => 'paid',
            'booking_status' => 'confirmed',
        ]);
        Booking::whereKey($old->id)->update(['created_at' => Carbon::now()->subDays(20)]);

        // Filter 7 hari terakhir hanya memuat DJV-NEW-7D
        $res7 = $this->actingAs($this->superAdmin)->get(route('admin.dashboard', ['period' => '7']));
        $res7->assertOk();
        $res7->assertSee('DJV-NEW-7D');
        $res7->assertDontSee('DJV-OLD-20D');

        // Export CSV periode 7 hari
        $csvRes = $this->actingAs($this->superAdmin)->get(route('admin.dashboard.export-csv', ['period' => '7']));
        $csvRes->assertOk();
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString('DJV-NEW-7D', $csvContent);
        $this->assertStringNotContainsString('DJV-OLD-20D', $csvContent);

        // Summary PDF view periode 7 hari
        $pdfRes = $this->actingAs($this->superAdmin)->get(route('admin.dashboard.summary-pdf', ['period' => '7']));
        $pdfRes->assertOk();
        $pdfRes->assertSee('7 Hari Terakhir');
        $pdfRes->assertSee('DJV-NEW-7D');
        $pdfRes->assertDontSee('DJV-OLD-20D');
    }
}
