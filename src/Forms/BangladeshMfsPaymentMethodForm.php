<?php

namespace Ashikul\BangladeshMfs\Forms;

use Botble\Payment\Forms\PaymentMethodForm;
use Botble\Payment\Models\Payment;
use Botble\Payment\Enums\PaymentMethodEnum;
use Ashikul\BangladeshMfs\Support\MfsConfig;

class BangladeshMfsPaymentMethodForm extends PaymentMethodForm
{
    public function setup(): void
    {
        parent::setup();
        $method = (string) $this->getRequest()->route('method', 'bkash');
        $title = ucfirst($method);
        $this->paymentMethod($method)
            ->paymentMethodName($title)
            ->paymentMethodDescription("Accept {$title} merchant API or personal-number payments.")
            ->paymentMethodLogo(MfsConfig::logoDataUri($method));
    }
}
