<?php

namespace App\Http\Controllers\Pembayaran;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\PaymentStatusSynchronizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class XenditWebhookController extends Controller
{
    /**
     * Memproses notifikasi pembayaran dari Xendit (Payment Request v3 dan Invoice legacy).
     */
    public function handle(Request $request, PaymentStatusSynchronizer $synchronizer): JsonResponse
    {
        $callbackToken = (string) config('services.xendit.callback_token');
        $receivedToken = (string) $request->header('x-callback-token', '');

        if (
            $callbackToken === ''
            || $receivedToken === ''
            || ! hash_equals($callbackToken, $receivedToken)
        ) {
            Log::warning('Callback Xendit ditolak karena token tidak valid.');

            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        if ($request->has('data') && is_array($request->input('data'))) {
            $payload = $request->validate([
                'event' => ['nullable', 'string', 'max:100'],
                'data.payment_request_id' => ['nullable', 'string', 'max:150'],
                'data.id' => ['nullable', 'string', 'max:150'],
                'data.reference_id' => ['required', 'string', 'max:150'],
                'data.status' => ['required', 'string', 'max:50'],
                'data.request_amount' => ['nullable', 'numeric', 'min:0'],
                'data.amount' => ['nullable', 'numeric', 'min:0'],
            ]);

            $data = $payload['data'];
            $remoteId = (string) ($data['payment_request_id'] ?? $data['id'] ?? '');
            if ($remoteId === '') {
                return response()->json(['message' => 'Payment request ID is required.'], 422);
            }

            return $this->finalizeWebhook(
                synchronizer: $synchronizer,
                idColumn: 'xendit_payment_request_id',
                remoteId: $remoteId,
                referenceId: (string) $data['reference_id'],
                remoteStatus: strtoupper((string) $data['status']),
                reportedAmount: (int) ($data['request_amount'] ?? $data['amount'] ?? 0),
                paidStatuses: ['SUCCEEDED', 'PAID', 'SETTLED'],
                mismatchMessage: 'Payment request mismatch.',
            );
        }

        $payload = $request->validate([
            'id' => ['required', 'string', 'max:150'],
            'external_id' => ['required', 'string', 'max:150'],
            'status' => ['required', 'string', 'in:PAID,SETTLED,EXPIRED'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        return $this->finalizeWebhook(
            synchronizer: $synchronizer,
            idColumn: 'xendit_invoice_id',
            remoteId: (string) $payload['id'],
            referenceId: (string) $payload['external_id'],
            remoteStatus: strtoupper((string) $payload['status']),
            reportedAmount: (int) ($payload['paid_amount'] ?? $payload['amount'] ?? 0),
            paidStatuses: ['PAID', 'SETTLED'],
            mismatchMessage: 'Invoice mismatch.',
        );
    }

    /**
     * Memverifikasi kecocokan transaksi dan nominal lalu menyelaraskan status pembayaran.
     *
     * @param  array<int, string>  $paidStatuses
     */
    private function finalizeWebhook(
        PaymentStatusSynchronizer $synchronizer,
        string $idColumn,
        string $remoteId,
        string $referenceId,
        string $remoteStatus,
        int $reportedAmount,
        array $paidStatuses,
        string $mismatchMessage,
    ): JsonResponse {
        try {
            $transaction = Transaction::query()
                ->where($idColumn, $remoteId)
                ->orWhere('external_id', $referenceId)
                ->first();

            if (! $transaction) {
                Log::warning('Transaksi callback Xendit tidak ditemukan.', [
                    'id_column' => $idColumn,
                    'remote_id' => $remoteId,
                    'reference_id' => $referenceId,
                ]);

                return response()->json(['message' => 'Transaction not found.'], 404);
            }

            $storedId = (string) ($transaction->{$idColumn} ?? '');
            if ($storedId === '' || ! hash_equals($storedId, $remoteId)) {
                Log::warning('ID pembayaran Xendit tidak cocok.', [
                    'transaction_id' => $transaction->id,
                    'id_column' => $idColumn,
                ]);

                return response()->json(['message' => $mismatchMessage], 422);
            }

            $booking = $transaction->booking()->first();
            if (! $booking) {
                return response()->json(['message' => 'Booking not found.'], 404);
            }

            $expectedAmount = (int) $transaction->amount;
            if (in_array($remoteStatus, $paidStatuses, true) && ($expectedAmount < 1 || $reportedAmount !== $expectedAmount)) {
                Log::warning('Nominal callback Xendit tidak cocok.', [
                    'transaction_id' => $transaction->id,
                    'expected_amount' => $expectedAmount,
                    'reported_amount' => $reportedAmount,
                ]);

                return response()->json(['message' => 'Payment amount mismatch.'], 422);
            }

            $synchronizer->sync($booking, $transaction, $remoteStatus);

            return response()->json(['message' => 'Webhook processed.']);
        } catch (Throwable $exception) {
            if ($exception instanceof HttpExceptionInterface) {
                return response()->json(['message' => $exception->getMessage()], $exception->getStatusCode());
            }

            Log::error('Gagal memproses callback Xendit.', [
                'reference_id' => $referenceId,
                'exception' => $exception::class,
            ]);

            return response()->json(['message' => 'Webhook processing failed.'], 500);
        }
    }
}
