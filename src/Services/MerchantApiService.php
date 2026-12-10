<?php

namespace Ashikul\BangladeshMfs\Services;

use Ashikul\BangladeshMfs\Support\MfsConfig;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class MerchantApiService
{
    public function createPayment(string $method, array $data): array
    {
        if ($method === 'bkash') {
            return $this->createBkashPayment($data);
        }

        $endpoint = MfsConfig::endpoint($method, 'create_endpoint');
        if ($endpoint === '') {
            throw new RuntimeException(ucfirst($method) . ' merchant create-payment endpoint is not configured.');
        }

        $response = $this->client($method)->post($endpoint, $data);
        if (! $response->successful()) {
            throw new RuntimeException(sprintf('%s API returned HTTP %d.', ucfirst($method), $response->status()));
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new RuntimeException('Merchant API returned an invalid response.');
        }

        return $json;
    }

    public function verifyPayment(string $method, string $transactionId): array
    {
        if ($method === 'bkash') {
            return $this->queryBkashPayment($transactionId);
        }

        $endpoint = MfsConfig::endpoint($method, 'verify_endpoint');
        if ($endpoint === '') {
            throw new RuntimeException(ucfirst($method) . ' merchant verification endpoint is not configured.');
        }

        $response = $this->client($method)->post($endpoint, ['transaction_id' => $transactionId]);
        if (! $response->successful()) {
            throw new RuntimeException('Merchant payment verification failed.');
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new RuntimeException('Verification API returned an invalid response.');
        }

        return $json;
    }

    public function executePayment(string $method, string $paymentId): array
    {
        if ($method !== 'bkash') {
            return $this->verifyPayment($method, $paymentId);
        }

        $token = $this->bkashToken();
        $response = $this->bkashClient($token)->post($this->bkashBaseUrl() . '/payment/execute', [
            'paymentID' => $paymentId,
        ]);

        $json = $response->json();
        if (! $response->successful() || ! is_array($json)) {
            throw new RuntimeException('bKash execute-payment request failed.');
        }

        if (($json['statusCode'] ?? '0000') !== '0000') {
            throw new RuntimeException((string) ($json['statusMessage'] ?? 'bKash payment execution failed.'));
        }

        return $json;
    }

    private function createBkashPayment(array $data): array
    {
        $token = $this->bkashToken();
        $payload = [
            'mode' => '0011',
            'payerReference' => (string) ($data['payer_reference'] ?? $data['customer']['phone'] ?? 'customer'),
            'callbackURL' => (string) ($data['callback_url'] ?? ''),
            'amount' => number_format((float) ($data['amount'] ?? 0), 2, '.', ''),
            'currency' => 'BDT',
            'intent' => 'sale',
            'merchantInvoiceNumber' => (string) ($data['invoice'] ?? uniqid('INV-')),
        ];

        $response = $this->bkashClient($token)->post($this->bkashBaseUrl() . '/payment/create', $payload);
        $json = $response->json();

        if (! $response->successful() || ! is_array($json)) {
            throw new RuntimeException('bKash create-payment request failed.');
        }

        if (($json['statusCode'] ?? '0000') !== '0000') {
            throw new RuntimeException((string) ($json['statusMessage'] ?? 'bKash payment creation failed.'));
        }

        return [
            ...$json,
            'payment_id' => $json['paymentID'] ?? '',
            'redirect_url' => $json['bkashURL'] ?? '',
        ];
    }

    private function queryBkashPayment(string $paymentId): array
    {
        $token = $this->bkashToken();
        $response = $this->bkashClient($token)->post($this->bkashBaseUrl() . '/payment/status', [
            'paymentID' => $paymentId,
        ]);
        $json = $response->json();

        if (! $response->successful() || ! is_array($json)) {
            throw new RuntimeException('bKash payment-status request failed.');
        }

        return $json;
    }

    private function bkashToken(): string
    {
        $username = trim(MfsConfig::scalar(MfsConfig::get('bkash', 'username', '')));
        $password = trim((string) (MfsConfig::secret('bkash', 'password') ?: ''));
        $appKey = trim((string) (MfsConfig::secret('bkash', 'api_key') ?: ''));
        $appSecret = trim((string) (MfsConfig::secret('bkash', 'access_token') ?: ''));

        if ($username === '' || $password === '' || $appKey === '' || $appSecret === '') {
            throw new RuntimeException('Complete the bKash merchant username, password, app key and app secret in Payment Methods settings.');
        }

        $response = Http::asJson()->timeout(30)->acceptJson()->withHeaders([
            'username' => $username,
            'password' => $password,
        ])->post($this->bkashBaseUrl() . '/token/grant', [
            'app_key' => $appKey,
            'app_secret' => $appSecret,
        ]);

        $json = $response->json();
        $token = is_array($json) ? trim((string) ($json['id_token'] ?? '')) : '';

        if (! $response->successful() || $token === '') {
            $statusCode = is_array($json) ? trim((string) ($json['statusCode'] ?? '')) : '';
            $statusMessage = is_array($json) ? trim((string) ($json['statusMessage'] ?? '')) : '';

            if ($statusMessage === '') {
                $raw = trim(strip_tags((string) $response->body()));
                $statusMessage = $raw !== '' ? Str::limit($raw, 180) : 'The bKash token server rejected the credentials.';
            }

            $mode = MfsConfig::scalar(MfsConfig::get('bkash', 'live_mode', '0'), '0') === '1' ? 'live' : 'sandbox';
            $details = $statusCode !== '' ? sprintf(' [%s]', $statusCode) : '';

            throw new RuntimeException(sprintf(
                'bKash authentication failed in %s mode%s: %s Check that Username, Password, App Key and App Secret all belong to the same %s environment.',
                $mode,
                $details,
                $statusMessage,
                $mode
            ));
        }

        return $token;
    }

    private function bkashClient(string $token): PendingRequest
    {
        return Http::timeout(30)->acceptJson()->withHeaders([
            'Authorization' => $token,
            'X-App-Key' => (string) (MfsConfig::secret('bkash', 'api_key') ?: ''),
        ]);
    }

    private function bkashBaseUrl(): string
    {
        $live = MfsConfig::scalar(MfsConfig::get('bkash', 'live_mode', '0'), '0') === '1';

        return $live
            ? 'https://tokenized.pay.bka.sh/v1.2.0-beta/tokenized/checkout'
            : 'https://tokenized.sandbox.bka.sh/v1.2.0-beta/tokenized/checkout';
    }

    private function client(string $method): PendingRequest
    {
        $headers = ['Accept' => 'application/json'];
        if ($apiKey = MfsConfig::secret($method, 'api_key')) {
            $headers['X-API-Key'] = $apiKey;
        }
        if ($token = MfsConfig::secret($method, 'access_token')) {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        return Http::timeout(30)->retry(1, 300)->withHeaders($headers)->withBasicAuth(
            MfsConfig::scalar(MfsConfig::get($method, 'username', '')),
            (string) (MfsConfig::secret($method, 'password') ?: '')
        );
    }
}
