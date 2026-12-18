<?php

return [
    'version' => trim(file_get_contents(__DIR__.'/../VERSION')),
    'name' => 'Wrenderr',
    'key' => file_get_contents('/config/app.key'),
    'cipher' => 'AES-256-CBC',
    'debug' => false,
    'timezone' => 'UTC',
];
