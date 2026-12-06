<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('shop_title')->nullable();
            $table->text('shop_description')->nullable();
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->string('shop_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['shop_title', 'shop_description']);
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropColumn('shop_name');
        });
    }
};
