<?php

return [
    'app_name' => 'Kue Mama Kembar',
    'debug'    => getenv('APP_DEBUG') === '1',
    'timezone' => 'Asia/Makassar',

    'require_login' => true,

    'db' => [
        'host'    => getenv('DB_HOST') ?: '127.0.0.1',
        'port'    => getenv('DB_PORT') ?: '3306',
        'name'    => getenv('DB_NAME') ?: 'db_kue_mama_kembar_tubes',
        'user'    => getenv('DB_USER') ?: 'root',
        'pass'    => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],

    'po_min_qty'        => 20,
    'dp_threshold'      => 200000,
    'goreng_lead_hours' => 2,

    'per_page' => 15,
];

//