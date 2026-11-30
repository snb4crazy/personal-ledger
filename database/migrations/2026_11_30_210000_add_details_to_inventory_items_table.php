<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table): void {
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('purchase_price_minor')->nullable();
            $table->char('purchase_currency', 3)->nullable();
            $table->unsignedBigInteger('current_value_minor')->nullable();
            $table->char('current_value_currency', 3)->nullable();
            $table->date('purchased_on')->nullable();
            $table->string('condition')->nullable();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('serial_number')->nullable();
            $table->date('warranty_expires_on')->nullable();
            $table->text('notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table): void {
            $table->dropColumn([
                'quantity', 'purchase_price_minor', 'purchase_currency',
                'current_value_minor', 'current_value_currency', 'purchased_on',
                'condition', 'brand', 'model', 'serial_number', 'warranty_expires_on', 'notes',
            ]);
        });
    }
};
