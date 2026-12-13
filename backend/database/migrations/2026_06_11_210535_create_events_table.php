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
    Schema::create('events', function (Blueprint $table) {
        $table->id();
        $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
        $table->string('name');
        $table->string('slug')->unique();
        $table->string('theme')->nullable();
        $table->text('description')->nullable();
        $table->string('category'); // festival, seminar, workshop, turnamen, konser
        $table->string('location');
        $table->dateTime('start_date');
        $table->dateTime('end_date');
        $table->integer('quota')->default(0);
        $table->string('target_participants')->nullable();
        $table->string('logo')->nullable();
        $table->string('banner')->nullable();
        $table->enum('status', ['draft', 'published', 'ongoing', 'completed', 'cancelled'])->default('draft');
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
