<?php

return [
    'catalog_url' => env('CATALOG_URL', 'http://catalog:8000'),
    'inventory_url' => env('INVENTORY_URL', 'http://inventory:8000'),
    'validate_products' => env('VALIDATE_PRODUCTS', true),
];