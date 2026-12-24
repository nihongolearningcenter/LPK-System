<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            if (!Schema::hasColumn('assignments', 'is_locked')) {
                $table->boolean('is_locked')->default(false)->after('passing_grade');
            }
            if (!Schema::hasColumn('assignments', 'part1_passing_grade')) {
                $table->decimal('part1_passing_grade', 5, 2)->nullable()->after('passing_grade');
            }
            if (!Schema::hasColumn('assignments', 'part2_instruction')) {
                $table->text('part2_instruction')->nullable()->after('description');
            }
        });

        if (!Schema::hasTable('assignment_questions')) {
            Schema::create('assignment_questions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
                $table->text('question_text');
                $table->string('option_a');
                $table->string('option_b');
                $table->string('option_c');
                $table->string('option_d');
                $table->enum('correct_option', ['A', 'B', 'C', 'D']);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        Schema::table('submissions', function (Blueprint $table) {
            if (!Schema::hasColumn('submissions', 'part1_answers')) {
                $table->json('part1_answers')->nullable()->after('file_submission');
            }
            if (!Schema::hasColumn('submissions', 'part1_score')) {
                $table->decimal('part1_score', 5, 2)->nullable()->after('part1_answers');
            }
            if (!Schema::hasColumn('submissions', 'part1_correct_count')) {
                $table->integer('part1_correct_count')->nullable()->after('part1_score');
            }
            if (!Schema::hasColumn('submissions', 'part1_total_count')) {
                $table->integer('part1_total_count')->nullable()->after('part1_correct_count');
            }
            if (!Schema::hasColumn('submissions', 'part1_passed')) {
                $table->boolean('part1_passed')->default(false)->after('part1_total_count');
            }
            if (!Schema::hasColumn('submissions', 'part1_submitted_at')) {
                $table->datetime('part1_submitted_at')->nullable()->after('part1_passed');
            }
            if (!Schema::hasColumn('submissions', 'part2_photo')) {
                $table->string('part2_photo')->nullable()->after('part1_submitted_at');
            }
            if (!Schema::hasColumn('submissions', 'part2_recording')) {
                $table->string('part2_recording')->nullable()->after('part2_photo');
            }
            if (!Schema::hasColumn('submissions', 'part2_notes')) {
                $table->text('part2_notes')->nullable()->after('part2_recording');
            }
            if (!Schema::hasColumn('submissions', 'part2_submitted_at')) {
                $table->datetime('part2_submitted_at')->nullable()->after('part2_notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            foreach ([
                'part1_answers',
                'part1_score',
                'part1_correct_count',
                'part1_total_count',
                'part1_passed',
                'part1_submitted_at',
                'part2_photo',
                'part2_recording',
                'part2_notes',
                'part2_submitted_at',
            ] as $col) {
                if (Schema::hasColumn('submissions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('assignment_questions');

        Schema::table('assignments', function (Blueprint $table) {
            foreach (['is_locked', 'part1_passing_grade', 'part2_instruction'] as $col) {
                if (Schema::hasColumn('assignments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
