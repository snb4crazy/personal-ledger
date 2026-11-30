<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table): void {
            $table->string('receipt_path')->nullable();
        });

        Schema::create('pending_receipt_deletions', function (Blueprint $table): void {
            $table->id();
            $table->string('path')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_receipt_deletions');
        Schema::table('expenses', function (Blueprint $table): void {
            $table->dropColumn('receipt_path');
        });
    }
};
