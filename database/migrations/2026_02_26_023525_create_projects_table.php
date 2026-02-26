<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('项目名称');
            $table->text('description')->nullable()->comment('项目描述');
            $table->string('git_repository')->comment('Git仓库地址');
            $table->enum('git_auth_type', ['ssh', 'password'])->default('ssh')->comment('Git认证方式');
            $table->text('git_ssh_key')->nullable()->comment('SSH私钥内容（加密）');
            $table->string('git_username')->nullable()->comment('Git用户名');
            $table->text('git_password')->nullable()->comment('Git密码（加密）');
            $table->enum('type', ['laravel', 'laravel-news', 'thinkphp', 'wordpress', 'static'])->default('laravel')->comment('项目类型');
            $table->json('deploy_config')->nullable()->comment('部署配置（JSON格式）');
            $table->longText('deploy_script')->nullable()->comment('部署脚本内容');
            $table->longText('update_script')->nullable()->comment('更新脚本内容');
            $table->longText('delete_script')->nullable()->comment('删除脚本内容');
            $table->timestamps();
            $table->softDeletes();

            $table->index('type');
            $table->index('git_auth_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
