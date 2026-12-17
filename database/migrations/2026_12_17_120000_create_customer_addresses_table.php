<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 80);
            $table->string('recipient_name', 255);
            $table->string('recipient_phone', 16);
            $table->string('address_line1', 255);
            $table->string('address_line2', 255)->nullable();
            $table->string('district', 120);
            $table->string('city', 120);
            $table->string('postal_code', 24)->nullable();
            $table->char('country_code', 2)->default('BD');
            $table->boolean('is_default')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'is_default']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_addresses');
    }
};
