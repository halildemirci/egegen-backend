<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void {}

    public function down(): void
    {
        Schema::dropIfExists('product_variation_option_value');
    }
};
