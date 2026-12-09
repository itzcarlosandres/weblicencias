<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->unsignedBigInteger('mercadopago_amount_cents')->nullable();
            $table->decimal('mercadopago_exchange_rate', 18, 6)->nullable();
            $table->string('mercadopago_currency', 3)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['mercadopago_amount_cents', 'mercadopago_exchange_rate', 'mercadopago_currency']);
        });
    }
};
