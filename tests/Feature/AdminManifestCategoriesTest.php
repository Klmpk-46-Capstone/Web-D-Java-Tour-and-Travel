<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManifestCategoriesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Package $package;
    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin_ops']);
        $this->package = Package::create([
            'name' => 'Bromo Sunrise Private',
            'slug' => 'bromo-sunrise-private',
            'category' => 'Wisata Gunung',
            'route_type' => 'gunung',
            'duration' => '2 Hari 1 Malam',
            'price' => 1500000,
            'is_active' => true,
        ]);
        $this->vehicle = Vehicle::create([
            'name' => 'Innova Zenix',
            'slug' => 'innova-zenix',
            'category' => 'MPV',
            'seats' => 6,
            'plate_number' => 'N 1 AB',
            'is_active' => true,
        ]);
    }

    private function privateBooking(string $code, string $name, array $extra = []): Booking
    {
        return Booking::create(array_merge([
            'booking_code' => $code,
            'trip_type' => 'private',
            'package_id' => $this->package->id,
            'private_departure_date' => Carbon::now()->addDays(10),
            'private_return_date' => Carbon::now()->addDays(11),
            'private_schedule_status' => Booking::PRIVATE_SCHEDULE_APPROVED,
            'customer_name' => $name,
            'customer_email' => strtolower(str_replace(' ', '', $name)) . '@example.com',
            'customer_phone' => '08123456789',
            'pax' => 3,
            'total_price' => 4500000,
            'down_payment' => 1350000,
            'payment_status' => 'partial',
            'booking_status' => 'confirmed',
        ], $extra));
    }

    private function rentalBooking(string $code, string $name): Booking
    {
        return Booking::create([
            'booking_code' => $code,
            'trip_type' => 'sharing',
            'vehicle_id' => $this->vehicle->id,
            'rental_date' => Carbon::now()->addDays(3),
            'duration' => 2,
            'rental_option' => 'with_driver',
            'customer_name' => $name,
            'customer_email' => 'sewa@example.com',
            'customer_phone' => '08111222333',
            'pax' => 4,
            'total_price' => 2000000,
            'payment_status' => 'paid',
            'booking_status' => 'confirmed',
        ]);
    }

    public function test_manifest_lists_private_and_rental_orders_per_category(): void
    {
        $this->privateBooking('DJT-PRV-1', 'Andi Private');
        $this->rentalBooking('DJT-RNT-1', 'Budi Sewa');

        $this->actingAs($this->admin)->get('/admin/manifest?category=private')
            ->assertOk()
            ->assertSee('Andi Private')
            ->assertSee('DJT-PRV-1')
            ->assertDontSee('DJT-RNT-1');

        $this->actingAs($this->admin)->get('/admin/manifest?category=armada')
            ->assertOk()
            ->assertSee('Budi Sewa')
            ->assertSee('Innova Zenix')
            ->assertDontSee('DJT-PRV-1');
    }

    public function test_manifest_category_search_and_selected_order(): void
    {
        $this->privateBooking('DJT-PRV-1', 'Andi Private');
        $second = $this->privateBooking('DJT-PRV-2', 'Citra Eksklusif');

        $this->actingAs($this->admin)->get('/admin/manifest?category=private&q=Citra')
            ->assertOk()
            ->assertSee('Citra Eksklusif')
            ->assertSee('1 order ·');

        $this->actingAs($this->admin)->get('/admin/manifest?category=private&booking_id=' . $second->id)
            ->assertOk()
            ->assertSee('Citra Eksklusif (Peserta 2)');
    }

    public function test_check_in_private_requires_schedule_approval_and_keeps_category(): void
    {
        $pending = $this->privateBooking('DJT-PRV-3', 'Dewi Pending', [
            'private_schedule_status' => Booking::PRIVATE_SCHEDULE_PENDING,
        ]);

        $this->actingAs($this->admin)
            ->post('/admin/manifest/' . $pending->id . '/check-in', ['category' => 'private'])
            ->assertRedirect(route('admin.manifest.index', ['category' => 'private', 'booking_id' => $pending->id]))
            ->assertSessionHas('error');
        $this->assertNull($pending->fresh()->checked_in_at);

        $pending->update(['private_schedule_status' => Booking::PRIVATE_SCHEDULE_APPROVED]);
        $this->actingAs($this->admin)
            ->post('/admin/manifest/' . $pending->id . '/check-in', ['category' => 'private'])
            ->assertSessionHas('success');
        $this->assertNotNull($pending->fresh()->checked_in_at);
    }

    public function test_rental_order_check_in_and_export(): void
    {
        $rental = $this->rentalBooking('DJT-RNT-2', 'Eko Rental');

        $this->actingAs($this->admin)
            ->post('/admin/manifest/' . $rental->id . '/check-in', ['category' => 'armada'])
            ->assertSessionHas('success');
        $this->assertNotNull($rental->fresh()->checked_in_at);

        $export = $this->actingAs($this->admin)->get('/admin/manifest/export?booking_id=' . $rental->id);
        $export->assertOk();
        ob_start();
        $export->sendContent();
        $csv = ob_get_clean();
        $this->assertStringContainsString('DJT-RNT-2', $csv);
        $this->assertStringContainsString('Eko Rental', $csv);
    }

    public function test_reports_show_real_channel_data_without_dummy_text(): void
    {
        $booking = $this->rentalBooking('DJT-RNT-3', 'Fani Laporan');
        Transaction::create([
            'transaction_code' => 'INV-LIVE-1',
            'booking_id' => $booking->id,
            'amount' => 2000000,
            'payment_method' => 'BCA Virtual Account',
            'status' => 'success',
            'paid_at' => Carbon::now(),
        ]);
        Transaction::create([
            'transaction_code' => 'INV-LIVE-2',
            'booking_id' => $booking->id,
            'amount' => 500000,
            'payment_method' => 'QRIS',
            'status' => 'pending',
        ]);

        $super = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($super)->get('/admin/reports')
            ->assertOk()
            ->assertSee('INV-LIVE-1')
            ->assertSee('Rp 2.000.000')
            ->assertSee('1 invoice')
            ->assertDontSee('Rp 600.000')
            ->assertDontSee('04j 12m')
            ->assertDontSee('Match (100%)');
    }

    public function test_past_rental_order_is_visible_in_dropdown_and_list(): void
    {
        $past = $this->rentalBooking('DJT-RNT-OLD', 'Gita Lampau');
        $past->update(['rental_date' => Carbon::now()->subDays(20)]);

        $this->actingAs($this->admin)->get('/admin/manifest?category=armada')
            ->assertOk()
            ->assertSee('Sudah Lewat (1)')
            ->assertSee('Gita Lampau')
            ->assertSee('DJT-RNT-OLD')
            ->assertSee('Lembar Sopir');
    }

    public function test_trip_page_has_working_add_trip_modal(): void
    {
        $super = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($super)->get('/admin/trips')
            ->assertOk()
            ->assertSee('id="modalQuickTrip"', false);

        $this->actingAs($super)->post('/admin/trips', [
            'departure_time' => '07:00',
            'package_id' => $this->package->id,
            'batch_name' => 'Batch Modal',
            'departure_date' => Carbon::now()->addDays(14)->toDateString(),
            'quota' => 12,
        ])->assertRedirect();

        $this->assertDatabaseHas('trips', ['batch_name' => 'Batch Modal', 'quota' => 12]);
    }

    public function test_trip_detail_page_and_required_departure_time(): void
    {
        $super = User::factory()->create(['role' => 'super_admin']);
        $payload = [
            'package_id' => $this->package->id,
            'batch_name' => 'Batch Detail',
            'departure_date' => Carbon::now()->addDays(20)->toDateString(),
            'quota' => 10,
        ];

        $this->actingAs($super)->post('/admin/trips', $payload)->assertSessionHasErrors('departure_time');
        $this->actingAs($super)->post('/admin/trips', $payload + ['departure_time' => '09:30'])->assertSessionHasNoErrors();

        $trip = \App\Models\Trip::where('batch_name', 'Batch Detail')->firstOrFail();
        $this->assertSame('09:30', $trip->departure_time);

        $this->actingAs($super)->get(route('admin.trips.show', $trip))
            ->assertOk()
            ->assertSee('Batch Detail')
            ->assertSee('data-time-picker', false)
            ->assertSee('Kembali ke Kalender');
    }

    public function test_ledger_page_statistics_and_exports(): void
    {
        $booking = $this->rentalBooking('DJT-RNT-9', 'Hana Ledger');
        Transaction::create([
            'transaction_code' => 'INV-LDG-1', 'booking_id' => $booking->id, 'amount' => 2000000,
            'payment_method' => 'BCA Virtual Account', 'status' => 'success', 'paid_at' => Carbon::now(),
        ]);
        $super = User::factory()->create(['role' => 'super_admin']);

        foreach (['bulanan', 'mingguan'] as $view) {
            $this->actingAs($super)->get('/admin/reports/ledger?view=' . $view)
                ->assertOk()->assertSee('INV-LDG-1')->assertSee('Buku Besar Keuangan')->assertSee('Rp 2.000.000');
        }

        $csv = $this->actingAs($super)->get('/admin/reports/ledger/export?format=csv');
        $csv->assertOk();
        ob_start(); $csv->sendContent(); $body = ob_get_clean();
        $this->assertStringContainsString('INV-LDG-1', $body);

        $xlsx = $this->actingAs($super)->get('/admin/reports/ledger/export?format=xlsx');
        $xlsx->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $xlsx->headers->get('Content-Type'));
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($xlsx->baseResponse->getFile()->getPathname()) === true);
        $this->assertStringContainsString('INV-LDG-1', $zip->getFromName('xl/worksheets/sheet1.xml'));

        $this->actingAs($super)->get('/admin/reports')->assertOk()
            ->assertDontSee('Filter Lanjutan')->assertSee(route('admin.reports.ledger'), false);
    }

    public function test_manifest_export_excel_and_csv(): void
    {
        $rental = $this->rentalBooking('DJT-RNT-8', 'Ika Export');

        $x = $this->actingAs($this->admin)->get('/admin/manifest/export?booking_id=' . $rental->id . '&format=xlsx');
        $x->assertOk();
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($x->baseResponse->getFile()->getPathname()) === true);
        $this->assertStringContainsString('Ika Export', $zip->getFromName('xl/worksheets/sheet1.xml'));
    }
}
