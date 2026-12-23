<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->string('title', 180);
            $table->text('instructions')->nullable();
            $table->unsignedInteger('duration_seconds');
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->unsignedSmallInteger('attempt_limit')->default(1);
            $table->decimal('pass_threshold_percent', 5, 2)->default(50.00);
            $table->decimal('negative_marking_ratio', 5, 4)->default(0.0000);
            $table->boolean('shuffle_questions')->default(true);
            $table->boolean('shuffle_options')->default(true);
            $table->boolean('secure_mode_enabled')->default(true);
            $table->string('release_mode', 32)->default('manual');
            $table->json('settings_json')->nullable();
            $table->string('status', 24)->default('draft');
            $table->timestamps();

            $table->index(['created_by', 'status'], 'exams_creator_status_idx');
            $table->index(['start_at', 'end_at'], 'exams_window_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exams');
    }
};
