<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kitchen_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('waiter_id')->constrained('users')->onDelete('restrict');
            $table->string('table_number')->nullable();
            $table->string('customer_name')->default('Walk-in Customer');
            $table->text('customer_notes')->nullable();
            $table->text('kitchen_notes')->nullable();
            $table->decimal('subtotal', 12, 2)->default(0.00);
            $table->decimal('tax', 12, 2)->default(0.00);
            $table->decimal('total', 12, 2)->default(0.00);
            $table->enum('status', ['pending', 'preparing', 'ready', 'served', 'billed', 'cancelled'])->default('pending');
            $table->timestamp('kitchen_notified_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('served_at')->nullable();
            $table->foreignId('sale_id')->nullable()->constrained('sales')->onDelete('set null');
            $table->timestamps();

            $table->index('order_number');
            $table->index('status');
            $table->index('waiter_id');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_orders');
    }
};
