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
    Schema::create('event_forms', function (Blueprint $table) {
        $table->id();
        $table->foreignId('event_id')->constrained()->cascadeOnDelete();
        $table->string('title');
        $table->text('description')->nullable();
        $table->enum('type', ['participant', 'visitor', 'volunteer', 'sponsor', 'custom'])
              ->default('participant');
        $table->boolean('is_active')->default(true);
        $table->boolean('generate_qr')->default(true);
        $table->integer('quota')->default(0); // 0 = unlimited
        $table->timestamp('closes_at')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_forms');
    }
};
