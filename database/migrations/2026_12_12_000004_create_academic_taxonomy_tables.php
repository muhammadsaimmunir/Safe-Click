<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->nullable()->unique();
            $table->string('name', 120)->unique();
            $table->text('description')->nullable();
            $table->string('status', 24)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('status', 24)->default('active')->index();
            $table->timestamps();

            $table->unique(['subject_id', 'name'], 'domains_subject_name_unique');
        });

        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->constrained('domains')->restrictOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('status', 24)->default('active')->index();
            $table->timestamps();

            $table->unique(['domain_id', 'name'], 'topics_domain_name_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topics');
        Schema::dropIfExists('domains');
        Schema::dropIfExists('subjects');
    }
};
