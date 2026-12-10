@if (\Ashikul\BangladeshMfs\Support\MfsConfig::enabled($method))
    @php
        $selectedMethod = \Ashikul\BangladeshMfs\Support\MfsConfig::scalar($selecting ?? request()->input('payment_method', ''));
        $displayName = \Ashikul\BangladeshMfs\Support\MfsConfig::displayName($method);
        $logo = \Ashikul\BangladeshMfs\Support\MfsConfig::logoDataUri($method);
    @endphp

    <li class="list-group-item bd-mfs-simple-option">
        <input
            class="magic-radio js_payment_method"
            type="radio"
            name="payment_method"
            id="payment_{{ $methodName }}"
            value="{{ $methodName }}"
            @checked($selectedMethod === $methodName)
        >
        <label for="payment_{{ $methodName }}" class="bd-mfs-simple-label">
            <span class="bd-mfs-simple-name">{{ $displayName }}</span>
            @if ($logo !== '')
                <img src="{{ $logo }}" alt="{{ $displayName }}" class="bd-mfs-simple-logo">
            @endif
        </label>
        <div class="payment_{{ $methodName }}_wrap payment_collapse_wrap" style="display: {{ $selectedMethod === $methodName ? 'block' : 'none' }};"></div>
    </li>

    @once
        <style>
            .bd-mfs-simple-option{position:relative!important;padding:0!important;overflow:hidden}
            .bd-mfs-simple-option>.magic-radio{position:absolute!important;left:36px!important;top:50%!important;transform:translateY(-50%)!important;margin:0!important;z-index:2}
            .bd-mfs-simple-label{display:flex!important;align-items:center!important;justify-content:space-between!important;gap:16px!important;min-height:64px!important;width:100%!important;margin:0!important;padding:12px 18px 12px 72px!important;cursor:pointer!important}
            .bd-mfs-simple-name{font-size:15px!important;font-weight:500!important;line-height:1.4!important;color:inherit!important}
            .bd-mfs-simple-logo{display:block!important;width:auto!important;max-width:86px!important;height:auto!important;max-height:38px!important;object-fit:contain!important;flex:0 0 auto!important}
            .bd-mfs-simple-option:has(>.magic-radio:checked){background:#f8fbff!important}
            .bd-mfs-simple-option:has(>.magic-radio:checked) .bd-mfs-simple-label{box-shadow:inset 3px 0 0 #228be6!important}
            @media(max-width:520px){
                .bd-mfs-simple-option>.magic-radio{left:23px!important}
                .bd-mfs-simple-label{min-height:58px!important;padding:10px 14px 10px 64px!important;gap:10px!important}
                .bd-mfs-simple-name{font-size:14px!important}
                .bd-mfs-simple-logo{max-width:72px!important;max-height:32px!important}
            }
        </style>
    @endonce
@endif
