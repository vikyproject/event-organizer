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
    Schema::create('transactions', function (Blueprint $table) {
        $table->id();
        $table->foreignId('event_id')->constrained()->cascadeOnDelete();
        $table->string('title');
        $table->text('description')->nullable();
        $table->enum('type', ['income', 'expense']);
        $table->enum('category', [
            // Income
            'tiket', 'sponsor', 'donasi', 'merchandise', 'lainnya_masuk',
            // Expense
            'venue', 'konsumsi', 'perlengkapan', 'publikasi', 'honorarium',
            'transportasi', 'akomodasi', 'lainnya_keluar'
        ]);
        $table->decimal('amount', 15, 2);
        $table->date('date');
        $table->enum('status', ['planned', 'completed', 'cancelled'])->default('planned');
        $table->string('proof')->nullable(); // foto bukti transaksi
        $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
