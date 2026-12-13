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
        Schema::create('venue_maps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('template', ['blank', 'theater', 'banquet', 'classroom', 'u_shape'])->default('blank');
            $table->integer('canvas_width')->default(1000);
            $table->integer('canvas_height')->default(700);
            $table->boolean('is_published')->default(false); // tampil ke publik atau tidak
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('venue_maps');
    }
};
