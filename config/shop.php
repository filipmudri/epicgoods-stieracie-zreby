<?php

/*
|--------------------------------------------------------------------------
| Simulácia košíka
|--------------------------------------------------------------------------
| Demo produkty pre pokladňu. Ceny sú v centoch, aby výpočty neboli
| zaťažené zaokrúhľovaním desatinných čísel.
|
| Predvolený košík má súčet 50,82 € – tesne nad hranicou pre žreb, takže
| odobratím jedného kusu sa dá hneď otestovať objednávka bez žrebu.
*/

return [

    'currency' => 'EUR',

    'products' => [
        'monster-mango' => [
            'name' => 'Monster Energy Mango Loco',
            'variant' => 'Plechovka 500 ml',
            'emoji' => '🥤',
            'price' => 249,
            'default_qty' => 6,
        ],
        'takis-fuego' => [
            'name' => 'Takis Fuego',
            'variant' => 'Chili & limetka, 280 g',
            'emoji' => '🌶️',
            'price' => 549,
            'default_qty' => 2,
        ],
        'mystery-box' => [
            'name' => 'Mystery box Mini',
            'variant' => '8 – 10 prekvapení',
            'emoji' => '📦',
            'price' => 2490,
            'default_qty' => 1,
        ],
        'reeses-cups' => [
            'name' => "Reese's Peanut Butter Cups",
            'variant' => '2 ks, 42 g',
            'emoji' => '🍫',
            'price' => 199,
            'default_qty' => 0,
        ],
        'prime-ice-pop' => [
            'name' => 'Prime Hydration Ice Pop',
            'variant' => 'Fľaša 500 ml',
            'emoji' => '🧃',
            'price' => 399,
            'default_qty' => 0,
        ],
    ],

    'max_qty' => 20,

];
