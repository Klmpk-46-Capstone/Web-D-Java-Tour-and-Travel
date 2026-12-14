<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleUnit;
use App\Services\XenditPaymentService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class XenditPaymentAndAdminNavbarTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_navbar_does_not_render_buat_trip_baru_button(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringNotContainsString('Buat Trip Baru', $this->extractTag($html, 'header'));
        $this->assertStringNotContainsString('Buat Trip Baru', $this->extractTag($html, 'aside'));
    }

    private function extractTag(string $html, string $tag): string
    {
        if (preg_match('/<' . $tag . '\b[^>]*>.*?<\/' . $tag . '>/s', $html, $matches)) {
            return $matches[0];
        }

        return '';
    }

    public function test_ovo_payment_normalizes_indonesian_phone_to_e164_and_sends_return_urls(): void
    {
        config()->set('services.xendit.secret_key', 'xnd_development_test_key');
        config()->set('services.xendit.base_url', 'https://api.xendit.co');

        Http::fake([
            'https://api.xendit.co/v3/payment_requests' => Http::response([
                'payment_request_id' => 'pr-test-ovo-001',
                'reference_id' => 'DJT-OVO1-DP-1',
                'status' => 'REQUIRES_ACTION',
                'actions' => [
                    ['type' => 'REDIRECT_CUSTOMER', 'value' => 'https://checkout.xendit.co/ovo-test'],
                ],
            ], 200),
        ]);

        $customer = User::factory()->create(['role' => 'customer']);
        $booking = $this->makeBooking($customer, '081234567890');

        $response = $this->actingAs($customer)->post(
            route('pembayaran.buat', ['bookingCode' => $booking->booking_code]),
            ['channel_code' => 'OVO']
        );

        $response->assertRedirect();

        Http::assertSent(function ($request) {
            $data = $request->data();

            return ($data['channel_code'] ?? null) === 'OVO'
                && ($data['channel_properties']['account_mobile_number'] ?? null) === '+6281234567890'
                && ! empty($data['channel_properties']['success_return_url'])
                && ! empty($data['channel_properties']['failure_return_url']);
        });
    }

    public function test_expired_xendit_transaction_allows_selecting_new_payment_method(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $booking = $this->makeBooking($customer, '081234567890');

        $booking->transactions()->create([
            'transaction_code' => 'TRX-EXPIRED-001',
            'amount' => 300000,
            'payment_method' => 'QRIS',
            'payment_channel' => 'QRIS',
            'payment_stage' => 'dp',
            'xendit_payment_request_id' => 'pr-expired-001',
            'status' => 'expired',
        ]);

        $response = $this->actingAs($customer)->get(
            route('pembayaran.mulai', ['bookingCode' => $booking->booking_code])
        );

        $response->assertOk();
        $response->assertSee('Lanjutkan Pembayaran');
    }

    public function test_missing_xendit_secret_key_shows_clear_diagnostic_in_debug_mode(): void
    {
        config()->set('services.xendit.secret_key', null);
        config()->set('app.debug', true);

        $customer = User::factory()->create(['role' => 'customer']);
        $booking = $this->makeBooking($customer, '081234567890');

        $response = $this->actingAs($customer)->post(
            route('pembayaran.buat', ['bookingCode' => $booking->booking_code]),
            ['channel_code' => 'QRIS']
        );

        $response->assertRedirect();
        $response->assertSessionHas('error', function (string $message) {
            return str_contains($message, 'XENDIT_SECRET_KEY');
        });
    }

    public function test_xendit_v3_webhook_confirms_dp_and_allocates_private_vehicle_unit(): void
    {
        config()->set('services.xendit.callback_token', 'test-callback-token');

        $vehicle = Vehicle::create([
            'name' => 'Innova Webhook',
            'slug' => 'innova-webhook',
            'category' => 'mpv',
            'seats' => 7,
            'price_per_day' => 500000,
            'is_active' => true,
        ]);

        VehicleUnit::create([
            'vehicle_id' => $vehicle->id,
            'plate_number' => 'N 9999 WH',
            'status' => VehicleUnit::STATUS_ACTIVE,
        ]);

        $customer = User::factory()->create(['role' => 'customer']);
        $booking = $this->makeBooking($customer, '081234567890', isPrivate: true);

        $booking->transactions()->create([
            'transaction_code' => 'TRX-WH-001',
            'amount' => 300000,
            'payment_method' => 'QRIS',
            'payment_channel' => 'QRIS',
            'payment_stage' => 'dp',
            'xendit_payment_request_id' => 'pr-wh-001',
            'external_id' => 'DJT-WH-DP-1',
            'status' => 'pending',
        ]);

        $response = $this->withHeaders([
            'x-callback-token' => 'test-callback-token',
        ])->postJson('/api/webhooks/xendit', [
            'event' => 'payment.succeeded',
            'data' => [
                'payment_request_id' => 'pr-wh-001',
                'reference_id' => 'DJT-WH-DP-1',
                'status' => 'SUCCEEDED',
                'request_amount' => 300000,
            ],
        ]);

        $response->assertOk();

        $booking->refresh();
        $this->assertSame('partial', $booking->payment_status);
        $this->assertSame('confirmed', $booking->booking_status);
        $this->assertNotNull($booking->vehicle_unit_id);
        $this->assertSame('N 9999 WH', $booking->revealed_plate);
    }

    private function makeBooking(User $customer, string $phone, bool $isPrivate = false): Booking
    {
        $package = Package::create([
            'name' => 'Paket Uji Xendit ' . uniqid(),
            'slug' => 'paket-uji-xendit-' . uniqid(),
            'category' => 'Wisata Alam',
            'route_type' => 'gunung',
            'duration' => '2 Hari 1 Malam',
            'price' => 500000,
            'is_active' => true,
        ]);

        return Booking::create([
            'booking_code' => 'DJT-' . strtoupper(uniqid()),
            'user_id' => $customer->id,
            'package_id' => $package->id,
            'trip_type' => $isPrivate ? 'private' : 'sharing',
            'private_departure_date' => $isPrivate ? Carbon::today()->addDays(12) : null,
            'private_return_date' => $isPrivate ? Carbon::today()->addDays(13) : null,
            'duration' => 2,
            'pax' => 2,
            'customer_name' => 'Test Pelanggan',
            'customer_email' => 'pelanggan@example.com',
            'customer_phone' => $phone,
            'total_price' => 1000000,
            'down_payment' => 300000,
            'payment_method' => 'Xendit',
            'payment_status' => 'pending',
            'booking_status' => 'pending',
        ]);
    }
}
