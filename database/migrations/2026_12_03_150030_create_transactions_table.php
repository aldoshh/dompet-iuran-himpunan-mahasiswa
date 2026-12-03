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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('tx_hash')->nullable()->unique();

            $table->foreignId('member_id')
                ->nullable()
                ->constrained('members')
                ->nullOnDelete();

            $table->foreignId('payment_period_id')
                ->nullable()
                ->constrained('payment_periods')
                ->nullOnDelete();

            $table->string('wallet_address')->nullable();
            $table->enum('transaction_type', ['contribution', 'expense'])->index();
            $table->unsignedBigInteger('amount_rupiah');
            $table->text('description')->nullable();
            $table->enum('status', ['pending', 'confirmed', 'failed'])->default('pending')->index();

            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->unsignedBigInteger('block_number')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
