<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variation_option_value', function (Blueprint $table) {
            $table->foreignId('product_variation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_option_value_id')->constrained()->cascadeOnDelete();

            $table->primary(
                ['product_variation_id', 'product_option_value_id'],
                'product_variation_option_value_primary',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variation_option_value');
    }
};
