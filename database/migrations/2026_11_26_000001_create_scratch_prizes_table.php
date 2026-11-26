<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scratch_prizes', function (Blueprint $table) {
            $table->id();
            $table->string('emoji', 32);
            $table->string('name', 80);
            $table->string('type', 16);                       // App\Enums\PrizeType
            $table->decimal('value', 6, 2)->nullable();        // hodnota zľavy v €
            $table->decimal('probability', 5, 2);              // 0.00 – 100.00 %
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scratch_prizes');
    }
};
