@php
    $orderedMethods = \Ashikul\BangladeshMfs\Support\MfsConfig::orderedMethods();
    $defaultMethod = \Ashikul\BangladeshMfs\Support\MfsConfig::defaultMethod();
@endphp

<div class="bd-mfs-admin-shell mt-4" data-order-url="{{ route('bd-mfs.settings.order') }}" data-default-base="{{ url('/' . trim(\Botble\Base\Facades\BaseHelper::getAdminPrefix(), '/') . '/payments/bd-mfs-settings/default') }}">
    <div class="bd-mfs-section-heading">
        <div>
            <h3>Bangladesh MFS Payments</h3>
            <p>Enable, configure, prioritize and choose the default mobile payment method.</p>
        </div>
        <div class="d-flex align-items-center gap-2"><span class="badge bg-primary-subtle text-primary">Plugin v1.3.8</span><span class="bd-mfs-save-indicator" id="bd-mfs-save-indicator">Ready</span></div>
    </div>

    <div class="bd-mfs-method-list" id="bd-mfs-method-list">
        @foreach($orderedMethods as $method)
            @php
                $status = \Ashikul\BangladeshMfs\Support\MfsConfig::scalar(\Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'status', '0'), '0');
                $mode = \Ashikul\BangladeshMfs\Support\MfsConfig::mode($method);
                $feeEnabled = \Ashikul\BangladeshMfs\Support\MfsConfig::scalar(\Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'fee_enabled', '0'), '0');
                $feeType = \Ashikul\BangladeshMfs\Support\MfsConfig::scalar(\Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'fee_type', 'percentage'), 'percentage');
                $liveMode = \Ashikul\BangladeshMfs\Support\MfsConfig::scalar(\Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'live_mode', '0'), '0');
                $isDefault = $defaultMethod === $method;
            @endphp

            <article class="bd-mfs-method-card" data-method="{{ $method }}" draggable="true">
                <div class="bd-mfs-card-header">
                    <button type="button" class="bd-mfs-drag-handle" title="Drag to reorder" aria-label="Drag {{ ucfirst($method) }} to reorder">
                        <span class="bd-mfs-drag-glyph" aria-hidden="true">⋮⋮</span>
                    </button>

                    <button type="button" class="bd-mfs-default-star {{ $isDefault ? 'is-default' : '' }}" data-method="{{ $method }}" title="Set as default" aria-label="Set {{ ucfirst($method) }} as default">
                        <span class="bd-mfs-star-glyph" aria-hidden="true">{{ $isDefault ? '★' : '☆' }}</span>
                    </button>

                    <div class="bd-mfs-brand">
                        <span class="bd-mfs-logo"><img src="{{ \Ashikul\BangladeshMfs\Support\MfsConfig::logoDataUri($method) }}" alt="{{ ucfirst($method) }}"></span>
                        <span>
                            <strong>{{ \Ashikul\BangladeshMfs\Support\MfsConfig::displayName($method) }}</strong>
                            <small>{{ $mode === 'merchant' ? 'Merchant API · ' . ($liveMode === '1' ? 'Live' : 'Sandbox') : 'Personal-number verification' }}</small>
                        </span>
                    </div>

                    <div class="bd-mfs-header-actions">
                        @if($mode === 'merchant')<span class="bd-mfs-env-badge {{ $liveMode === '1' ? 'is-live' : '' }}">{{ $liveMode === '1' ? 'Live' : 'Sandbox' }}</span>@endif
                        @if($isDefault)<span class="bd-mfs-default-badge">Default</span>@endif
                        <span class="bd-mfs-state {{ $status === '1' ? 'is-enabled' : '' }}">{{ $status === '1' ? 'Enabled' : 'Disabled' }}</span>
                        <button class="btn btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#mfs-settings-{{ $method }}">Settings</button>
                    </div>
                </div>

                <div class="collapse" id="mfs-settings-{{ $method }}">
                    <form method="POST" action="{{ route('bd-mfs.settings.update', $method) }}" class="bd-mfs-settings-form" data-method="{{ $method }}">
                        @csrf
                        <div class="bd-mfs-form-topbar">
                            <div>
                                <h4>{{ ucfirst($method) }} configuration</h4>
                                <p>Only settings relevant to the selected payment mode are shown.</p>
                            </div>
                            <label class="bd-mfs-enable-control">
                                <input type="hidden" name="status" value="0">
                                <input type="checkbox" name="status" value="1" @checked($status === '1')>
                                <span class="bd-mfs-checkbox"><i class="ti ti-check"></i></span>
                                <span>Enable {{ ucfirst($method) }}</span>
                            </label>
                        </div>

                        <div class="bd-mfs-mode-picker">
                            <label class="bd-mfs-mode-option">
                                <input type="radio" name="mode" value="personal" @checked($mode === 'personal')>
                                <span><i class="ti ti-device-mobile"></i><b>Personal Number</b><small>Manual transfer with transaction verification</small></span>
                            </label>
                            <label class="bd-mfs-mode-option">
                                <input type="radio" name="mode" value="merchant" @checked($mode === 'merchant')>
                                <span><i class="ti ti-api"></i><b>Merchant API</b><small>Redirect customers through provider API</small></span>
                            </label>
                        </div>

                        <div class="row g-3 mt-1">
                            <div class="col-md-6">
                                <label class="form-label">Display Name</label>
                                <input name="name" class="form-control" value="{{ old('name', \Ashikul\BangladeshMfs\Support\MfsConfig::displayName($method)) }}" required>
                            </div>

                            <div class="col-12 bd-mfs-mode-panel bd-mfs-personal-panel">
                                <div class="bd-mfs-subsection">
                                    <div class="row g-3">
                                        <div class="col-md-6"><label class="form-label">Receiver Number</label><input name="personal_number" class="form-control" inputmode="numeric" minlength="11" maxlength="11" pattern="01[3-9][0-9]{8}" value="{{ old('personal_number', \Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'personal_number')) }}" placeholder="01XXXXXXXXX"></div>
                                        <div class="col-md-6"><label class="form-label">Payment Instructions</label><textarea name="instructions" class="form-control" rows="2">{{ old('instructions', \Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'instructions', 'Send Money and enter the transaction ID.')) }}</textarea></div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 bd-mfs-mode-panel bd-mfs-merchant-panel">
                                <div class="bd-mfs-subsection">
                                    <div class="bd-mfs-environment-row">
                                        <div><b>API Environment</b><small>Use Sandbox for testing and Live only with approved production credentials.</small></div>
                                        <div class="bd-mfs-segmented">
                                            <label><input type="radio" name="live_mode" value="0" @checked($liveMode !== '1')><span><i class="ti ti-flask"></i> Sandbox</span></label>
                                            <label><input type="radio" name="live_mode" value="1" @checked($liveMode === '1')><span><i class="ti ti-world"></i> Live</span></label>
                                        </div>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-6"><label class="form-label">Username / Merchant ID</label><input name="username" class="form-control" value="{{ old('username', \Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'username')) }}"></div>
                                        <div class="col-md-6"><label class="form-label">Password</label><input type="password" name="password" class="form-control" placeholder="Leave blank to keep saved password" autocomplete="new-password"></div>
                                        <div class="col-md-6"><label class="form-label">API Key / App Key</label><input type="password" name="api_key" class="form-control" placeholder="Leave blank to keep saved API key" autocomplete="new-password"></div>
                                        <div class="col-md-6"><label class="form-label">Access Token / App Secret</label><input type="password" name="access_token" class="form-control" placeholder="Leave blank to keep saved secret" autocomplete="new-password"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12"><div class="bd-mfs-divider"><span>Customer Charge</span></div></div>
                            <div class="col-md-4"><label class="form-label">Collect Charge</label><select name="fee_enabled" class="form-select"><option value="0" @selected($feeEnabled === '0')>No</option><option value="1" @selected($feeEnabled === '1')>Yes</option></select></div>
                            <div class="col-md-4"><label class="form-label">Charge Type</label><select name="fee_type" class="form-select"><option value="percentage" @selected($feeType === 'percentage')>Percentage</option><option value="fixed" @selected($feeType === 'fixed')>Fixed</option></select></div>
                            <div class="col-md-4"><label class="form-label">Charge Value</label><input type="number" step="0.01" min="0" name="fee_value" class="form-control" value="{{ old('fee_value', \Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'fee_value', 0)) }}" required></div>
                            <div class="col-12 text-end"><button class="btn btn-primary px-4" type="submit"><i class="ti ti-device-floppy me-1"></i> Save {{ ucfirst($method) }} Settings</button></div>
                        </div>
                    </form>
                </div>
            </article>
        @endforeach
    </div>

    @php
        $installReport = \Ashikul\BangladeshMfs\Services\InstallReporter::enabled();
    @endphp
    <form method="POST" action="{{ route('bd-mfs.install-report') }}" class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 p-3 border rounded">
        @csrf
        <input type="hidden" name="enabled" value="{{ $installReport ? '0' : '1' }}">
        <span><strong>Install reporting is {{ $installReport ? 'on' : 'off' }}.</strong> When on, this free plugin sends your domain, plugin version and PHP version to its author (license.ashikul.info) once a day. No order, customer or payment data is sent.</span>
        <button type="submit" class="btn btn-outline-secondary">{{ $installReport ? 'Turn off' : 'Turn on' }}</button>
    </form>
