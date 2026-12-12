<?php

return [

    'jwt_secret' => env('JWT_SECRET'),

    // Segundos que se recuerda que una sesión está vigente, solo para consultas (GET)
    'session_ttl' => (int) env('SESSION_CHECK_TTL', 5),

    'services' => [

        'identity' => env('IDENTITY_URL', 'http://identity:8000'),

        'catalog' => env('CATALOG_URL', 'http://catalog:8000'),

        'inventory' => env('INVENTORY_URL', 'http://inventory:8000'),

        'purchase' => env('PURCHASE_URL', 'http://purchase:8000'),

        'notifications' => env('NOTIFICATIONS_URL', 'http://notifications:8000'),

        'audit' => env('AUDIT_URL', 'http://ms-auditoria:8005'),

        'reports' => env('REPORTS_URL', 'http://ms-reportes:8007'),

    ],

];
