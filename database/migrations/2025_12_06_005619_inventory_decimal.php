<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->decimal('total_stock', 10, 2)->default(0)->change();
        });

        Schema::table('inventory_batches', function (Blueprint $table) {
            $table->decimal('quantity', 10, 2)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->integer('total_stock')->default(0)->change();
        });

        Schema::table('inventory_batches', function (Blueprint $table) {
            $table->integer('quantity')->default(0)->change();
        });
    }
};
