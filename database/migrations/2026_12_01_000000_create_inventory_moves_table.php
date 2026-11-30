<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_moves', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('source_item_id');
            $table->unsignedBigInteger('destination_item_id');
            $table->string('item_name');
            $table->unsignedInteger('quantity');
            $table->string('from_location')->nullable();
            $table->string('to_location')->nullable();
            $table->string('method');
            $table->timestamp('created_at');
            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_moves');
    }
};
