<?php

// Starting values. The shop's own till and Daraja keys are entered under Settings → M-Pesa.
return [
    'till' => env('MPESA_TILL'),

    // Where Safaricom may send payment results. Optional: the till also asks Safaricom itself.
    // Without a public address nothing is sent anywhere, because ".invalid" never exists.
    'callback_url' => env('MPESA_CALLBACK_URL', 'https://no-callback.invalid/mpesa'),
];
