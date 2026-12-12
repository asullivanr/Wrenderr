<?php

return [
    'driver' => 'database',
    'cookie' => 'wrenderr_session',
    'same_site' => 'strict',
    'secure' => getenv('WRENDERR_ACCESS') === 'pangolin',
    'http_only' => true,
    'expire_on_close' => false,
    'lifetime' => (int) (getenv('WRENDERR_MAX_MINUTES') ?: 43200),
    'idle' => (int) (getenv('WRENDERR_IDLE_MINUTES') ?: 60),
];
