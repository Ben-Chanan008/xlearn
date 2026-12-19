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
        // Payments go through Stripe now, so card details are never stored
        Schema::dropIfExists('card_details');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('card_details', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(\App\Models\User::class, 'user_id')->constrained()->onDelete('cascade');
            $table->string('name_on_card');
            $table->string('card_number');
            $table->string('expiry_date', 5);
            $table->text('cvv');
            $table->timestamps();
        });
    }
};
