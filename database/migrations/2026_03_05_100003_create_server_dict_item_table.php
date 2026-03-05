<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('server_dict_item', function (Blueprint $table) {
            $table->foreignId('server_id')->constrained('servers')->onDelete('cascade');
            $table->foreignId('dict_item_id')->constrained('dict_items')->onDelete('cascade');
            $table->primary(['server_id', 'dict_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('server_dict_item');
    }
};
