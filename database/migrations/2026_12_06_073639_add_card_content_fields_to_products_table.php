<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->text('composition')->nullable()->after('material');
            $table->text('model_measurements')->nullable()->after('composition');
            $table->text('product_measurements')->nullable()->after('model_measurements');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['composition', 'model_measurements', 'product_measurements']);
        });
    }
};
