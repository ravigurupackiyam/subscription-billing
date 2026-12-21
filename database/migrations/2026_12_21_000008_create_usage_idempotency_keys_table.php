<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('usage_idempotency_keys', function (Blueprint $table) {
            $table->unsignedBigInteger('merchant_id');
            $table->string('idempotency_key', 64);
            $table->timestamp('created_at')->useCurrent()->index();
            $table->primary(['merchant_id', 'idempotency_key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('usage_idempotency_keys');
    }
};
