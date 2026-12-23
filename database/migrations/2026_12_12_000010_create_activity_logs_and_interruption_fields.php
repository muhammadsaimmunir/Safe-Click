<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attempts', function (Blueprint $table) {
            $table->unsignedInteger('interruption_count')->default(0)->after('active_lock_flag');
            $table->boolean('flagged_for_review')->default(false)->after('interruption_count');
            $table->text('review_notes')->nullable()->after('flagged_for_review');
            $table->dateTime('interruption_started_at', 3)->nullable()->after('review_notes');
            $table->unsignedInteger('paused_seconds')->default(0)->after('interruption_started_at');
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('attempts')->cascadeOnDelete();
            $table->string('event_type', 64)->index('al_event_type_idx');
            $table->dateTime('event_time', 3);
            $table->string('client_event_id', 64)->nullable();
            $table->json('details_json')->nullable();

            $table->index(['attempt_id', 'event_time'], 'al_attempt_time_idx');
            $table->unique(['attempt_id', 'client_event_id'], 'al_attempt_client_event_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');

        Schema::table('attempts', function (Blueprint $table) {
            $table->dropColumn([
                'interruption_count',
                'flagged_for_review',
                'review_notes',
                'interruption_started_at',
                'paused_seconds',
            ]);
        });
    }
};
