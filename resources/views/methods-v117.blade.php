@if (\Ashikul\BangladeshMfs\Support\MfsConfig::enabled($method))
    @php
        $displayName = \Ashikul\BangladeshMfs\Support\MfsConfig::displayName($method);
        $description = \Ashikul\BangladeshMfs\Support\MfsConfig::scalar(
            \Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'description', 'Pay securely using ' . $displayName),
            'Pay securely using ' . $displayName
        );
        $logo = \Ashikul\BangladeshMfs\Support\MfsConfig::logoDataUri($method);
    @endphp
    {{-- Botble already renders the payment-method radio. Do not add a second radio here. --}}
    <div class="bd-mfs-method-content" data-bd-mfs-method="{{ $method }}">
        <span class="bd-mfs-logo-wrap">
            <img src="{{ $logo }}" alt="{{ $displayName }}" class="bd-mfs-logo">
        </span>
        <span class="bd-mfs-copy">
            <strong>{{ $displayName }}</strong>
            <small>{{ $description }}</small>
        </span>
    </div>
    @once
        <style>
            .bd-mfs-method-content{display:flex;align-items:center;gap:16px;padding:12px 0;min-height:66px;cursor:pointer}
            .bd-mfs-logo-wrap{width:92px;height:52px;display:flex;align-items:center;justify-content:center;background:#fff;border:1px solid #e7ebf0;border-radius:10px;flex:0 0 92px;overflow:hidden}
            .bd-mfs-logo{max-width:78px;max-height:38px;object-fit:contain;display:block}
            .bd-mfs-copy{display:flex;flex-direction:column;gap:3px;min-width:0}
            .bd-mfs-copy strong{font-size:15px;color:#111827;line-height:1.35}
            .bd-mfs-copy small{font-size:13px;color:#6b7280;line-height:1.4}
            /* Keep Botble's single radio separate from the logo/content. */
            .list-group-item:has(.bd-mfs-method-content){display:grid!important;grid-template-columns:24px minmax(0,1fr);column-gap:14px;align-items:center;padding:12px 18px!important}
            .list-group-item:has(.bd-mfs-method-content)>input[type=radio],
            .list-group-item:has(.bd-mfs-method-content)>.magic-radio{position:static!important;transform:none!important;margin:0!important;align-self:center;justify-self:center;z-index:auto!important}
            .list-group-item:has(.bd-mfs-method-content)>label{grid-column:2;display:block!important;margin:0!important;padding:0!important;width:100%}
            .list-group-item:has(.bd-mfs-method-content)>.payment_collapse_wrap{grid-column:1/-1}
            .list-group-item:has(input[type=radio]:checked) .bd-mfs-logo-wrap{border-color:#93c5fd;box-shadow:0 0 0 3px rgba(20,115,230,.08)}
            @media(max-width:520px){.list-group-item:has(.bd-mfs-method-content){grid-template-columns:22px minmax(0,1fr);column-gap:10px;padding:10px 12px!important}.bd-mfs-method-content{gap:12px}.bd-mfs-logo-wrap{width:76px;height:46px;flex-basis:76px}.bd-mfs-logo{max-width:65px;max-height:34px}}
        </style>
    @endonce
@endif
