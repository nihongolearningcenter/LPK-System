<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            if (!Schema::hasColumn('lessons', 'passing_grade')) {
                $table->decimal('passing_grade', 5, 2)->nullable()->after('duration_minutes');
            }
            if (!Schema::hasColumn('lessons', 'is_locked')) {
                $table->boolean('is_locked')->default(false)->after('is_published');
            }
        });

        Schema::table('assignments', function (Blueprint $table) {
            if (!Schema::hasColumn('assignments', 'lesson_id')) {
                $table->foreignId('lesson_id')->nullable()->after('subject_id')->constrained('lessons')->nullOnDelete();
            }
            if (!Schema::hasColumn('assignments', 'passing_grade')) {
                $table->decimal('passing_grade', 5, 2)->nullable()->after('max_score');
            }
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
