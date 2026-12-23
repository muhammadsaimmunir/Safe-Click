<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->text('description')->nullable()->after('title');
            $table->decimal('total_marks', 8, 2)->default(0.00)->after('pass_threshold_percent');
            $table->string('selection_mode', 24)->default('manual')->after('release_mode');
            $table->timestamp('published_at')->nullable()->after('status');
            $table->timestamp('closed_at')->nullable()->after('published_at');
            $table->timestamp('archived_at')->nullable()->after('closed_at');
        });

        Schema::table('exam_questions', function (Blueprint $table) {
            $table->string('selection_source', 16)->default('manual')->after('order_no');
            $table->unsignedBigInteger('selection_rule_id')->nullable()->after('selection_source');
        });

        Schema::create('exam_selection_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('domain_id')->nullable()->constrained('domains')->nullOnDelete();
            $table->foreignId('topic_id')->nullable()->constrained('topics')->nullOnDelete();
            $table->string('difficulty', 16)->nullable();
            $table->string('question_type', 24)->nullable();
            $table->unsignedInteger('question_count');
            $table->decimal('marks_per_question', 6, 2)->nullable();
            $table->timestamps();

            $table->index(['exam_id', 'topic_id'], 'esr_exam_topic_idx');
        });

        Schema::create('exam_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('class_id')->nullable()->constrained('classes')->cascadeOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('student_groups')->cascadeOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('assigned_at')->useCurrent();

            $table->index('exam_id', 'ea_exam_idx');
            $table->unique(['exam_id', 'student_id'], 'ea_exam_student_unique');
            $table->unique(['exam_id', 'class_id'], 'ea_exam_class_unique');
            $table->unique(['exam_id', 'group_id'], 'ea_exam_group_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_assignments');
        Schema::dropIfExists('exam_selection_rules');

        Schema::table('exam_questions', function (Blueprint $table) {
            $table->dropColumn(['selection_source', 'selection_rule_id']);
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn([
                'description',
                'total_marks',
                'selection_mode',
                'published_at',
                'closed_at',
                'archived_at',
            ]);
        });
    }
};
