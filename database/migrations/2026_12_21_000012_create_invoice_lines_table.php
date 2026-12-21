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
        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_segment_id')->constrained();
            $table->date('from_date');
            $table->date('to_date');
            $table->unsignedBigInteger('included_units');
            $table->unsignedBigInteger('used_units');
            $table->unsignedBigInteger('overage_units');
            $table->decimal('base_amount', 14, 2);
            $table->decimal('overage_amount', 14, 2);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_lines');
    }
};
