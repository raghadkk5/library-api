<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('preparing')->index();   // preparing | shipped | received
            $table->string('payment_status')->default('unpaid');       // unpaid | paid
            $table->string('location');
            $table->string('payment_info');
            $table->decimal('total_price', 10, 2)->default(0);
            $table->boolean('stock_deducted')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
