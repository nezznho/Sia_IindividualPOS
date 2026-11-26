<?php

/*
|--------------------------------------------------------------------------
| Partner system integrations
|--------------------------------------------------------------------------
| Every URL, key and token comes from .env - nothing is hard-coded here.
| See INTEGRATION.md for what each system is used for.
*/

return [

    // Timeout (seconds) for background calls (jobs, commands)
    'timeout' => (int) env('INTEGRATION_TIMEOUT', 10),

    // Shorter timeout for calls made while rendering a page, so a partner
    // that is down never makes a POS page slow
    'ui_timeout' => (int) env('INTEGRATION_UI_TIMEOUT', 3),

    // Retries for timeouts and 5xx answers (background calls only)
    'retries' => 2,

    // Minutes to cache Inventory items and Marketing promotions
    'cache_minutes' => 10,

    'push_payments'          => filter_var(env('INTEGRATION_PUSH_PAYMENTS', true), FILTER_VALIDATE_BOOLEAN),
    'push_customers_to_crm'  => filter_var(env('INTEGRATION_PUSH_CUSTOMERS_TO_CRM', true), FILTER_VALIDATE_BOOLEAN),

    'systems' => [
        'payment' => [
            'label'       => 'Payment',
            'owner'       => 'Mater',
            'base_url'    => env('PAYMENT_API_BASE_URL'),
            'key'         => env('PAYMENT_API_KEY'),
            'key_header'  => 'X-API-Key',
            'health_url'  => env('PAYMENT_HEALTH_URL'), // default: {base}/health
            'key_required'=> true,
        ],
        'crm' => [
            'label'       => 'CRM',
            'owner'       => 'Mark',
            'base_url'    => env('CRM_API_BASE_URL'),
            'key'         => env('CRM_API_TOKEN'),
            'key_header'  => 'Authorization', // sent as "Bearer <token>"
            'health_url'  => env('CRM_HEALTH_URL'), // default: http://host/up
            'key_required'=> true,
            // Optional: id of the "POS Customer" tag in the CRM
            'pos_tag_id'  => env('CRM_POS_CUSTOMER_TAG_ID'),
        ],
        'inventory' => [
            'label'       => 'Inventory',
            'owner'       => 'Kleyr',
            'base_url'    => env('INVENTORY_API_BASE_URL'),
            'key'         => env('INVENTORY_API_KEY'),
            'key_header'  => env('INVENTORY_API_KEY_HEADER', 'X-API-KEY'),
            'health_url'  => env('INVENTORY_HEALTH_URL'),
            'key_required'=> false, // auth not confirmed yet; key sent if set
        ],
        'marketing' => [
            'label'       => 'Marketing',
            'owner'       => 'Malabha',
            'base_url'    => env('MARKETING_API_BASE_URL'),
            'key'         => env('MARKETING_API_KEY'),
            'key_header'  => 'x-api-key',
            'health_url'  => env('MARKETING_HEALTH_URL'),
            'key_required'=> false, // /campaigns is public for now; key sent if set
        ],
    ],
];
