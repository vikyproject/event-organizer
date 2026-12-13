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
        Schema::create('knowledge_chunks', function (Blueprint $table) {
            $table->id();
            $table->string('source_type'); // event, document, transaction, participant, tournament
            $table->unsignedBigInteger('source_id');
            $table->foreignId('event_id')->nullable()->constrained()->cascadeOnDelete();
            $table->text('content'); // teks yang di-embed
            $table->json('embedding'); // vector embedding
            $table->json('metadata')->nullable(); // info tambahan (nama event, tanggal, dll)
            $table->timestamps();

            $table->index(['source_type', 'source_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('knowledge_chunks');
    }
};
