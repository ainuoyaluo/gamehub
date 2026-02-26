<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('websites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('server_id')->constrained()->onDelete('cascade')->comment('所属服务器');
            $table->foreignId('project_id')->constrained()->onDelete('cascade')->comment('所属项目');
            $table->string('domain')->unique()->comment('域名');
            $table->enum('status', ['running', 'stopped', 'deleted'])->default('running')->comment('状态');
            $table->string('branch')->default('master')->comment('部署分支');
            $table->boolean('has_database')->default(true)->comment('是否创建数据库');
            $table->string('db_name')->nullable()->comment('数据库名');
            $table->string('db_username')->nullable()->comment('数据库用户名');
            $table->text('db_password')->nullable()->comment('数据库密码');
            $table->string('deploy_path')->nullable()->comment('部署路径');
            $table->boolean('has_ssl')->default(false)->comment('是否启用SSL');
            $table->enum('ssl_type', ['none', 'letsencrypt', 'custom'])->default('none')->comment('SSL类型');
            $table->timestamp('ssl_expires_at')->nullable()->comment('SSL证书过期时间');
            $table->string('vertical_field')->nullable()->comment('垂直领域（资讯类项目）');
            $table->timestamp('deployed_at')->nullable()->comment('部署时间');
            $table->timestamps();
            $table->softDeletes();

            $table->index('server_id');
            $table->index('project_id');
            $table->index('status');
            $table->index('domain');
            $table->index('has_ssl');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('websites');
    }
};
