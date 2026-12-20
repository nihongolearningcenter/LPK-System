<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->decimal('passing_grade', 5, 2)->nullable()->after('duration_minutes');
            $table->boolean('is_locked')->default(false)->after('is_published');
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->foreignId('lesson_id')->nullable()->after('subject_id')->constrained('lessons')->nullOnDelete();
            $table->decimal('passing_grade', 5, 2)->nullable()->after('max_score');
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lesson_id');
            $table->dropColumn('passing_grade');
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->dropColumn(['passing_grade', 'is_locked']);
        });
    }
};
