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
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->decimal('base_price', 10, 2);
            $table->decimal('weekend_price', 10, 2);
            $table->integer('max_guests');
            $table->integer('min_nights')->default(1);
            $table->decimal('cleaning_fee', 10, 2);
            $table->decimal('security_deposit', 10, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
