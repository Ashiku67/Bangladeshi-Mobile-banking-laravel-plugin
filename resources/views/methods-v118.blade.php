@if (\Ashikul\BangladeshMfs\Support\MfsConfig::enabled($method))
    @php
        $displayName = \Ashikul\BangladeshMfs\Support\MfsConfig::displayName($method);
        $description = \Ashikul\BangladeshMfs\Support\MfsConfig::scalar(
            \Ashikul\BangladeshMfs\Support\MfsConfig::get($method, 'description', 'Pay securely using ' . $displayName),
            'Pay securely using ' . $displayName
        );
        $logo = \Ashikul\BangladeshMfs\Support\MfsConfig::logoDataUri($method);
    @endphp

    <span class="bd-mfs-template" hidden
          data-method-name="{{ $methodName }}"
          data-title="{{ $displayName }}"
          data-description="{{ $description }}"
          data-logo="{{ $logo }}"></span>

    @once
        <style>
            .bd-mfs-native-label{display:flex!important;align-items:center;gap:14px;width:100%;margin:0!important;padding:12px 0!important;cursor:pointer}
            .bd-mfs-native-logo{width:92px;height:52px;display:flex;align-items:center;justify-content:center;flex:0 0 92px;background:#fff;border:1px solid #e4e9f0;border-radius:10px;overflow:hidden}
            .bd-mfs-native-logo img{display:block;max-width:78px;max-height:38px;object-fit:contain}
            .bd-mfs-native-copy{display:flex;flex-direction:column;gap:3px;min-width:0;text-align:left}
            .bd-mfs-native-copy strong{font-size:15px;line-height:1.35;color:#111827}
            .bd-mfs-native-copy small{font-size:13px;line-height:1.4;color:#6b7280}
            .bd-mfs-radio-row{align-items:center!important}
            .bd-mfs-radio-row input[type=radio]{flex:0 0 auto!important;margin-right:14px!important;position:static!important;transform:none!important}
            .bd-mfs-radio-row .magic-radio + label:before,.bd-mfs-radio-row .magic-radio + label:after{left:0!important}
            .bd-mfs-radio-row .magic-radio + label{padding-left:34px!important}
            @media(max-width:520px){.bd-mfs-native-label{gap:11px;padding:10px 0!important}.bd-mfs-native-logo{width:76px;height:46px;flex-basis:76px}.bd-mfs-native-logo img{max-width:64px;max-height:33px}.bd-mfs-native-copy strong{font-size:14px}.bd-mfs-native-copy small{font-size:12px}}
        </style>
        <script>
        (function(){
            function escapeHtml(value){
                return String(value ?? '').replace(/[&<>'"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[c];});
            }
            function enhance(template){
                if(!template || template.dataset.done==='1') return false;
                const methodName=template.dataset.methodName||'';
                let host=template.closest('.list-group-item,.payment-method-item,.form-check,li,.payment-method');
                if(!host){
                    const radio=document.querySelector('input[type="radio"][value="'+CSS.escape(methodName)+'"]');
                    host=radio?.closest('.list-group-item,.payment-method-item,.form-check,li,.payment-method')||radio?.parentElement;
                }
                if(!host) return false;
                const radio=host.querySelector('input[type="radio"]') || document.querySelector('input[type="radio"][value="'+CSS.escape(methodName)+'"]');
                let label=null;
                if(radio?.id) label=host.querySelector('label[for="'+CSS.escape(radio.id)+'"]') || document.querySelector('label[for="'+CSS.escape(radio.id)+'"]');
                if(!label) label=host.querySelector('label');
                if(!label) return false;

                const title=escapeHtml(template.dataset.title);
                const description=escapeHtml(template.dataset.description);
                const logo=template.dataset.logo||'';
                label.innerHTML='<span class="bd-mfs-native-logo"><img src="'+logo+'" alt="'+title+'"></span><span class="bd-mfs-native-copy"><strong>'+title+'</strong><small>'+description+'</small></span>';
                label.classList.add('bd-mfs-native-label');
                host.classList.add('bd-mfs-radio-row');
                template.dataset.done='1';
                template.remove();
                return true;
            }
            function run(){document.querySelectorAll('.bd-mfs-template').forEach(enhance);}
            if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',run,{once:true}); else run();
            setTimeout(run,100); setTimeout(run,500);
            const observer=new MutationObserver(run); observer.observe(document.documentElement,{childList:true,subtree:true});
            setTimeout(()=>observer.disconnect(),5000);
        })();
        </script>
    @endonce
@endif
