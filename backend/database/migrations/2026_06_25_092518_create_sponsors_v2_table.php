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
        Schema::create('sponsorship_prospects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('company_name');
            $table->string('industry')->nullable(); // F&B, Tech, Fashion, dll
            $table->string('contact_person')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->text('notes')->nullable();
            $table->enum('package', ['platinum', 'gold', 'silver', 'bronze', 'custom'])->nullable();
            $table->decimal('offered_amount', 15, 2)->nullable();
            $table->enum('status', ['prospect', 'contacted', 'negotiating', 'proposal_sent', 'confirmed', 'rejected'])
                ->default('prospect');
            $table->integer('acceptance_score')->nullable(); // 0-100, dari AI prediction
            $table->text('ai_analysis')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sponsors_v2');
    }
};
