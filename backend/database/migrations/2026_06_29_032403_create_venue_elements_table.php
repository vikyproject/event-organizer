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
        Schema::create('venue_elements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_map_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['chair', 'table', 'booth', 'stage', 'entrance', 'exit', 'wall', 'label']);
            $table->string('label')->nullable(); // misal "A1", "Meja 5", "Booth Sponsor"
            $table->integer('pos_x');
            $table->integer('pos_y');
            $table->integer('width')->default(40);
            $table->integer('height')->default(40);
            $table->integer('rotation')->default(0); // derajat 0-360
            $table->string('color')->nullable(); // hex color custom
            $table->foreignId('participant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('team_id')->nullable()->constrained()->nullOnDelete();
            $table->json('meta')->nullable(); // data tambahan bebas
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('venue_elements');
    }
};
