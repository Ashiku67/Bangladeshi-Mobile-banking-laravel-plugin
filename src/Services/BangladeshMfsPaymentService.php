<?php

namespace Ashikul\BangladeshMfs\Services;

use Ashikul\BangladeshMfs\Models\MfsTransaction;
use Ashikul\BangladeshMfs\Support\MfsConfig;
use Botble\Payment\Enums\PaymentStatusEnum;
use Botble\Payment\Supports\PaymentHelper;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use RuntimeException;

class BangladeshMfsPaymentService
{
    public function __construct(private readonly MerchantApiService $merchantApi) {}

    public function execute(array $data, string $method): string|array
    {
        if (! in_array($method, MfsConfig::METHODS, true) || ! MfsConfig::enabled($method)) {
            throw new RuntimeException('Selected MFS payment method is not available.');
        }

        $amount = (float) MfsConfig::scalar(Arr::get($data, 'amount', 0), '0');
        $fee = MfsConfig::fee($method, $amount);
        $payable = round($amount + $fee, 2);
        $reference = MfsConfig::scalar(Arr::get($data, 'order_id') ?: Arr::get($data, 'order_reference') ?: Str::uuid());

        $mode = MfsConfig::mode($method);

        // Respect the saved mode exactly. Merchant mode must never silently become personal mode.

        if ($mode === 'personal') {
            // Keep a safe checkout return URL so the customer can go back without losing context.
            if (empty($data['return_url'])) {
                $data['return_url'] = url()->previous();
            }

            $tx = MfsTransaction::create([
                'charge_id' => 'MFS-' . strtoupper(Str::random(12)),
                'order_reference' => $reference,
                'payment_method' => $method,
                'mode' => 'personal',
                'receiver_number' => MfsConfig::get($method, 'personal_number'),
                'order_amount' => $amount,
                'fee_amount' => $fee,
                'payable_amount' => $payable,
                'currency' => 'BDT',
                'status' => 'awaiting_customer',
                'request_payload' => $data,
            ]);
            return route('bd-mfs.personal.form', ['token' => encrypt($tx->id)]);
        }

        $payload = [
            'amount' => $payable,
            'currency' => 'BDT',
            'invoice' => $reference,
            'callback_url' => route('bd-mfs.callback', ['method' => $method]),
            'webhook_url' => route('bd-mfs.webhook', ['method' => $method]),
            'customer' => Arr::get($data, 'customer'),
        ];
        $response = $this->merchantApi->createPayment($method, $payload);
        $paymentId = MfsConfig::scalar($response['payment_id'] ?? $response['id'] ?? $response['transaction_id'] ?? '');
        $redirect = MfsConfig::scalar($response['redirect_url'] ?? $response['payment_url'] ?? $response['url'] ?? '');
        if ($paymentId === '' || $redirect === '') throw new RuntimeException('Merchant API did not return payment ID and redirect URL.');

        MfsTransaction::create([
            'charge_id' => $paymentId,
            'order_reference' => $reference,
            'payment_method' => $method,
            'mode' => 'merchant',
            'order_amount' => $amount,
            'fee_amount' => $fee,
            'payable_amount' => $payable,
            'currency' => 'BDT',
            'status' => 'initiated',
            'request_payload' => $payload,
            'response_payload' => $response,
        ]);

        return $redirect;
    }
}
