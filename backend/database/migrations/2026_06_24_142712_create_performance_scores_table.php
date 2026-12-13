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
        Schema::create('performance_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('committee_id')->constrained()->cascadeOnDelete();
            $table->integer('attendance_score')->default(0);   // 0-100
            $table->integer('task_score')->default(0);          // 0-100
            $table->integer('responsiveness_score')->default(0); // 0-100, manual input admin
            $table->integer('total_score')->default(0);         // rata-rata
            $table->string('badge')->nullable(); // Gold, Silver, Bronze, etc
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('performance_scores');
    }
};
