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
        Schema::create('contract_deployments', function (Blueprint $table) {
            $table->id();
            $table->string('contract_address');
            $table->string('network_name');
            $table->unsignedBigInteger('chain_id')->index();
            $table->string('deployer_address');
            $table->string('deployment_tx_hash')->nullable();
            $table->timestamp('deployed_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contract_deployments');
    }
};
