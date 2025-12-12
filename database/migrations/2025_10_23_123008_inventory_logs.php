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
        Schema::create('inventory_logs', function (Blueprint $table) {
            $table->id();
            $table->string('movement_id')->unique(); // e.g., MVT1001

            // Foreign Keys
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->onDelete('cascade');
            $table->foreignId('inventory_batch_id')->nullable()->constrained('inventory_batches')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // Details
            $table->string('movement_type'); // 'sale', 'add', 'expired', 'deduct'
            $table->decimal('quantity_change', 10, 2); // negative or positive
            $table->decimal('cost', 10, 2)->default(0);

            // Snapshots (Para sa View Modal)
            $table->decimal('old_quantity', 10, 2);
            $table->decimal('new_quantity', 10, 2);
            $table->text('reason')->nullable();

            $table->timestamp('movement_date');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
