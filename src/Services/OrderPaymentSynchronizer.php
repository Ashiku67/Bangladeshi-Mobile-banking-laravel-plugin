<?php

namespace Ashikul\BangladeshMfs\Services;

use Ashikul\BangladeshMfs\Models\MfsTransaction;
use Ashikul\BangladeshMfs\Support\MfsConfig;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class OrderPaymentSynchronizer
{

    /**
     * Reconcile MFS verification records when a payment is accepted/rejected
     * directly from Botble's native order/payment screen.
     */
    public function reconcileFromNativePayments(?int $onlyOrderId = null): int
    {
        if (! Schema::hasTable('payments') || ! Schema::hasTable('bd_mfs_transactions')) {
            return 0;
        }

        $paymentColumns = Schema::getColumnListing('payments');
        if (! in_array('order_id', $paymentColumns, true) || ! in_array('status', $paymentColumns, true)) {
            return 0;
        }

        $query = MfsTransaction::query()
            ->whereNotNull('transaction_id')
            ->where('transaction_id', '!=', '');

        if ($onlyOrderId !== null) {
            $query->where(function ($builder) use ($onlyOrderId): void {
                $builder->where('order_reference', (string) $onlyOrderId)
                    ->orWhere('order_reference', $onlyOrderId);
            });
        }

        $updated = 0;

        $query->orderBy('id')->chunkById(100, function ($transactions) use (&$updated): void {
            foreach ($transactions as $transaction) {
                $orderId = $this->resolveOrderId($transaction->order_reference);
                if ($orderId === null) {
                    continue;
                }

                $nativeStatus = DB::table('payments')
                    ->where('order_id', $orderId)
                    ->orderByDesc('id')
                    ->value('status');

                $nativeStatus = strtolower(MfsConfig::scalar($nativeStatus));

                if (in_array($nativeStatus, ['completed', 'complete', 'paid', 'approved', 'success', 'successful'], true)) {
                    if ($transaction->status === 'paid') {
                        continue;
                    }
                    $transaction->forceFill([
                        'status' => 'paid',
                        'verified_at' => $transaction->verified_at ?: now(),
                    ])->save();
                    $updated++;
                    continue;
                }

                if (in_array($nativeStatus, ['refunded', 'refund', 'partially_refunded', 'partial_refund'], true)) {
                    if ($transaction->status !== 'refunded') {
                        $transaction->forceFill([
                            'status' => 'refunded',
                            'verified_at' => $transaction->verified_at ?: now(),
                        ])->save();
                        $updated++;
                    }
                    continue;
                }

                if (in_array($nativeStatus, ['failed', 'rejected', 'cancelled', 'canceled'], true)) {
                    if ($transaction->status === 'rejected') {
                        continue;
                    }
                    $transaction->forceFill([
                        'status' => 'rejected',
                        'verified_at' => $transaction->verified_at ?: now(),
                    ])->save();
                    $updated++;
                }
            }
        });

        return $updated;
    }

    public function markPending(MfsTransaction $transaction): void
    {
        $this->synchronize($transaction, 'pending');
    }

    public function markPaid(MfsTransaction $transaction): void
    {
        $this->synchronize($transaction, 'completed');
    }

    public function markFailed(MfsTransaction $transaction): void
    {
        $this->synchronize($transaction, 'failed');
    }

    public function markRefunded(MfsTransaction $transaction): void
    {
        $this->synchronize($transaction, 'refunded');
    }

    private function synchronize(MfsTransaction $transaction, string $paymentStatus): void
    {
        $orderId = $this->resolveOrderId($transaction->order_reference);

        if ($orderId === null) {
            throw new RuntimeException('The related Botble order could not be found. Please keep the payment pending and contact support.');
        }

        DB::transaction(function () use ($transaction, $orderId, $paymentStatus): void {
            $paymentId = $this->upsertPayment($transaction, $orderId, $paymentStatus);
            $this->finalizeOrder($orderId, $paymentId, $paymentStatus);
        });
    }

    private function resolveOrderId(mixed $reference): ?int
    {
        if (! Schema::hasTable('ec_orders')) {
            return null;
        }

        $reference = MfsConfig::scalar($reference);
        if ($reference === '') {
            return null;
        }

        if (ctype_digit($reference)) {
            $id = (int) $reference;
            if (DB::table('ec_orders')->where('id', $id)->exists()) {
                return $id;
            }
        }

        foreach (['code', 'order_code', 'token'] as $column) {
            if (Schema::hasColumn('ec_orders', $column)) {
                $id = DB::table('ec_orders')->where($column, $reference)->value('id');
                if ($id) {
                    return (int) $id;
                }
            }
        }

        return null;
    }

    private function upsertPayment(MfsTransaction $transaction, int $orderId, string $status): ?int
    {
        if (! Schema::hasTable('payments')) {
            return null;
        }

        $columns = Schema::getColumnListing('payments');
        $payload = is_array($transaction->request_payload) ? $transaction->request_payload : [];
        $now = now();

        $data = [
            'currency' => $transaction->currency ?: 'BDT',
            'charge_id' => $transaction->transaction_id ?: $transaction->charge_id,
            'payment_channel' => MfsConfig::paymentMethodName($transaction->payment_method),
            'description' => sprintf('%s payment for order #%d', MfsConfig::displayName($transaction->payment_method), $orderId),
            'amount' => (float) $transaction->payable_amount,
            'order_id' => $orderId,
            'status' => $status,
            'payment_type' => 'direct',
            'customer_id' => $this->payloadScalar($payload, ['customer_id', 'customer.id']),
            'customer_type' => $this->payloadScalar($payload, ['customer_type']),
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $data = array_intersect_key($data, array_flip($columns));

        $query = DB::table('payments');
        $existing = null;

        if (in_array('order_id', $columns, true)) {
            $existing = $query->where('order_id', $orderId)->orderByDesc('id')->first();
        }

        if (! $existing && in_array('charge_id', $columns, true)) {
            foreach (array_filter([$transaction->transaction_id, $transaction->charge_id]) as $chargeId) {
                $existing = DB::table('payments')->where('charge_id', $chargeId)->orderByDesc('id')->first();
                if ($existing) {
                    break;
                }
            }
        }

        if ($existing) {
            unset($data['created_at']);
            DB::table('payments')->where('id', $existing->id)->update($data);
            return (int) $existing->id;
        }

        try {
            return (int) DB::table('payments')->insertGetId($data);
        } catch (Throwable $exception) {
            report($exception);

            // Some Botble builds add required columns with defaults unavailable to plugins.
            // The order can still be finalized; admin can inspect the MFS verification record.
            return null;
        }
    }

    private function finalizeOrder(int $orderId, ?int $paymentId, string $paymentStatus): void
    {
        $columns = Schema::getColumnListing('ec_orders');
        $updates = [];

        if (in_array('is_finished', $columns, true)) {
            $updates['is_finished'] = 1;
        }

        if ($paymentId !== null && in_array('payment_id', $columns, true)) {
            $updates['payment_id'] = $paymentId;
        }

        // Do not mark fulfilment as completed merely because payment was approved.
        // New paid orders should remain available for normal processing/shipping.
        if (in_array('status', $columns, true)) {
            $current = DB::table('ec_orders')->where('id', $orderId)->value('status');
            if ($current === null || $current === '' || $current === 'incomplete') {
                $updates['status'] = 'pending';
            }
        }

        if (in_array('updated_at', $columns, true)) {
            $updates['updated_at'] = now();
        }

        if ($updates !== []) {
            DB::table('ec_orders')->where('id', $orderId)->update($updates);
        }
    }

    private function payloadScalar(array $payload, array $keys): mixed
    {
        foreach ($keys as $key) {
            $value = data_get($payload, $key);
            if (is_scalar($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }
}
