<?php

return [
    [
        'name' => 'Bangladesh MFS payments',
        'flag' => 'bd-mfs.index',
    ],
    [
        'name' => 'Verify personal MFS payments',
        'flag' => 'bd-mfs.verify',
        'parent_flag' => 'bd-mfs.index',
    ],
];
