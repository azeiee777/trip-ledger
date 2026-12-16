<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Currency
    |--------------------------------------------------------------------------
    |
    | Every amount in TripLedger is stored and settled in a single currency.
    |
    */

    'currency' => [
        'code' => 'INR',
        'symbol' => '₹',
    ],

    /*
    |--------------------------------------------------------------------------
    | Display timezone
    |--------------------------------------------------------------------------
    |
    | Timestamps are stored in UTC (config/app.php). "Today", reporting periods
    | and anything shown on screen use this timezone instead, so an expense
    | added at 1 am in India is not dated yesterday.
    |
    */

    'timezone' => env('APP_DISPLAY_TIMEZONE', 'Asia/Kolkata'),

    'per_page' => 20,

];
