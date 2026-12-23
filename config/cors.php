<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | CORS выключен: заявки отправляются только с сервера сайта. Из JavaScript
    | в браузере API недоступен — ключ в коде страницы увидел бы любой посетитель.
    | Остальные параметры ниже действуют, только если вернуть 'paths' => ['api/*'].
    |
    */

    'paths' => [],

    'allowed_methods' => ['POST', 'OPTIONS'],

    'allowed_origins' => ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Content-Type', 'Accept', 'X-Api-Key', 'X-Requested-With'],

    'exposed_headers' => ['Retry-After', 'X-RateLimit-Limit', 'X-RateLimit-Remaining'],

    'max_age' => 86400,

    'supports_credentials' => false,

];
