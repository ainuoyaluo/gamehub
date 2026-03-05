<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domain_dict_item', function (Blueprint $table) {
            $table->foreignId('domain_id')->constrained('domains')->onDelete('cascade');
            $table->foreignId('dict_item_id')->constrained('dict_items')->onDelete('cascade');
            $table->primary(['domain_id', 'dict_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('domain_dict_item');
    }
};
