@if (\Ashikul\BangladeshMfs\Support\MfsConfig::enabled($method))
    @php
        $selectedMethod = \Ashikul\BangladeshMfs\Support\MfsConfig::scalar($selecting ?? request()->input('payment_method', ''));
        $displayName = \Ashikul\BangladeshMfs\Support\MfsConfig::displayName($method);
        $description = \Ashikul\BangladeshMfs\Support\MfsConfig::scalar(
            \Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'description', 'Pay securely using ' . $displayName),
            'Pay securely using ' . $displayName
        );
        $logo = \Ashikul\BangladeshMfs\Support\MfsConfig::logoDataUri($method);
    @endphp
    <li class="list-group-item bd-mfs-option" data-bd-mfs-method="{{ $method }}">
        <input class="magic-radio js_payment_method" type="radio" name="payment_method" id="payment_{{ $methodName }}" value="{{ $methodName }}" @checked($selectedMethod === $methodName)>
        <label for="payment_{{ $methodName }}" class="bd-mfs-label">
            <span class="bd-mfs-logo-wrap"><img src="{{ $logo }}" alt="{{ $displayName }}" class="bd-mfs-logo"></span>
            <span class="bd-mfs-copy"><strong>{{ $displayName }}</strong><small>{{ $description }}</small></span>
        </label>
        <div class="payment_{{ $methodName }}_wrap payment_collapse_wrap" style="display: {{ $selectedMethod === $methodName ? 'block' : 'none' }};"></div>
    </li>
    @once
        <style>
            .bd-mfs-option{padding:0!important;overflow:hidden;position:relative}.bd-mfs-option>.magic-radio{position:absolute!important;left:18px!important;top:50%!important;transform:translateY(-50%)!important;z-index:3;margin:0!important}.bd-mfs-label{display:flex!important;align-items:center;gap:16px;padding:16px 18px 16px 54px!important;margin:0!important;cursor:pointer;border:1px solid transparent;transition:.18s ease;min-height:76px}.bd-mfs-option:has(input:checked) .bd-mfs-label{background:#f7fbff;border-color:#93c5fd;box-shadow:inset 3px 0 0 #1473e6}.bd-mfs-logo-wrap{width:92px;height:52px;display:flex;align-items:center;justify-content:center;background:#fff;border:1px solid #edf0f4;border-radius:10px;flex:0 0 92px}.bd-mfs-logo{max-width:78px;max-height:38px;object-fit:contain}.bd-mfs-copy{display:flex;flex-direction:column;gap:3px}.bd-mfs-copy strong{font-size:15px;color:#111827}.bd-mfs-copy small{font-size:13px;color:#6b7280;line-height:1.4}@media(max-width:520px){.bd-mfs-option>.magic-radio{left:14px!important}.bd-mfs-label{gap:12px;padding:14px 12px 14px 46px!important;min-height:70px}.bd-mfs-logo-wrap{width:76px;height:46px;flex-basis:76px}.bd-mfs-logo{max-width:65px;max-height:34px}}
        </style>
    @endonce
@endif
