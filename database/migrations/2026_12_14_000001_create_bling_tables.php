<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bling_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('connected_at')->nullable();
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bling_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 24); // product | sale | stock | pull_products
            $table->string('reference', 80);
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('status', 16); // ok | erro | simulado
            $table->string('mode', 16); // teste | producao
            $table->string('external_id', 80)->nullable();
            $table->text('message')->nullable();
            $table->json('payload')->nullable();
            $table->unsignedInteger('attempts')->default(1);
            $table->timestamps();
            $table->index(['store_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bling_sync_logs');
        Schema::dropIfExists('bling_connections');
    }
};
