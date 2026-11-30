<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('side_incomes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->string('status', 20);
            $table->string('type', 30);
            $table->date('received_on')->nullable();
            $table->text('description')->nullable();
            $table->string('institution')->nullable();
            $table->string('evidence_url', 2048)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'received_on', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('side_incomes');
    }
};
