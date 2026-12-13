<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::table('documents', function (Blueprint $table) {
        // Tambah kolom untuk tracking asal form
        $table->foreignId('form_submission_id')->nullable()->after('event_id')
              ->constrained('form_submissions')->nullOnDelete();
        $table->string('form_title')->nullable()->after('form_submission_id');
    });

    // Update enum category
    DB::statement("ALTER TABLE documents MODIFY COLUMN category ENUM(
        'proposal','proposal_sponsorship','rundown','surat',
        'lpj','tor','form_upload','lainnya'
    )");
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            //
        });
    }
};
