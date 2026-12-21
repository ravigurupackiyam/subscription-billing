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
        Schema::create('subscription_segments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained();
            $table->foreignId('plan_id')->constrained();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->decimal('base_price', 12, 2);
            $table->enum('billing_cycle', ['monthly', 'yearly']);
            $table->unsignedBigInteger('included_units');
            $table->decimal('overage_rate', 12, 4);
            $table->timestamps();
            $table->unique(['subscription_id', 'starts_on']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_segments');
    }
};
