<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Complete {{ ucfirst($transaction->payment_method) }} Payment</title>
    <style>
        :root{--primary:#1473e6;--primary-dark:#0f5fc1;--text:#172033;--muted:#6b7280;--line:#e5e9f0;--surface:#fff;--soft:#f6f8fb;--success:#0f9f6e}
        *{box-sizing:border-box} body{margin:0;background:#f5f7fa;color:var(--text);font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif}
        .page{min-height:100vh;padding:28px 18px 56px}.shell{width:min(1120px,100%);margin:auto}
        .topbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px}
        .back{display:inline-flex;align-items:center;gap:8px;color:#3f4b5f;text-decoration:none;font-weight:700;font-size:14px;padding:10px 13px;border:1px solid #dce2ea;border-radius:10px;background:#fff}.back:hover{border-color:#b9c6d6;background:#f9fbfd}
        .secure{display:flex;align-items:center;gap:7px;color:#667085;font-size:13px}.secure-dot{width:9px;height:9px;background:#22c55e;border-radius:50%;box-shadow:0 0 0 4px #dcfce7}
        .layout{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(310px,.65fr);gap:22px;align-items:start}
        .card{background:var(--surface);border:1px solid var(--line);border-radius:16px;box-shadow:0 10px 30px rgba(16,24,40,.05)}
        .main{padding:28px}.summary{padding:22px;position:sticky;top:20px}
        .eyebrow{color:var(--primary);font-weight:800;font-size:12px;letter-spacing:.08em;text-transform:uppercase;margin-bottom:8px}
        h1{font-size:30px;line-height:1.2;margin:0 0 8px;letter-spacing:-.03em}.lead{margin:0;color:var(--muted);line-height:1.65}
        .steps{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:24px 0}.step{display:flex;align-items:center;gap:8px;color:#667085;font-size:12px;font-weight:700}.step span{display:grid;place-items:center;width:25px;height:25px;border-radius:50%;background:#edf2f7;color:#64748b}.step.active{color:var(--primary)}.step.active span{background:#e8f2ff;color:var(--primary)}
        .notice{display:flex;gap:12px;padding:14px 16px;border-radius:12px;background:#f0f7ff;border:1px solid #d5e8ff;margin-bottom:22px;color:#35516f;font-size:14px;line-height:1.5}.notice b{color:#153e6b}
        .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}.field.full{grid-column:1/-1}label{display:block;margin:0 0 7px;font-size:14px;font-weight:750;color:#253047}
        input,textarea{width:100%;padding:12px 13px;border:1px solid #d6dde7;border-radius:10px;background:#fff;color:#1f2937;font:inherit;outline:none;transition:.18s}input:focus,textarea:focus{border-color:#70aef4;box-shadow:0 0 0 3px rgba(20,115,230,.12)}
        input[type=file]{padding:9px;background:#fafbfc}.hint{font-size:12px;color:#7b8495;margin-top:6px}
        .actions{display:flex;gap:11px;align-items:center;margin-top:22px}.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:44px;border-radius:10px;padding:0 18px;font-weight:800;text-decoration:none;border:1px solid transparent;cursor:pointer;font-size:14px}.btn-primary{background:var(--primary);color:#fff}.btn-primary:hover{background:var(--primary-dark)}.btn-secondary{background:#fff;color:#344054;border-color:#d8dee8}.btn-secondary:hover{background:#f8fafc}
        .method{display:flex;align-items:center;gap:14px;padding-bottom:18px;margin-bottom:18px;border-bottom:1px solid var(--line)}.logo{width:112px;height:58px;border-radius:12px;display:flex;align-items:center;justify-content:center;background:#fff;border:1px solid #edf0f4;padding:7px}.logo img{max-width:96px;max-height:44px;object-fit:contain}.method-title{font-weight:850;font-size:17px}.method-sub{color:var(--muted);font-size:13px;margin-top:3px}
        .money{background:var(--soft);border-radius:12px;padding:8px 15px}.row{display:flex;justify-content:space-between;gap:20px;padding:10px 0;color:#475467;font-size:14px}.row strong{color:#182230;text-align:right}.row.total{border-top:1px dashed #ccd5e1;margin-top:4px;padding-top:15px;color:#111827;font-size:18px;font-weight:900}.row.total strong{font-size:21px;color:var(--primary)}
        .receiver{margin-top:15px;padding:14px;border:1px solid #dfe5ed;border-radius:11px}.receiver small{display:block;color:#697386;margin-bottom:5px}.receiver strong{font-size:19px;letter-spacing:.02em}.copy{float:right;border:0;background:#eaf3ff;color:#1266c3;padding:6px 9px;border-radius:7px;font-weight:800;cursor:pointer}
        .form-errors{margin:0 0 18px;padding:14px 16px;border:1px solid #fecaca;border-radius:12px;background:#fff1f2;color:#991b1b;font-size:14px;line-height:1.5}.form-errors strong{display:block;margin-bottom:5px}.form-errors ul{margin:0;padding-left:20px}.footer-note{display:flex;align-items:flex-start;gap:9px;margin-top:16px;color:#697386;font-size:12px;line-height:1.5}
        @media(max-width:820px){.layout{grid-template-columns:1fr}.summary{position:static;order:-1}.main{padding:22px}.summary{padding:20px}.form-grid{grid-template-columns:1fr}.field.full{grid-column:auto}h1{font-size:25px}}
        @media(max-width:520px){.page{padding:16px 10px 36px}.topbar{margin-bottom:12px}.secure{display:none}.card{border-radius:13px}.main,.summary{padding:18px}.steps{gap:4px}.step{font-size:10px}.step span{width:22px;height:22px}.actions{flex-direction:column-reverse}.btn{width:100%}}
    </style>
</head>
<body>
<div class="page">
    <div class="shell">
        <div class="topbar" data-bd-mfs-ui="1.2.4">
            <a class="back" href="{{ $backUrl }}">← Back to checkout</a>
            <div class="secure"><span class="secure-dot"></span> Secure payment submission · v1.2.4</div>
        </div>
        <div class="layout">
            <main class="card main">
                <div class="eyebrow">Secure payment</div>
                <h1>Complete your {{ ucfirst($transaction->payment_method) }} payment</h1>
                <p class="lead">Send the exact payable amount, then submit your transaction information for verification.</p>
                <div class="steps">
                    <div class="step"><span>1</span> Checkout</div>
                    <div class="step active"><span>2</span> Payment details</div>
                    <div class="step"><span>3</span> Verification</div>
                </div>
                <div class="notice"><div>ⓘ</div><div><b>Important:</b> Use the receiver number shown here and enter the exact transaction ID you receive from {{ ucfirst($transaction->payment_method) }}.</div></div>
                @if ($errors->any())
                    <div class="form-errors" role="alert">
                        <strong>Could not submit payment information.</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div id="client-form-error" class="form-errors" role="alert" style="display:none"></div>
                <form method="post" action="{{ route('bd-mfs.personal.submit') }}" enctype="multipart/form-data" novalidate>
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div class="form-grid">
                        <div class="field">
                            <label>Sender mobile number *</label>
                            <input name="sender_number" required inputmode="numeric" autocomplete="tel" placeholder="01XXXXXXXXX" minlength="11" maxlength="11" pattern="01[3-9][0-9]{8}" value="{{ old('sender_number') }}">
                            <div class="hint">Enter an 11-digit Bangladesh mobile number, for example 01XXXXXXXXX.</div>
                        </div>
                        <div class="field">
                            <label>Transaction ID *</label>
                            <input name="transaction_id" required autocomplete="off" maxlength="120" placeholder="Enter transaction ID" value="{{ old('transaction_id') }}">
                        </div>
                        <div class="field full">
                            <label>Payment screenshot <span style="font-weight:500;color:#7b8495">(optional)</span></label>
                            <input type="file" name="screenshot" accept="image/jpeg,image/png,image/webp">
                            <div class="hint">JPG, PNG or WebP, maximum 4 MB.</div>
                        </div>
                        <div class="field full">
                            <label>Note <span style="font-weight:500;color:#7b8495">(optional)</span></label>
                            <textarea name="customer_note" rows="3" placeholder="Add any helpful payment note">{{ old('customer_note') }}</textarea>
                        </div>
                    </div>
                    <div class="actions">
                        <a class="btn btn-secondary" href="{{ $backUrl }}">Back</a>
                        <button class="btn btn-primary" type="submit">Submit for verification →</button>
                    </div>
                </form>
            </main>
            <aside class="card summary">
                <div class="method">
                    <div class="logo"><img src="{{ \Ashikul\BangladeshMfs\Support\MfsConfig::logoDataUri($transaction->payment_method) }}" alt="{{ ucfirst($transaction->payment_method) }}"></div>
                    <div><div class="method-title">{{ ucfirst($transaction->payment_method) }}</div><div class="method-sub">Personal number payment</div></div>
                </div>
                <div class="money">
                    <div class="row"><span>Order total</span><strong>৳{{ number_format($transaction->order_amount,2) }}</strong></div>
                    <div class="row"><span>Payment charge</span><strong>৳{{ number_format($transaction->fee_amount,2) }}</strong></div>
                    <div class="row total"><span>Total payable</span><strong>৳{{ number_format($transaction->payable_amount,2) }}</strong></div>
                </div>
                <div class="receiver">
                    <small>Send money to</small>
                    <button type="button" class="copy" onclick="navigator.clipboard.writeText('{{ $transaction->receiver_number }}');this.textContent='Copied';setTimeout(()=>this.textContent='Copy',1400)">Copy</button>
                    <strong>{{ $transaction->receiver_number }}</strong>
                </div>
                <div class="footer-note"><span>🔒</span><span>Your payment will remain pending until the transaction is verified by the store administrator.</span></div>
            </aside>
        </div>
    </div>
</div>
<script>
(function () {
    const form = document.querySelector('form');
    const phone = form ? form.querySelector('input[name="sender_number"]') : null;
    const transactionId = form ? form.querySelector('input[name="transaction_id"]') : null;
    const errorBox = document.getElementById('client-form-error');

    function showError(message, field) {
        if (errorBox) {
            errorBox.style.display = 'block';
            errorBox.innerHTML = '<strong>Could not submit payment information.</strong><div>' + message + '</div>';
            errorBox.scrollIntoView({behavior: 'smooth', block: 'center'});
        }
        if (field) field.focus();
    }

    if (phone) {
        phone.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '').slice(0, 11);
            if (errorBox) errorBox.style.display = 'none';
        });
    }

    if (transactionId) {
        transactionId.addEventListener('input', function () {
            if (errorBox) errorBox.style.display = 'none';
        });
    }

    if (form) {
        form.addEventListener('submit', function (event) {
            const number = phone ? phone.value.trim() : '';
            const trx = transactionId ? transactionId.value.trim() : '';

            if (!/^01[3-9][0-9]{8}$/.test(number)) {
                event.preventDefault();
                showError('Enter a valid 11-digit Bangladesh mobile number in 01XXXXXXXXX format.', phone);
                return;
            }

            if (trx.length < 3) {
                event.preventDefault();
                showError('Enter a valid transaction ID containing at least 3 characters.', transactionId);
                return;
            }

            const button = form.querySelector('button[type="submit"]');
            if (button) {
                button.disabled = true;
                button.textContent = 'Submitting…';
            }
        });
    }
})();
</script>
</body>
</html>
