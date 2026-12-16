<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_items', function (Blueprint $table): void {
            $table->foreignId('consultation_id')
                ->nullable()
                ->unique()
                ->after('service_id')
                ->constrained('consultations')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table): void {
            $table->dropForeign(['consultation_id']);
            $table->dropUnique(['consultation_id']);
            $table->dropColumn('consultation_id');
        });
    }
};
