<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            // 删除原有的 domain 唯一索引
            $table->dropUnique('websites_domain_unique');

            // MySQL 不支持部分索引,所以我们通过应用层逻辑控制
            // 同一域名在同一服务器上只能有一个非 deleted 状态的记录
            // 这个逻辑已经在 Create.php 的验证中实现

            // 添加复合索引以优化查询性能
            $table->index(['domain', 'server_id', 'status'], 'websites_domain_server_status_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            // 恢复原有的唯一索引
            $table->unique('domain', 'websites_domain_unique');

            // 删除复合索引
            $table->dropIndex('websites_domain_server_status_index');
        });
    }
};
