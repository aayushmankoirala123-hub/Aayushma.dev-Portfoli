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
        Schema::create('lab_prints', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->string('request_key', 64)->unique();
            $table->string('name', 40);
            $table->string('report', 100);
            $table->unsignedTinyInteger('copies');
            $table->unsignedTinyInteger('discount_percent');
            $table->dateTime('expires_at');
            $table->dateTime('redeemed_at')->nullable();
            $table->unsignedInteger('price_rupees')->nullable();
            $table->timestamps();
            $table->index(['redeemed_at', 'expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lab_prints');
    }
};
