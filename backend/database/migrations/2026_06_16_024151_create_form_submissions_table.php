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
    Schema::create('form_submissions', function (Blueprint $table) {
        $table->id();
        $table->foreignId('event_form_id')->constrained()->cascadeOnDelete();
        $table->json('data'); // semua jawaban tersimpan di sini
        $table->string('qr_code')->unique()->nullable();
        $table->enum('status', ['pending', 'verified', 'rejected'])->default('pending');
        $table->string('submitted_name')->nullable(); // nama dari submission
        $table->string('submitted_email')->nullable(); // email dari submission
        $table->timestamp('verified_at')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('form_submissions');
    }
};
