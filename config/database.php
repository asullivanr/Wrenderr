<?php

return [
    'default' => 'sqlite',
    'connections' => [
        'sqlite' => [
            'driver' => 'sqlite',
            'database' => '/database/wrenderr.sqlite',
            'busy_timeout' => 5000,
            'transaction_mode' => 'IMMEDIATE',
        ],
    ],
];
