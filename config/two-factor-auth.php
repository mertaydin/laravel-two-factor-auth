<?php

return [
    'table' => 'two_factor_authentications',
    'issuer' => env('APP_NAME', 'Laravel'),
    'digits' => 6,
    'period' => 30,
    'window' => 1,
    'recovery_codes' => 8,
    'middleware_redirect' => 'two-factor.challenge',
    'route_prefix' => 'two-factor',
    'route_middleware' => ['web', 'auth'],
];
