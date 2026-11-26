<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scratch_tickets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            // Žreb patrí k objednávke (1:1). Testovacie žreby z administrácie
            // (is_preview) objednávku nemajú a ich kupón sa nedá uplatniť.
            $table->foreignId('order_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->boolean('is_preview')->default(false);

            // Snapshot výhry v čase vygenerovania – žreb sa nezmení,
            // ani keď admin neskôr upraví nastavenia.
            $table->string('prize_type', 16);
            $table->string('prize_name', 80);
            $table->string('prize_emoji', 32);
            $table->decimal('prize_value', 6, 2)->nullable();

            $table->json('symbols');                            // 3 emoji na žrebe
            $table->json('revealed_cells')->nullable();         // už zotreté políčka, napr. [0, 2]
            $table->string('coupon_code', 32)->nullable()->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revealed_at')->nullable();
            $table->timestamp('coupon_used_at')->nullable();
            $table->foreignId('used_on_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scratch_tickets');
    }
};
