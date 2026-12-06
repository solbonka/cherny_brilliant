<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('onec_ref')->nullable()->unique();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('onec_ref')->nullable()->unique();
            $table->decimal('stock', 12, 3)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['onec_ref']);
            $table->dropColumn(['onec_ref', 'stock']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['onec_ref']);
            $table->dropColumn('onec_ref');
        });
    }
};
