<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dict_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('dict_categories')->onDelete('cascade');
            $table->string('label')->comment('显示名称');
            $table->string('value')->nullable()->comment('值（可选）');
            $table->string('remark')->nullable()->comment('备注');
            $table->integer('sort_order')->default(0)->comment('排序');
            $table->boolean('is_active')->default(true)->comment('是否启用');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dict_items');
    }
};
