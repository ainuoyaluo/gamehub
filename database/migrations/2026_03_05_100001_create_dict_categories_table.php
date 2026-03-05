<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dict_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique()->comment('分类唯一标识');
            $table->string('name')->comment('分类名称');
            $table->string('remark')->nullable()->comment('备注');
            $table->integer('sort_order')->default(0)->comment('排序');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dict_categories');
    }
};
