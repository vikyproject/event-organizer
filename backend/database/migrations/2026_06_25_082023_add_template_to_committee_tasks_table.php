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
        Schema::table('committee_tasks', function (Blueprint $table) {
            $table->foreignId('task_template_id')->nullable()->after('committee_id')
                ->constrained()->nullOnDelete();
            $table->integer('points_earned')->default(0)->after('rating');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('committee_tasks', function (Blueprint $table) {
            //
        });
    }
};
