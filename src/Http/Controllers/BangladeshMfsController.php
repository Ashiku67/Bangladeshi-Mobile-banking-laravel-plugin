<?php

namespace Ashikul\BangladeshMfs\Http\Controllers;

use Ashikul\BangladeshMfs\Models\MfsTransaction;
use Ashikul\BangladeshMfs\Services\MerchantApiService;
use Ashikul\BangladeshMfs\Services\OrderPaymentSynchronizer;
use Ashikul\BangladeshMfs\Services\CheckoutCartCleaner;
use Ashikul\BangladeshMfs\Support\MfsConfig;
use Botble\Base\Facades\DashboardMenu;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Payment\Enums\PaymentStatusEnum;
use Botble\Payment\Supports\PaymentHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class BangladeshMfsController extends BaseController
{
    public function index(Request $request, OrderPaymentSynchronizer $synchronizer)
    {
        // Keep this screen in sync when a payment was accepted from Botble order details.
        try {
            $synchronizer->reconcileFromNativePayments();
        } catch (Throwable $exception) {
            report($exception);
        }

        $transactions = MfsTransaction::query()->latest()->paginate(20);
        return view('plugins/bangladesh-mfs::admin.index-v117', compact('transactions'));
    }


    public function rows(Request $request, OrderPaymentSynchronizer $synchronizer)
    {
        try {
            $synchronizer->reconcileFromNativePayments();
        } catch (Throwable $exception) {
            report($exception);
        }

        $transactions = MfsTransaction::query()->latest()->limit(100)->get();

        return response()->json([
            'html' => view('plugins/bangladesh-mfs::admin.rows-v117', compact('transactions'))->render(),
            'pending_count' => MfsTransaction::query()->where('status', 'pending_verification')->count(),
        ]);
    }

    public function updateStatus(int $id, Request $request, OrderPaymentSynchronizer $synchronizer)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['awaiting_customer', 'pending_verification', 'paid', 'rejected', 'refunded'])],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $transaction = MfsTransaction::findOrFail($id);

        try {
            DB::transaction(function () use ($transaction, $validated, $synchronizer): void {
                $status = $validated['status'];
                $transaction->forceFill([
                    'status' => $status,
                    'admin_note' => $validated['admin_note'] ?? null,
                    'verified_at' => in_array($status, ['paid', 'rejected', 'refunded'], true) ? now() : null,
                    'verified_by' => in_array($status, ['paid', 'rejected', 'refunded'], true) ? auth()->id() : null,
                ])->save();

                if ($status === 'paid') {
                    $synchronizer->markPaid($transaction->fresh());
                } elseif ($status === 'rejected') {
                    $synchronizer->markFailed($transaction->fresh());
                } elseif ($status === 'refunded') {
                    $synchronizer->markRefunded($transaction->fresh());
                } else {
                    $synchronizer->markPending($transaction->fresh());
                }
            });

            rescue(fn () => DashboardMenu::default()->clearCaches(), null, false);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Payment status was not updated: ' . $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => 'Payment status updated and synchronized with the Botble order.',
        ]);
    }

    public function setDefaultMethod(string $method)
    {
        abort_unless(in_array($method, MfsConfig::METHODS, true), 404);

        setting()->set('bd_mfs_default_method', $method)->save();

        return response()->json(['message' => MfsConfig::displayName($method) . ' is now the default MFS method.']);
    }

    public function saveMethodOrder(Request $request)
    {
        $validated = $request->validate([
            'methods' => ['required', 'array', 'size:' . count(MfsConfig::METHODS)],
            'methods.*' => ['required', Rule::in(MfsConfig::METHODS)],
        ]);

        $methods = array_values(array_unique($validated['methods']));
        abort_unless(count($methods) === count(MfsConfig::METHODS), 422);

        setting()->set('bd_mfs_method_order', json_encode($methods))->save();

        return response()->json(['message' => 'Payment method order saved.']);
    }

    public function saveInstallReport(Request $request)
    {
        $validated = $request->validate(['enabled' => ['required', Rule::in(['0', '1'])]]);

        setting()->set('bd_mfs_install_report', $validated['enabled'])->save();

        return back()->with('success_msg', $validated['enabled'] === '1' ? 'Install reporting is on.' : 'Install reporting is off.');
    }

    public function saveSettings(string $method, Request $request)
    {
        abort_unless(in_array($method, MfsConfig::METHODS, true), 404);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['0', '1'])],
            'mode' => ['required', Rule::in(['personal', 'merchant'])],
            'name' => ['required', 'string', 'max:120'],
            'personal_number' => ['nullable', 'regex:/^(?:\\+?88)?01[3-9]\\d{8}$/'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'fee_enabled' => ['required', Rule::in(['0', '1'])],
            'fee_type' => ['required', Rule::in(['percentage', 'fixed'])],
            'fee_value' => ['required', 'numeric', 'min:0', 'max:100000'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:1000'],
            'api_key' => ['nullable', 'string', 'max:2000'],
            'access_token' => ['nullable', 'string', 'max:4000'],
            'live_mode' => ['nullable', Rule::in(['0', '1'])],
        ]);

        if ($validated['status'] === '1') {
            if ($validated['mode'] === 'personal' && empty($validated['personal_number'])) {
                return back()->withInput()->with('error_msg', 'Receiver number is required when personal mode is enabled.');
            }

            if ($validated['mode'] === 'merchant') {
                $savedApiKey = MfsConfig::secret($method, 'api_key');
                $savedAccessToken = MfsConfig::secret($method, 'access_token');
                $savedPassword = MfsConfig::secret($method, 'password');

                if (empty($validated['username']) || (empty($validated['password']) && empty($savedPassword)) ||
                    (empty($validated['api_key']) && empty($savedApiKey)) ||
                    (empty($validated['access_token']) && empty($savedAccessToken))) {
                    return back()->withInput()->with('error_msg', 'Complete all merchant credentials before enabling merchant mode.');
                }

                if ($method !== 'bkash' && (MfsConfig::endpoint($method, 'create_endpoint') === '' || MfsConfig::endpoint($method, 'verify_endpoint') === '')) {
                    return back()->withInput()->with('error_msg', 'The official merchant API endpoints for ' . ucfirst($method) . ' are not configured on this server.');
                }
            }
        }

        $plainFields = [
            'status', 'mode', 'name', 'personal_number', 'instructions',
            'fee_enabled', 'fee_type', 'fee_value', 'username', 'live_mode',
        ];

        foreach ($plainFields as $field) {
            setting()->set('payment_bd_mfs_' . $method . '_' . $field, (string) ($validated[$field] ?? ''));
        }

        foreach (['password', 'api_key', 'access_token'] as $field) {
            if (! empty($validated[$field])) {
                setting()->set('payment_bd_mfs_' . $method . '_' . $field, Crypt::encryptString((string) $validated[$field]));
            }
        }

        setting()->save();

        return back()->with('success_msg', MfsConfig::displayName($method) . ' settings saved successfully.');
    }

    public function personalForm(string $token)
    {
        abort_unless(($id = rescue(fn () => decrypt($token), null)), 404);
        $transaction = MfsTransaction::findOrFail($id);
        $payload = is_array($transaction->request_payload) ? $transaction->request_payload : [];
        $backUrl = MfsConfig::scalar($payload['return_url'] ?? $payload['checkout_url'] ?? url('/'));
        if ($backUrl === '' || ! str_starts_with($backUrl, url('/'))) {
            $backUrl = url('/');
        }

        return view('plugins/bangladesh-mfs::personal-v124', compact('transaction', 'token', 'backUrl'));
    }

    public function submitPersonal(Request $request, OrderPaymentSynchronizer $synchronizer, CheckoutCartCleaner $cartCleaner)
    {
        $token = trim($request->string('token')->toString());

        if ($token === '') {
            return back()->withInput()->withErrors(['token' => 'Payment token is missing. Please return to checkout and try again.']);
        }

        try {
            $id = decrypt($token);
        } catch (Throwable $exception) {
            report($exception);
            return back()->withInput()->withErrors(['token' => 'This payment session is invalid or expired. Please return to checkout and try again.']);
        }

        $transaction = MfsTransaction::find($id);
        if (! $transaction) {
            return back()->withInput()->withErrors(['token' => 'The payment request could not be found. Please return to checkout and try again.']);
        }

        $validated = $request->validate([
            'sender_number' => ['required', 'digits:11', 'regex:/^01[3-9][0-9]{8}$/'],
            'transaction_id' => ['required', 'string', 'min:3', 'max:120', Rule::unique('bd_mfs_transactions', 'transaction_id')->ignore($transaction->id)],
            'screenshot' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
        ], [
            'sender_number.required' => 'Sender mobile number is required.',
            'sender_number.digits' => 'Sender mobile number must contain exactly 11 digits.',
            'sender_number.regex' => 'Enter a valid Bangladesh mobile number in 01XXXXXXXXX format.',
            'transaction_id.required' => 'Transaction ID is required.',
            'transaction_id.min' => 'Transaction ID must contain at least 3 characters.',
            'transaction_id.unique' => 'This transaction ID has already been submitted.',
            'screenshot.mimes' => 'The screenshot must be a JPG, PNG or WebP image.',
            'screenshot.max' => 'The screenshot may not be larger than 4 MB.',
        ]);

        if ($request->hasFile('screenshot')) {
            try {
                $validated['screenshot_path'] = $request->file('screenshot')->store('bd-mfs-proofs', 'public');
            } catch (Throwable $exception) {
                report($exception);
                return back()->withInput()->withErrors([
                    'screenshot' => 'The screenshot could not be uploaded. Check storage permissions or submit without a screenshot.',
                ]);
            }
        }

        $validated['status'] = 'pending_verification';
        $transaction->update($validated);
        rescue(fn () => DashboardMenu::default()->clearCaches(), null, false);

        // Keep the customer submission successful even when an older Botble
        // installation needs database compatibility repair. The MFS record is
        // already saved and can be reviewed by the administrator.
        $syncWarning = null;
        try {
            $synchronizer->markPending($transaction->fresh());
            $cartCleaner->clear($request);
        } catch (Throwable $exception) {
            report($exception);
            $syncWarning = 'Payment information was submitted, but the related order could not be synchronized automatically. Please contact the store administrator.';
        }

        $payload = is_array($transaction->request_payload) ? $transaction->request_payload : [];
        $backUrl = MfsConfig::scalar($payload['return_url'] ?? $payload['checkout_url'] ?? url('/'));
        if ($backUrl === '' || ! str_starts_with($backUrl, url('/'))) {
            $backUrl = url('/');
        }

        return view('plugins/bangladesh-mfs::submitted-v124', compact('transaction', 'backUrl', 'syncWarning'));
    }

    public function callback(string $method, Request $request, MerchantApiService $service, OrderPaymentSynchronizer $synchronizer, CheckoutCartCleaner $cartCleaner)
    {
        abort_unless(in_array($method, MfsConfig::METHODS, true), 404);
        $transactionId = (string) ($request->input('transaction_id') ?: $request->input('payment_id') ?: $request->input('paymentID'));
        $tx = MfsTransaction::where('charge_id', $transactionId)->orWhere('transaction_id', $transactionId)->firstOrFail();
        try {
            $callbackStatus = strtolower((string) $request->input('status', ''));
            if ($method === 'bkash' && $callbackStatus === 'success') {
                $result = $service->executePayment($method, $transactionId);
                $success = (($result['statusCode'] ?? '') === '0000') || in_array(strtolower((string) ($result['transactionStatus'] ?? '')), ['completed', 'paid'], true);
            } else {
                $result = $service->verifyPayment($method, $transactionId);
                $success = in_array(strtolower((string) ($result['status'] ?? $result['transactionStatus'] ?? '')), ['success', 'completed', 'paid'], true);
            }
            $tx->update(['status' => $success ? 'paid' : 'failed', 'response_payload' => $result]);
            $success ? $synchronizer->markPaid($tx->fresh()) : $synchronizer->markFailed($tx->fresh());
            if ($success) {
                $cartCleaner->clear($request);
            }
            return redirect()->to($success ? url('/') : url('/'))->with($success ? 'success_msg' : 'error_msg', $success ? 'Payment successful.' : 'Payment verification failed.');
        } catch (Throwable $e) {
            report($e);
            return redirect('/')->with('error_msg', 'Payment verification failed.');
        }
    }

    public function webhook(string $method, Request $request, MerchantApiService $service, OrderPaymentSynchronizer $synchronizer)
    {
        $transactionId = (string) ($request->input('transaction_id') ?: $request->input('payment_id') ?: $request->input('paymentID'));
        if ($transactionId === '') return response()->json(['message' => 'Missing transaction ID'], 422);
        try {
            $result = $service->verifyPayment($method, $transactionId);
            $success = in_array(strtolower((string) ($result['status'] ?? '')), ['success', 'completed', 'paid'], true);
            $tx = MfsTransaction::where('charge_id', $transactionId)->orWhere('transaction_id', $transactionId)->firstOrFail();
            $tx->update(['status' => $success ? 'paid' : 'failed', 'response_payload' => $result]);
            $success ? $synchronizer->markPaid($tx->fresh()) : $synchronizer->markFailed($tx->fresh());
            return response()->json(['ok' => true]);
        } catch (Throwable $e) {
            report($e);
            return response()->json(['message' => 'Verification failed'], 400);
        }
    }

    public function approve(int $id, Request $request, OrderPaymentSynchronizer $synchronizer)
    {
        $tx = MfsTransaction::findOrFail($id);
        try {
            DB::transaction(function () use ($tx, $request, $synchronizer): void {
                $tx->update([
                    'status' => 'paid',
                    'admin_note' => $request->string('admin_note')->toString(),
                    'verified_at' => now(),
                    'verified_by' => auth()->id(),
                ]);
                $synchronizer->markPaid($tx->fresh());
            });
        } catch (Throwable $exception) {
            report($exception);
            return back()->with('error_msg', 'Payment was not approved: ' . $exception->getMessage());
        }

        return back()->with('success_msg', 'Payment approved and the Botble order/payment were updated successfully.');
    }

    public function reject(int $id, Request $request, OrderPaymentSynchronizer $synchronizer)
    {
        $tx = MfsTransaction::findOrFail($id);
        $tx->update([
            'status' => 'rejected',
            'admin_note' => $request->string('admin_note')->toString(),
            'verified_at' => now(),
            'verified_by' => auth()->id(),
        ]);

        try {
            $synchronizer->markFailed($tx->fresh());
        } catch (Throwable $exception) {
            report($exception);
        }

        return back()->with('success_msg', 'Payment rejected and the Botble payment status was updated.');
    }
}
