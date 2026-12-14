<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('contact')->nullable();
            $table->string('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['store_id', 'name']);
        });

        Schema::create('supplier_quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->string('normalized_name');
            $table->string('unit', 16)->default('un');
            $table->unsignedBigInteger('price_cents');
            $table->date('quoted_at');
            $table->string('source', 16)->default('manual'); // manual | csv
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->index(['store_id', 'normalized_name', 'quoted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_quotes');
        Schema::dropIfExists('suppliers');
    }
};
