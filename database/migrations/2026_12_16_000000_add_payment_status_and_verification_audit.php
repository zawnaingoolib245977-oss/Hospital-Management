<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicateReferences = DB::table('payments')
            ->whereNotNull('transaction_reference')
            ->select('transaction_reference')
            ->groupBy('transaction_reference')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('transaction_reference');
        if ($duplicateReferences->isNotEmpty()) {
            throw new RuntimeException('Cannot add unique payment transaction references; resolve existing duplicates first: '.$duplicateReferences->implode(', '));
        }

        Schema::table('payments', function (Blueprint $table): void {
            $table->foreignId('successful_invoice_id')->nullable()->unique()->after('invoice_id')
                ->constrained('invoices')->restrictOnDelete();
            $table->foreignId('pending_invoice_id')->nullable()->unique()->after('successful_invoice_id')
                ->constrained('invoices')->restrictOnDelete();
            $table->foreignId('status_option_id')->nullable()->after('payment_method_option_id')
                ->constrained('master_data_items')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->after('received_by')
                ->constrained('users')->restrictOnDelete();
            $table->dateTime('verified_at')->nullable()->after('verified_by');
            $table->text('verification_notes')->nullable()->after('verified_at');
            $table->unique('transaction_reference', 'payments_transaction_reference_unique');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropUnique('payments_transaction_reference_unique');
            $table->dropForeign(['successful_invoice_id']);
            $table->dropUnique(['successful_invoice_id']);
            $table->dropForeign(['pending_invoice_id']);
            $table->dropUnique(['pending_invoice_id']);
            $table->dropForeign(['status_option_id']);
            $table->dropForeign(['verified_by']);
            $table->dropColumn(['successful_invoice_id', 'pending_invoice_id', 'status_option_id', 'verified_by', 'verified_at', 'verification_notes']);
        });
    }
};
