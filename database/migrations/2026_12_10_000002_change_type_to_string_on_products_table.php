<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('type', 100)->default('license')->change();
        });
    }

    public function down(): void
    {
        // Keep string type to avoid truncating custom product types.
    }
};
