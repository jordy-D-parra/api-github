<?php

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['GET'],
    'allowed_origins' => [
        'http://localhost:5500',
        'http://127.0.0.1:5500',
        'http://localhost:8000', 
        'https://jordy-d-parra.github.io',
    ],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];