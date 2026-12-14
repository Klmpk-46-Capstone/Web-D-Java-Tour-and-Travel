<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Menyelaraskan status transaksi Xendit, status booking, dan alokasi armada private trip.
 */
class PaymentStatusSynchronizer
{
    public const PAID_STATUSES = [
        'paid',
        'settled',
        'settlement',
        'completed',
        'success',
        'capture',
    ];

    public function sync(Booking $booking, Transaction $transaction, string $remoteStatus): void
    {
        $normalized = strtoupper(trim($remoteStatus));
        $isPaid = in_array($normalized, ['SUCCEEDED', 'PAID', 'SETTLED'], true);
        $isClosed = in_array($normalized, ['FAILED', 'EXPIRED', 'CANCELED', 'CANCELLED'], true);

        DB::transaction(function () use ($booking, $transaction, $normalized, $isPaid, $isClosed) {
            $lockedTransaction = Transaction::whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array(strtolower((string) $lockedTransaction->status), self::PAID_STATUSES, true)) {
                return;
            }

            $lockedBooking = Booking::whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($lockedBooking->booking_status, ['cancelled', 'canceled', 'refund_requested'], true)) {
                Log::warning('Pembaruan pembayaran diterima untuk booking yang dibatalkan atau refund.', [
                    'booking_id' => $lockedBooking->id,
                    'transaction_id' => $lockedTransaction->id,
                ]);

                return;
            }

            if ($isPaid) {
                $lockedTransaction->forceFill([
                    'status' => 'paid',
                    'paid_at' => now(),
                ])->save();

                $paidStages = $lockedBooking->transactions()
                    ->whereIn('status', self::PAID_STATUSES)
                    ->pluck('payment_stage')
                    ->map(fn ($stage) => strtolower((string) $stage));

                $dpPaid = $paidStages->contains('dp');
                $pelunasanPaid = $paidStages->contains('pelunasan');

                if ($dpPaid && $pelunasanPaid) {
                    $lockedBooking->payment_status = 'paid';
                    $lockedBooking->booking_status = 'confirmed';
                } elseif ($dpPaid) {
                    $lockedBooking->payment_status = 'partial';
                    $lockedBooking->booking_status = 'confirmed';
                } else {
                    $lockedBooking->payment_status = (int) $lockedTransaction->amount >= (int) $lockedBooking->total_price
                        ? 'paid'
                        : 'partial';
                    $lockedBooking->booking_status = 'confirmed';
                }

                $lockedBooking->save();

                // Private trip: plat dialokasikan otomatis begitu DP berhasil, sama seperti
                // trip sharing yang platnya menempel pada batch.
                if (
                    in_array($lockedBooking->payment_status, ['partial', 'paid'], true)
                    && $lockedBooking->isPrivateTrip()
                    && ! $lockedBooking->vehicle_unit_id
                ) {
                    $unit = app(FleetAvailability::class)->allocateForPrivateBooking($lockedBooking);

                    if (! $unit) {
                        Log::warning('Plat private trip belum bisa dialokasikan otomatis.', [
                            'booking_code' => $lockedBooking->booking_code,
                            'pax' => $lockedBooking->pax,
                        ]);
                    }
                }

                return;
            }

            if ($isClosed) {
                $lockedTransaction->forceFill([
                    'status' => $normalized === 'CANCELLED' ? 'canceled' : strtolower($normalized),
                ])->save();
            }
        });
    }
}
