<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Zjednodušená objednávka – iba pre simuláciu nákupu v deme.
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 32)->nullable()->unique();
            $table->json('items');                                 // [{sku, name, variant, emoji, price, qty, total}]
            $table->unsignedInteger('subtotal');                   // v centoch
            $table->unsignedInteger('discount')->default(0);       // v centoch
            $table->unsignedInteger('total');                      // v centoch
            $table->string('coupon_code', 32)->nullable();
            $table->string('coupon_type', 16)->nullable();         // discount | gift
            $table->string('coupon_label', 80)->nullable();        // napr. „Zľava 2 €“
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
