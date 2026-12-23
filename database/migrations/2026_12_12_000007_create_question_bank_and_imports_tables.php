<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('topic_id')->constrained('topics')->restrictOnDelete();
            $table->unsignedBigInteger('current_version_id')->nullable();
            $table->string('status', 24)->default('active');
            $table->timestamps();

            $table->index(['created_by', 'status'], 'questions_creator_status_idx');
            $table->index(['topic_id', 'status'], 'questions_topic_status_idx');
        });

        Schema::create('question_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->unsignedInteger('version_no')->default(1);
            $table->string('type', 24);
            $table->string('difficulty', 16)->default('medium');
            $table->text('body');
            $table->decimal('marks', 6, 2)->default(1.00);
            $table->text('rubric_text')->nullable();
            $table->text('explanation')->nullable();
            $table->json('tags_json')->nullable();
            $table->string('source_attribution', 255)->nullable();
            $table->string('content_hash', 64)->index('qv_content_hash_idx');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['question_id', 'version_no'], 'qv_question_version_unique');
            $table->index(['type', 'difficulty'], 'qv_type_difficulty_idx');
        });

        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_version_id')->constrained('question_versions')->cascadeOnDelete();
            $table->text('option_text');
            $table->boolean('is_correct')->default(false);
            $table->unsignedSmallInteger('display_order')->default(1);

            $table->index(['question_version_id', 'display_order'], 'qo_version_order_idx');
        });

        Schema::create('exam_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('question_version_id')->constrained('question_versions')->restrictOnDelete();
            $table->decimal('marks', 6, 2);
            $table->unsignedInteger('order_no')->default(1);

            $table->unique(['exam_id', 'question_version_id'], 'eq_exam_version_unique');
            $table->index(['exam_id', 'order_no'], 'eq_exam_order_idx');
        });

        Schema::create('imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('file_name', 255);
            $table->string('stored_path', 255);
            $table->string('file_hash', 64);
            $table->string('preview_token', 64)->unique();
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('imported_rows')->default(0);
            $table->unsignedInteger('failed_rows')->default(0);
            $table->string('status', 24)->default('previewed');
            $table->json('preview_payload_json')->nullable();
            $table->json('error_summary_json')->nullable();
            $table->timestamp('committed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['uploaded_by', 'created_at'], 'imports_user_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imports');
        Schema::dropIfExists('exam_questions');
        Schema::dropIfExists('question_options');
        Schema::dropIfExists('question_versions');
        Schema::dropIfExists('questions');
    }
};
