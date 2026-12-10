@extends(BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <div>
        <h2 class="mb-1">MFS Payment Verifications</h2>
        <div class="text-secondary">Edit mistakes, synchronize Botble payments, and refresh without reloading the full page.</div>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <label class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" id="mfs-auto-refresh" checked>
            <span class="form-check-label">Auto refresh (15s)</span>
        </label>
        <button type="button" class="btn btn-outline-secondary" id="mfs-refresh-btn"><span class="ti ti-refresh me-1"></span>Refresh</button>
    </div>
</div>

<x-core::card>
    <x-core::card.header>
        <div class="d-flex justify-content-between align-items-center w-100">
            <x-core::card.title>Transactions</x-core::card.title>
            <span class="text-secondary small" id="mfs-refresh-state">Updated just now</span>
        </div>
    </x-core::card.header>
    <x-core::card.body class="p-0">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead><tr><th>Date</th><th>Method</th><th>Order</th><th>Sender</th><th>Transaction ID</th><th>Payable</th><th>Status</th><th>Proof</th><th>Action</th></tr></thead>
                <tbody id="mfs-transactions-body">@include('plugins/bangladesh-mfs::admin.rows-v117', ['transactions' => $transactions])</tbody>
            </table>
        </div>
    </x-core::card.body>
</x-core::card>

<div class="modal modal-blur fade" id="mfs-edit-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="mfs-status-form">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Edit payment verification</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="alert alert-warning">This correction updates both the MFS record and Botble payment status.</div>
                <div class="mb-3"><label class="form-label">Transaction</label><div id="mfs-edit-summary" class="fw-semibold"></div></div>
                <div class="mb-3"><label class="form-label required">Status</label><select class="form-select" name="status" id="mfs-edit-status" required>
                    <option value="awaiting_customer">Awaiting customer</option><option value="pending_verification">Pending verification</option><option value="paid">Paid / approved</option><option value="refunded">Refunded</option><option value="rejected">Rejected</option>
                </select></div>
                <div><label class="form-label">Admin note</label><textarea class="form-control" name="admin_note" id="mfs-edit-note" rows="3" placeholder="Reason for correction (optional)"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-link" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary" id="mfs-save-status">Save & sync</button></div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const body=document.getElementById('mfs-transactions-body'), refreshBtn=document.getElementById('mfs-refresh-btn'), auto=document.getElementById('mfs-auto-refresh'), state=document.getElementById('mfs-refresh-state');
    const modalEl=document.getElementById('mfs-edit-modal'), form=document.getElementById('mfs-status-form'), status=document.getElementById('mfs-edit-status'), note=document.getElementById('mfs-edit-note'), summary=document.getElementById('mfs-edit-summary'), save=document.getElementById('mfs-save-status');
    let currentId=null, busy=false;
    const ModalClass=window.bootstrap?.Modal || window.Tabler?.Modal;
    const modal=window.bootstrap?.Modal ? window.bootstrap.Modal.getOrCreateInstance(modalEl) : null;
    const message=(text,error=false)=>{ if(window.Botble){ const fn=error?'showError':'showSuccess'; if(typeof Botble[fn]==='function'){Botble[fn](text);return;} } alert(text); };
    function updateMenuBadge(count){
        const href=@json(route('bd-mfs.index'));
        const link=[...document.querySelectorAll('a[href]')].find(a=>{try{return new URL(a.href,location.origin).pathname===new URL(href,location.origin).pathname}catch(e){return false}});
        if(!link)return;
        const title=link.querySelector('.menu-title,.nav-link-title,.text-truncate') || [...link.childNodes].find(n=>n.nodeType===Node.TEXT_NODE);
        if(title){
            if(title.nodeType===Node.TEXT_NODE){title.textContent=title.textContent.replace(/\s*\(\d+\)\s*$/,'').trim()+' ';}
            else{title.textContent=title.textContent.replace(/\s*\(\d+\)\s*$/,'').trim();}
        }
        let badge=link.querySelector('.bd-mfs-menu-badge');
        if(Number(count)>0){
            if(!badge){badge=document.createElement('span');badge.className='badge bg-primary-lt ms-auto bd-mfs-menu-badge';link.appendChild(badge);}
            badge.textContent=String(count);
        }else if(badge){badge.remove();}
    }
    async function refresh(silent=false){ if(busy)return; busy=true; refreshBtn.disabled=true; if(!silent)state.textContent='Refreshing…'; try{ const r=await fetch(@json(route('bd-mfs.rows')),{headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin',cache:'no-store'}); const d=await r.json(); if(!r.ok)throw new Error(d.message||'Refresh failed'); body.innerHTML=d.html; updateMenuBadge(d.pending_count||0); state.textContent='Updated '+new Date().toLocaleTimeString(); }catch(e){state.textContent='Refresh failed';if(!silent)message(e.message,true);}finally{busy=false;refreshBtn.disabled=false;} }
    body.addEventListener('click',e=>{const b=e.target.closest('.js-mfs-edit');if(!b)return;currentId=b.dataset.id;status.value=b.dataset.status;note.value=b.dataset.note||'';summary.textContent=`${b.dataset.method} · Order #${b.dataset.order}`;if(modal)modal.show();else modalEl.style.display='block';});
    form.addEventListener('submit',async e=>{e.preventDefault();if(!currentId)return;save.disabled=true;save.textContent='Saving…';try{const r=await fetch(@json(url(BaseHelper::getAdminPrefix().'/payments/bd-mfs-verifications'))+'/'+currentId+'/status',{method:'POST',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin',body:new FormData(form)});const d=await r.json();if(!r.ok)throw new Error(d.message||'Update failed');if(modal)modal.hide();message(d.message||'Status updated');await refresh(true);}catch(err){message(err.message,true);}finally{save.disabled=false;save.textContent='Save & sync';}});
    updateMenuBadge(@json(\Ashikul\BangladeshMfs\Models\MfsTransaction::query()->where('status','pending_verification')->count()));
    refreshBtn.addEventListener('click',()=>refresh(false)); setInterval(()=>{if(auto.checked&&!document.hidden&&!modalEl.classList.contains('show'))refresh(true);},15000);
});
</script>
@endsection
