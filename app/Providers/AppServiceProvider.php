<?php

namespace App\Providers;

use App\Services\ScratchCard\CouponGenerator;
use App\Services\ScratchCard\PrizeDrawer;
use App\Services\ScratchCard\SymbolGenerator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PrizeDrawer::class, fn () => new PrizeDrawer);
        $this->app->bind(CouponGenerator::class, fn () => new CouponGenerator);
        $this->app->bind(SymbolGenerator::class, fn () => new SymbolGenerator(
            decoys: config('scratch.decoy_symbols', []),
        ));
    }

    public function boot(): void
    {
        //
    }
}
