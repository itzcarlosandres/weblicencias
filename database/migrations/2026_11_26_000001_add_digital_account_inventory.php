<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            $table->string('delivery_type', 20)->default('license')->index();
            $table->text('account_credentials')->nullable();
            $table->string('account_fingerprint', 64)->nullable();
            $table->unique(['product_id', 'account_fingerprint']);
        });
        Schema::create('order_item_licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('license_id')->unique()->constrained()->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        throw new LogicException('Esta migración contiene datos de entrega y no admite reversión automática.');
    }
};
