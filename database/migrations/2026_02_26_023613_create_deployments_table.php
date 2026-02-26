<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deployments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained()->onDelete('cascade')->comment('网站ID');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null')->comment('操作用户');
            $table->enum('type', ['create', 'update', 'delete'])->comment('部署类型');
            $table->enum('status', ['pending', 'running', 'success', 'failed'])->default('pending')->comment('状态');
            $table->string('branch')->nullable()->comment('部署分支');
            $table->text('commit_hash')->nullable()->comment('提交哈希');
            $table->longText('log')->nullable()->comment('部署日志');
            $table->text('error_message')->nullable()->comment('错误信息');
            $table->timestamp('started_at')->nullable()->comment('开始时间');
            $table->timestamp('finished_at')->nullable()->comment('完成时间');
            $table->timestamps();

            $table->index('website_id');
            $table->index('user_id');
            $table->index('status');
            $table->index('type');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deployments');
    }
};
