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
    Schema::create('form_fields', function (Blueprint $table) {
        $table->id();
        $table->foreignId('event_form_id')->constrained()->cascadeOnDelete();
        $table->string('label');
        $table->string('field_key'); // unique key untuk identify field
        $table->enum('type', [
            'text', 'email', 'number', 'phone',
            'textarea', 'select', 'radio', 'checkbox',
            'date', 'file', 'section'
        ]);
        $table->json('options')->nullable(); // untuk select/radio/checkbox
        $table->boolean('required')->default(false);
        $table->string('placeholder')->nullable();
        $table->string('helper_text')->nullable();
        $table->integer('order')->default(0);
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('form_fields');
    }
};
