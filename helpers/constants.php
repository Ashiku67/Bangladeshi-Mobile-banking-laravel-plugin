<?php

foreach ([
    'bkash' => 'BKASH_PAYMENT_METHOD_NAME',
    'nagad' => 'NAGAD_PAYMENT_METHOD_NAME',
    'rocket' => 'ROCKET_PAYMENT_METHOD_NAME',
    'upay' => 'UPAY_PAYMENT_METHOD_NAME',
] as $method => $constant) {
    if (! defined($constant)) {
        define($constant, 'bd_mfs_' . $method);
    }
}
