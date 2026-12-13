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
        Schema::create('poll_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $table->string('voter_name')->nullable();
            $table->string('voter_identifier'); // IP atau session token anonymous
            $table->json('selected_options'); // [0, 2] index dari options
            $table->timestamps();

            $table->unique(['poll_id', 'voter_identifier']); // 1 vote per orang per poll
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('poll_votes');
    }
};
