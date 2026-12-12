<?php

return [
    'name' => 'Wrenderr',
    'key' => file_get_contents('/config/app.key'),
    'cipher' => 'AES-256-CBC',
    'debug' => false,
    'timezone' => 'UTC',
];
