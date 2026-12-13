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
    Schema::create('sponsors', function (Blueprint $table) {
        $table->id();
        $table->foreignId('event_id')->constrained()->cascadeOnDelete();
        $table->string('company_name');
        $table->string('contact_person')->nullable();
        $table->string('email')->nullable();
        $table->string('phone')->nullable();
        $table->string('package')->nullable(); // gold, silver, bronze
        $table->decimal('amount', 15, 2)->default(0);
        $table->enum('status', ['prospect', 'contacted', 'negotiating', 'confirmed', 'rejected'])->default('prospect');
        $table->string('logo')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sponsors');
    }
};
