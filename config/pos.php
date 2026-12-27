<?php

return [
    /*
    |--------------------------------------------------------------------------
    | POS Tax Rate
    |--------------------------------------------------------------------------
    |
    | This is the default tax rate applied to all POS sales.
    | You can change this value anytime and it will affect new sales.
    |
    */
    'tax_rate' => env('POS_TAX_RATE', 16), // Default 16% (Kenya VAT)

    /*
    |--------------------------------------------------------------------------
    | Daily cash-up tolerance
    |--------------------------------------------------------------------------
    |
    | If the money counted at closing (till + cash) differs from the expected
    | money by more than this many shillings, the attendant must write a
    | reason before the day can be closed. 0 means any difference needs a reason.
    |
    */
    'cashup_tolerance' => env('POS_CASHUP_TOLERANCE', 0),

    /*
    |--------------------------------------------------------------------------
    | Weekly stock count day
    |--------------------------------------------------------------------------
    |
    | On this day of the week the attendant also counts every bottle on the
    | shelf before completing the day. The system compares the count with the
    | stock it expects and records anything missing.
    |
    */
    'stock_count_day' => env('POS_STOCK_COUNT_DAY', 'Sunday'),

    /*
    |--------------------------------------------------------------------------
    | Delivery receipt photo
    |--------------------------------------------------------------------------
    |
    | When true, a day where stock was added cannot be completed until at least
    | one photo of the supplier's receipt has been uploaded.
    |
    */
    'require_delivery_receipt' => env('POS_REQUIRE_DELIVERY_RECEIPT', true),
];