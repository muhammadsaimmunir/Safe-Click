<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 24)->default('student')->after('password');
            $table->string('status', 24)->default('active')->after('role');
            $table->timestamp('last_login_at')->nullable()->after('status');
            $table->index(['role', 'status'], 'users_role_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_role_status_idx');
            $table->dropColumn(['role', 'status', 'last_login_at']);
        });
    }
};
