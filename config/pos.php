<?php

return [
    'version' => '0.2.0',

    // Consulta pública de CNPJ (dados da Receita Federal). Sobrescreva para apontar a um espelho.
    'cnpj_api_url' => env('POS_CNPJ_API_URL', 'https://brasilapi.com.br/api/cnpj/v1'),

    'currency' => 'BRL',
    'timezone' => env('APP_TIMEZONE', 'America/Sao_Paulo'),

    'mei_annual_limit_cents' => (int) env('POS_MEI_ANNUAL_LIMIT_CENTS', 8100000),
    'cashier_withdrawal_limit_cents' => (int) env('POS_CASHIER_WITHDRAWAL_LIMIT_CENTS', 30000),

    'drivers' => [
        'printer' => env('POS_PRINTER_DRIVER', 'browser'),
        'payment' => env('POS_PAYMENT_DRIVER', 'manual'),
        'notification' => env('POS_NOTIFICATION_DRIVER', 'mail'),
        'fiscal' => env('POS_FISCAL_DRIVER', 'none'),
        'erp' => env('POS_ERP_DRIVER', 'none'),
    ],

    // Bling API v3 (OAuth2). Sem credencial, a sincronização roda em modo teste.
    'bling' => [
        'client_id' => env('BLING_CLIENT_ID'),
        'client_secret' => env('BLING_CLIENT_SECRET'),
        'base_url' => env('BLING_BASE_URL', 'https://api.bling.com.br/Api/v3'),
        'auth_url' => env('BLING_AUTH_URL', 'https://www.bling.com.br/Api/v3/oauth/authorize'),
        'token_url' => env('BLING_TOKEN_URL', 'https://www.bling.com.br/Api/v3/oauth/token'),
    ],

    // Comparador de fornecedores: queda mínima (%) para destacar no painel.
    'supplier_price_drop_percent' => (float) env('POS_SUPPLIER_PRICE_DROP_PERCENT', 5),

    'webhooks' => [
        'timeout_seconds' => (int) env('POS_WEBHOOK_TIMEOUT', 5),
        'max_attempts' => (int) env('POS_WEBHOOK_MAX_ATTEMPTS', 3),
    ],
];
