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
        Schema::create('tournaments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('game'); // mobile_legends, free_fire, pubg, valorant
            $table->enum('format', ['single_elimination', 'double_elimination', 'round_robin']);
            $table->integer('max_teams')->default(8);
            $table->integer('team_size')->default(5); // jumlah pemain per tim
            $table->decimal('prize_pool', 15, 2)->default(0);
            $table->text('description')->nullable();
            $table->text('rules')->nullable();
            $table->enum('status', ['registration', 'ongoing', 'completed'])->default('registration');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tournaments');
    }
};
