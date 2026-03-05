<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex(['git_auth_type']);
            $table->dropColumn(['git_auth_type', 'git_ssh_key']);
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->enum('git_auth_type', ['ssh', 'password'])->default('password')->comment('Git认证方式')->after('git_repository');
            $table->text('git_ssh_key')->nullable()->comment('SSH私钥内容（加密）')->after('git_auth_type');
            $table->index('git_auth_type');
        });
    }
};
