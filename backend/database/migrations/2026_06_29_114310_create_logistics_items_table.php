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
        Schema::create('logistics_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name');
            $table->enum('source', ['rental', 'borrowed', 'owned', 'purchased'])->default('rental');
            $table->integer('quantity')->default(1);
            $table->decimal('rental_cost', 15, 2)->nullable();
            $table->date('pickup_date')->nullable();
            $table->date('return_due_date')->nullable();
            $table->date('returned_at')->nullable();
            $table->enum('condition_out', ['baik', 'rusak_ringan', 'rusak_berat'])->nullable();
            $table->enum('condition_return', ['baik', 'rusak_ringan', 'rusak_berat'])->nullable();
            $table->enum('status', ['planned', 'picked_up', 'in_use', 'returned', 'overdue'])->default('planned');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('logistics_items');
    }
};
