@extends(BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <div>
        <h2 class="mb-1">MFS Payment Verifications</h2>
        <div class="text-secondary">Review, correct and synchronize MFS payment statuses without reloading the full page.</div>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <label class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" id="mfs-auto-refresh" checked>
            <span class="form-check-label">Auto refresh</span>
        </label>
        <button type="button" class="btn btn-outline-secondary" id="mfs-refresh-btn">
            <span class="ti ti-refresh me-1"></span> Refresh
        </button>
    </div>
</div>

<x-core::card>
    <x-core::card.header>
        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between w-100">
            <x-core::card.title>Transactions</x-core::card.title>
            <div class="text-secondary small" id="mfs-refresh-state">Updated just now</div>
        </div>
    </x-core::card.header>
    <x-core::card.body class="p-0">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                <tr>
                    <th>Date</th><th>Method</th><th>Order</th><th>Sender</th><th>Transaction ID</th><th>Payable</th><th>Status</th><th>Proof</th><th>Action</th>
                </tr>
                </thead>
                <tbody id="mfs-transactions-body">
                    @include('plugins/bangladesh-mfs::admin.rows', ['transactions' => $transactions])
                </tbody>
            </table>
        </div>
    </x-core::card.body>
</x-core::card>

<div class="mt-3" id="mfs-pagination">{{ $transactions->links() }}</div>

<div class="modal modal-blur fade" id="mfs-edit-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="mfs-status-form">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Edit payment verification</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info mb-3">
                    Changing this status also updates the related Botble payment and order. Use it to correct an accidental approval or rejection.
                </div>
                <div class="mb-3">
                    <label class="form-label">Transaction</label>
                    <div class="form-control-plaintext fw-semibold" id="mfs-edit-summary"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label required" for="mfs-edit-status">Status</label>
                    <select class="form-select" name="status" id="mfs-edit-status" required>
                        <option value="awaiting_customer">Awaiting customer</option>
                        <option value="pending_verification">Pending verification</option>
                        <option value="paid">Paid / approved</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="mfs-edit-note">Admin note</label>
                    <textarea class="form-control" name="admin_note" id="mfs-edit-note" rows="3" placeholder="Reason for this correction (optional)"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="mfs-save-status">Save & sync</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('footer')
<script>
(() => {
    const body = document.getElementById('mfs-transactions-body');
    const refreshButton = document.getElementById('mfs-refresh-btn');
    const autoRefresh = document.getElementById('mfs-auto-refresh');
    const refreshState = document.getElementById('mfs-refresh-state');
    const modalElement = document.getElementById('mfs-edit-modal');
    const form = document.getElementById('mfs-status-form');
    const statusInput = document.getElementById('mfs-edit-status');
    const noteInput = document.getElementById('mfs-edit-note');
    const summary = document.getElementById('mfs-edit-summary');
    const saveButton = document.getElementById('mfs-save-status');
    let currentId = null;
    let refreshing = false;
    const modal = window.bootstrap ? new bootstrap.Modal(modalElement) : null;

    const toast = (message, type = 'success') => {
        if (window.Botble && typeof Botble.showSuccess === 'function' && type === 'success') {
            Botble.showSuccess(message);
            return;
        }
        if (window.Botble && typeof Botble.showError === 'function' && type !== 'success') {
            Botble.showError(message);
            return;
        }
        alert(message);
    };

    async function refreshRows(silent = false) {
        if (refreshing) return;
        refreshing = true;
        refreshButton.disabled = true;
        if (!silent) refreshState.textContent = 'Refreshing…';
        try {
            const response = await fetch(@json(route('bd-mfs.rows')), {
                headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                credentials: 'same-origin',
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Unable to refresh transactions.');
            body.innerHTML = data.html;
            refreshState.textContent = 'Updated ' + new Date().toLocaleTimeString();
        } catch (error) {
            refreshState.textContent = 'Refresh failed';
            if (!silent) toast(error.message, 'error');
        } finally {
            refreshing = false;
            refreshButton.disabled = false;
        }
    }

    body.addEventListener('click', (event) => {
        const button = event.target.closest('.js-mfs-edit');
        if (!button) return;
        currentId = button.dataset.id;
        statusInput.value = button.dataset.status;
        noteInput.value = button.dataset.note || '';
        summary.textContent = `${button.dataset.method} · Order #${button.dataset.order}`;
        if (modal) modal.show();
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!currentId) return;
        saveButton.disabled = true;
        saveButton.textContent = 'Saving…';
        try {
            const response = await fetch(@json(url(BaseHelper::getAdminPrefix() . '/payments/bd-mfs-verifications')) + '/' + currentId + '/status', {
                method: 'POST',
                headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                credentials: 'same-origin',
                body: new FormData(form),
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Unable to update payment status.');
            if (modal) modal.hide();
            toast(data.message || 'Payment status updated.');
            await refreshRows(true);
        } catch (error) {
            toast(error.message, 'error');
        } finally {
            saveButton.disabled = false;
            saveButton.textContent = 'Save & sync';
        }
    });

    refreshButton.addEventListener('click', () => refreshRows(false));
    setInterval(() => {
        if (autoRefresh.checked && !document.hidden && !modalElement.classList.contains('show')) {
            refreshRows(true);
        }
    }, 15000);
})();
</script>
@endpush
