<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('answer_id')->constrained('answers')->cascadeOnDelete()->unique('tf_answer_unique');
            $table->foreignId('teacher_id')->constrained('users')->restrictOnDelete();
            $table->decimal('marks', 6, 2);
            $table->text('feedback_text')->nullable();
            $table->dateTime('updated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_feedback');
    }
};
