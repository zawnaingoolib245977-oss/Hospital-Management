<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->string('payment_code', 50)->unique();

            $table->foreignId('invoice_id')
                ->constrained('invoices')
                ->restrictOnDelete();

            $table->dateTime('paid_at');

            $table->decimal('amount', 12, 2);

            $table->foreignId('payment_method_option_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->string('transaction_reference', 150)->nullable();

            $table->foreignId('received_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index('paid_at');
            $table->index('received_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
