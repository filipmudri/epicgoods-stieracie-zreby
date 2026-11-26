<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Platnosť kupónu
    |--------------------------------------------------------------------------
    | Počet dní, počas ktorých je vygenerovaný kupón platný.
    */
    'coupon_valid_days' => (int) env('SCRATCH_COUPON_VALID_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Limity
    |--------------------------------------------------------------------------
    */
    'max_prizes' => 12,
    'discount_min' => 1,
    'discount_max' => 7,

    /*
    |--------------------------------------------------------------------------
    | Minimálna hodnota objednávky
    |--------------------------------------------------------------------------
    | Žreb získa zákazník pri objednávke nad túto sumu (v €). V deme sa
    | zobrazuje len informatívne.
    */
    'min_order_total' => 50,

    /*
    |--------------------------------------------------------------------------
    | Návnadové symboly
    |--------------------------------------------------------------------------
    | Pri prehre sa na žrebe musia objaviť tri symboly, ktoré nie sú rovnaké.
    | Ak je nastavených výhier málo, doplnia sa tieto symboly, aby bol
    | žreb stále pestrý.
    */
    'decoy_symbols' => ['🍒', '🍬', '⭐', '🍩', '🥤', '🍿'],

];
