<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('attempt_number')->default(1);
            $table->dateTime('started_at', 3);
            $table->dateTime('effective_end_at', 3);
            $table->dateTime('submitted_at', 3)->nullable();
            $table->string('status', 24)->default('in_progress');
            $table->string('submission_reason', 48)->nullable();
            $table->unsignedTinyInteger('active_lock_flag')->nullable()->default(1);
            $table->timestamps();

            $table->unique(['exam_id', 'student_id', 'attempt_number'], 'attempts_number_unique');
            $table->unique(['exam_id', 'student_id', 'active_lock_flag'], 'attempts_active_unique');
            $table->index(['student_id', 'status'], 'attempts_student_status_idx');
            $table->index(['status', 'effective_end_at'], 'attempts_status_deadline_idx');
        });

        Schema::create('attempt_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('attempts')->cascadeOnDelete();
            $table->foreignId('question_version_id')->constrained('question_versions')->restrictOnDelete();
            $table->decimal('marks', 6, 2);
            $table->unsignedInteger('order_no');
            $table->boolean('is_marked_for_review')->default(false);

            $table->unique(['attempt_id', 'question_version_id'], 'aq_attempt_qv_unique');
            $table->unique(['attempt_id', 'order_no'], 'aq_attempt_order_unique');
        });

        Schema::create('attempt_option_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_question_id')->constrained('attempt_questions')->cascadeOnDelete();
            $table->foreignId('question_option_id')->constrained('question_options')->restrictOnDelete();
            $table->unsignedSmallInteger('display_order');

            $table->unique(['attempt_question_id', 'display_order'], 'aoo_aq_order_unique');
            $table->unique(['attempt_question_id', 'question_option_id'], 'aoo_aq_option_unique');
        });

        Schema::create('answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('attempts')->cascadeOnDelete();
            $table->foreignId('attempt_question_id')->constrained('attempt_questions')->cascadeOnDelete();
            $table->foreignId('selected_option_id')->nullable()->constrained('question_options')->restrictOnDelete();
            $table->json('selected_option_ids_json')->nullable();
            $table->longText('answer_text')->nullable();
            $table->decimal('awarded_marks', 6, 2)->nullable();
            $table->unsignedBigInteger('client_seq')->default(0);
            $table->dateTime('saved_at', 3);

            $table->unique(['attempt_id', 'attempt_question_id'], 'ans_attempt_aq_unique');
        });

        Schema::create('results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('attempts')->cascadeOnDelete()->unique('results_attempt_unique');
            $table->decimal('objective_score', 7, 2)->default(0.00);
            $table->decimal('written_score', 7, 2)->nullable();
            $table->decimal('total_score', 7, 2)->default(0.00);
            $table->decimal('max_score', 7, 2);
            $table->decimal('percentage', 5, 2)->default(0.00);
            $table->boolean('is_passed')->nullable();
            $table->dateTime('released_at')->nullable()->index('results_released_idx');
            $table->dateTime('graded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('results');
        Schema::dropIfExists('answers');
        Schema::dropIfExists('attempt_option_orders');
        Schema::dropIfExists('attempt_questions');
        Schema::dropIfExists('attempts');
    }
};
