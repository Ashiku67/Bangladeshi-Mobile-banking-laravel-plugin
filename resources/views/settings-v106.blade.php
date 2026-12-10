@foreach (['bkash' => '#e2136e', 'nagad' => '#f15a24', 'rocket' => '#8c3494', 'upay' => '#ffb000'] as $method => $color)
@php
    $status = \Ashikul\BangladeshMfs\Support\MfsConfig::scalar(\Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'status', '0'), '0');
    $mode = \Ashikul\BangladeshMfs\Support\MfsConfig::scalar(\Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'mode', 'personal'), 'personal');
    $feeEnabled = \Ashikul\BangladeshMfs\Support\MfsConfig::scalar(\Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'fee_enabled', '0'), '0');
    $feeType = \Ashikul\BangladeshMfs\Support\MfsConfig::scalar(\Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'fee_type', 'percentage'), 'percentage');
@endphp
<div class="payment-method-item mb-3" id="payment_{{ $method }}">
    <div class="payment-method-header p-3 border rounded-top d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ asset('vendor/core/plugins/bangladesh-mfs/images/' . $method . '.png') }}" alt="{{ ucfirst($method) }}" width="90" height="45">
            <div>
                <strong>{{ \Ashikul\BangladeshMfs\Support\MfsConfig::displayName($method) }}</strong>
                <div class="text-muted">Merchant API or personal-number payment</div>
            </div>
        </div>
        <button class="btn btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#mfs-settings-{{ $method }}">Settings</button>
    </div>

    <div class="collapse" id="mfs-settings-{{ $method }}">
        <form method="POST" action="{{ url('/' . trim(\Botble\Base\Facades\BaseHelper::getAdminPrefix(), '/') . '/payments/bd-mfs-settings/' . $method) }}" class="p-4 border border-top-0 rounded-bottom bg-white mfs-settings-form" data-method="{{ $method }}">
            @csrf

            <div class="mb-4 p-3 rounded border bg-light-subtle">
                <label class="form-label fw-semibold mb-2">Payment Mode</label>
                <select name="mode" class="form-select mfs-mode-select" aria-label="Select payment mode">
                    <option value="personal" @selected($mode === 'personal')>Personal Number</option>
                    <option value="merchant" @selected($mode === 'merchant')>Merchant API</option>
                </select>
                <div class="form-text">Choose how {{ ucfirst($method) }} payments will be collected. Only the relevant settings will be shown below.</div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="0" @selected($status === '0')>Disabled</option>
                        <option value="1" @selected($status === '1')>Enabled</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Display Name</label>
                    <input name="name" class="form-control" value="{{ old('name', \Ashikul\BangladeshMfs\Support\MfsConfig::displayName($method)) }}" required>
                </div>

                <div class="col-12 mfs-mode-panel mfs-personal-panel">
                    <hr>
                    <div class="mb-3">
                        <strong>Personal Number Settings</strong>
                        <p class="text-muted mb-0">Customers send money manually and must submit a transaction ID. Screenshot remains optional.</p>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Receiver Number</label>
                            <input name="personal_number" class="form-control" value="{{ old('personal_number', \Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'personal_number')) }}" placeholder="01XXXXXXXXX">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Payment Instructions</label>
                            <textarea name="instructions" class="form-control" rows="2">{{ old('instructions', \Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'instructions', 'Send Money and enter the transaction ID.')) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="col-12 mfs-mode-panel mfs-merchant-panel">
                    <hr>
                    <div class="mb-3">
                        <strong>Merchant API Settings</strong>
                        <p class="text-muted mb-0">Use credentials and endpoints supplied by your merchant provider. Leave secret fields blank to retain saved values.</p>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Username / Merchant ID</label>
                            <input name="username" class="form-control" value="{{ old('username', \Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'username')) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" placeholder="Leave blank to keep saved password">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">API Key / App Key</label>
                            <input type="password" name="api_key" class="form-control" placeholder="Leave blank to keep saved API key">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Access Token / App Secret</label>
                            <input type="password" name="access_token" class="form-control" placeholder="Leave blank to keep saved secret">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Create Payment Endpoint</label>
                            <input type="url" name="create_endpoint" class="form-control" value="{{ old('create_endpoint', \Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'create_endpoint')) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Verify Payment Endpoint</label>
                            <input type="url" name="verify_endpoint" class="form-control" value="{{ old('verify_endpoint', \Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'verify_endpoint')) }}">
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <hr>
                    <strong>Customer Charge</strong>
                    <p class="text-muted mb-0">Optionally add the cash-out/payment charge to the final payable total.</p>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Collect Charge</label>
                    <select name="fee_enabled" class="form-select">
                        <option value="0" @selected($feeEnabled === '0')>No</option>
                        <option value="1" @selected($feeEnabled === '1')>Yes</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Charge Type</label>
                    <select name="fee_type" class="form-select">
                        <option value="percentage" @selected($feeType === 'percentage')>Percentage</option>
                        <option value="fixed" @selected($feeType === 'fixed')>Fixed</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Charge Value</label>
                    <input type="number" step="0.01" min="0" name="fee_value" class="form-control" value="{{ old('fee_value', \Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'fee_value', 0)) }}" required>
                </div>

                <div class="col-12 text-end">
                    <button class="btn btn-primary" type="submit">Save {{ ucfirst($method) }} Settings</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endforeach

@once
<script>
(function () {
    function syncMfsMode(form) {
        const selector = form.querySelector('.mfs-mode-select');
        if (!selector) return;

        const personalPanel = form.querySelector('.mfs-personal-panel');
        const merchantPanel = form.querySelector('.mfs-merchant-panel');
        const isMerchant = selector.value === 'merchant';

        if (personalPanel) personalPanel.classList.toggle('d-none', isMerchant);
        if (merchantPanel) merchantPanel.classList.toggle('d-none', !isMerchant);
    }

    function initMfsModeForms() {
        document.querySelectorAll('.mfs-settings-form').forEach(function (form) {
            syncMfsMode(form);
            const selector = form.querySelector('.mfs-mode-select');
            if (selector && !selector.dataset.mfsBound) {
                selector.addEventListener('change', function () { syncMfsMode(form); });
                selector.dataset.mfsBound = '1';
            }
        });
    }

    document.addEventListener('DOMContentLoaded', initMfsModeForms);
    document.addEventListener('shown.bs.collapse', initMfsModeForms);
    initMfsModeForms();
})();
</script>
@endonce
