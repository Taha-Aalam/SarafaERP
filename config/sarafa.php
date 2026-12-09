<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Loyalty manual-adjustment caps (S3b)
    |--------------------------------------------------------------------------
    |
    | Caps on staff-initiated manual loyalty adjustments via CRM
    | (CustomerCrmController::adjustLoyalty). Billing formula earning /
    | redemption is unaffected. Cashier and salesperson actors are capped;
    | manager and admin are exempt (the override path). Amounts are in
    | loyalty points. The daily cap is a rolling calendar-day cumulative
    | over that staff user's manual adjustments.
    |
    */

    'loyalty' => [
        'manual_adjust_per_txn_cap' => (int) env('LOYALTY_MANUAL_PER_TXN_CAP', 1000),
        'manual_adjust_daily_cap' => (int) env('LOYALTY_MANUAL_DAILY_CAP', 5000),
    ],

];
