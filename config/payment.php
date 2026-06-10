<?php

return [
    'manual' => [
        'currency' => env('PAYMENT_CURRENCY', 'BOB'),
        'amount' => (float) env('PAYMENT_AMOUNT', 700),
        'bank_name' => env('PAYMENT_BANK_NAME', 'Banco Union'),
        'account_number' => env('PAYMENT_ACCOUNT_NUMBER', '000-0000000'),
        'account_holder' => env('PAYMENT_ACCOUNT_HOLDER', 'CUP FICCT'),
        'reference_label' => env('PAYMENT_REFERENCE_LABEL', 'Codigo de inscripcion'),
    ],
];