</div>

@once
<style>
.bd-mfs-admin-shell{--mfs-border:#dce3ed;--mfs-muted:#66758a}.bd-mfs-section-heading{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px}.bd-mfs-section-heading h3{margin:0 0 4px;font-size:20px}.bd-mfs-section-heading p{margin:0;color:var(--mfs-muted)}.bd-mfs-save-indicator{padding:6px 10px;border-radius:999px;background:#eef3f8;color:#53657a;font-size:12px}.bd-mfs-method-list{display:grid;gap:14px}.bd-mfs-method-card{background:#fff;border:1px solid var(--mfs-border);border-radius:12px;overflow:hidden;box-shadow:0 3px 14px rgba(20,40,70,.035)}.bd-mfs-method-card.is-dragging{opacity:.5}.bd-mfs-card-header{min-height:88px;display:flex;align-items:center;padding:14px 16px;gap:12px}.bd-mfs-drag-handle,.bd-mfs-default-star{width:38px;height:38px;border:1px solid var(--mfs-border);border-radius:9px;background:#fff;display:grid;place-items:center;color:#64748b;cursor:pointer}.bd-mfs-drag-handle{cursor:grab}.bd-mfs-drag-glyph{font-size:23px;line-height:1;letter-spacing:-5px;transform:translateX(-2px);font-weight:800}.bd-mfs-star-glyph{font-size:24px;line-height:1}.bd-mfs-default-star.is-default .bd-mfs-star-glyph{color:#f59f00}.bd-mfs-default-star.is-default{color:#f59f00;background:#fff9db;border-color:#ffe066}.bd-mfs-default-star.is-default svg{fill:currentColor;stroke:currentColor}.bd-mfs-brand{display:flex;align-items:center;gap:14px;min-width:260px;flex:1}.bd-mfs-logo{width:78px;height:52px;border:1px solid #edf0f4;border-radius:10px;display:grid;place-items:center;background:#fff}.bd-mfs-logo img{max-width:62px;max-height:38px}.bd-mfs-brand strong{display:block;font-size:15px}.bd-mfs-brand small,.bd-mfs-form-topbar p,.bd-mfs-mode-option small,.bd-mfs-environment-row small{display:block;color:var(--mfs-muted)}.bd-mfs-header-actions{display:flex;align-items:center;gap:9px}.bd-mfs-state,.bd-mfs-default-badge,.bd-mfs-env-badge{font-size:12px;padding:5px 9px;border-radius:999px;background:#f1f3f5;color:#687386}.bd-mfs-state.is-enabled{background:#e6f8ed;color:#159447}.bd-mfs-default-badge{background:#fff4d6;color:#9a6700}.bd-mfs-env-badge{background:#e7f5ff;color:#1864ab}.bd-mfs-env-badge.is-live{background:#e6fcf5;color:#087f5b}.bd-mfs-settings-form{padding:22px;border-top:1px solid var(--mfs-border);background:#fbfcfe}.bd-mfs-form-topbar{display:flex;justify-content:space-between;align-items:center;gap:20px}.bd-mfs-form-topbar h4{margin:0 0 3px}.bd-mfs-form-topbar p{margin:0}.bd-mfs-enable-control{display:flex;align-items:center;gap:9px;font-weight:600;cursor:pointer}.bd-mfs-enable-control input[type=checkbox]{position:absolute;opacity:0}.bd-mfs-checkbox{width:24px;height:24px;border:2px solid #cbd5e1;border-radius:7px;display:grid;place-items:center;color:transparent;background:#fff}.bd-mfs-enable-control input:checked+.bd-mfs-checkbox{background:#206bc4;border-color:#206bc4;color:#fff}.bd-mfs-mode-picker{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:20px 0 6px}.bd-mfs-mode-option input,.bd-mfs-segmented input{position:absolute;opacity:0}.bd-mfs-mode-option>span{display:grid;grid-template-columns:auto 1fr;column-gap:10px;padding:14px;border:1px solid var(--mfs-border);border-radius:10px;background:#fff;cursor:pointer}.bd-mfs-mode-option i{grid-row:1/3;font-size:22px;color:#64748b}.bd-mfs-mode-option input:checked+span{border-color:#206bc4;box-shadow:0 0 0 2px rgba(32,107,196,.12);background:#f4f8ff}.bd-mfs-subsection{padding:18px;border:1px solid var(--mfs-border);border-radius:10px;background:#fff;margin-top:8px}.bd-mfs-environment-row{display:flex;justify-content:space-between;align-items:center;gap:16px;padding-bottom:16px;margin-bottom:16px;border-bottom:1px solid #edf0f4}.bd-mfs-segmented{display:flex;padding:4px;background:#eef2f7;border-radius:10px}.bd-mfs-segmented span{display:block;padding:8px 13px;border-radius:7px;cursor:pointer}.bd-mfs-segmented input:checked+span{background:#fff;color:#206bc4;box-shadow:0 2px 8px rgba(20,40,70,.12);font-weight:600}.bd-mfs-divider{display:flex;align-items:center;gap:12px;color:#334155;font-weight:700;margin-top:8px}.bd-mfs-divider:after{content:"";height:1px;background:#dfe5ec;flex:1}@media(max-width:768px){.bd-mfs-card-header{flex-wrap:wrap}.bd-mfs-brand{min-width:0}.bd-mfs-header-actions{width:100%;justify-content:flex-end}.bd-mfs-mode-picker{grid-template-columns:1fr}.bd-mfs-environment-row,.bd-mfs-form-topbar{align-items:flex-start;flex-direction:column}}
</style>
<script>
(function(){
 const shell=document.querySelector('.bd-mfs-admin-shell'); if(!shell)return;
 const list=shell.querySelector('#bd-mfs-method-list'); const indicator=shell.querySelector('#bd-mfs-save-indicator');
 const csrf=document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('input[name="_token"]')?.value || '';
 function modeSync(form){const mode=form.querySelector('input[name="mode"]:checked')?.value||'personal';form.querySelector('.bd-mfs-personal-panel')?.classList.toggle('d-none',mode==='merchant');form.querySelector('.bd-mfs-merchant-panel')?.classList.toggle('d-none',mode!=='merchant')}
 shell.querySelectorAll('.bd-mfs-settings-form').forEach(form=>{modeSync(form);form.querySelectorAll('input[name="mode"]').forEach(i=>i.addEventListener('change',()=>modeSync(form)));});
 shell.querySelectorAll('.bd-mfs-default-star').forEach(btn=>btn.addEventListener('click',async()=>{indicator.textContent='Saving…';try{const r=await fetch(shell.dataset.defaultBase+'/'+btn.dataset.method,{method:'POST',headers:{'X-CSRF-TOKEN':csrf,'Accept':'application/json'}});if(!r.ok)throw new Error();shell.querySelectorAll('.bd-mfs-default-star').forEach(x=>{x.classList.remove('is-default')});shell.querySelectorAll('.bd-mfs-default-badge').forEach(x=>x.remove());btn.classList.add('is-default'); shell.querySelectorAll('.bd-mfs-star-glyph').forEach(x=>x.textContent='☆'); const sg=btn.querySelector('.bd-mfs-star-glyph'); if(sg)sg.textContent='★';const badge=document.createElement('span');badge.className='bd-mfs-default-badge';badge.textContent='Default';btn.closest('.bd-mfs-card-header').querySelector('.bd-mfs-header-actions').prepend(badge);indicator.textContent='Default saved';}catch(e){indicator.textContent='Could not save';}}));
 let dragged=null;list.querySelectorAll('.bd-mfs-method-card').forEach(card=>{card.addEventListener('dragstart',()=>{dragged=card;card.classList.add('is-dragging')});card.addEventListener('dragend',async()=>{card.classList.remove('is-dragging');dragged=null;indicator.textContent='Saving order…';const methods=[...list.querySelectorAll('.bd-mfs-method-card')].map(x=>x.dataset.method);try{const r=await fetch(shell.dataset.orderUrl,{method:'POST',headers:{'X-CSRF-TOKEN':csrf,'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({methods})});if(!r.ok)throw new Error();indicator.textContent='Order saved';}catch(e){indicator.textContent='Could not save order';}});card.addEventListener('dragover',e=>{e.preventDefault();if(!dragged||dragged===card)return;const rect=card.getBoundingClientRect();list.insertBefore(dragged,e.clientY<rect.top+rect.height/2?card:card.nextSibling)})});
})();
</script>
@endonce
