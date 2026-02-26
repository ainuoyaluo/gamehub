<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('servers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('服务器名称');
            $table->string('ip_address')->comment('IP地址');
            $table->enum('environment', ['dev', 'test', 'prod'])->default('prod')->comment('部署环境');
            $table->integer('ssh_port')->default(22)->comment('SSH端口');
            $table->string('ssh_username')->comment('SSH用户名');
            $table->text('ssh_password')->comment('SSH密码');
            $table->text('description')->nullable()->comment('描述');
            $table->string('bt_panel_url')->nullable()->comment('宝塔面板地址');
            $table->text('bt_panel_key')->nullable()->comment('宝塔面板密钥');
            $table->enum('status', ['active', 'inactive'])->default('active')->comment('状态');
            $table->timestamps();
            $table->softDeletes();

            $table->index('environment');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servers');
    }
};
