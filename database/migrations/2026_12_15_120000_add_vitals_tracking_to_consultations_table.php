<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultations', function (Blueprint $table): void {
            $table->timestamp('consulted_at')->nullable()->change();
            $table->decimal('bmi', 10, 2)->nullable()->after('height');
            $table->foreignId('vitals_recorded_by')
                ->nullable()
                ->after('bmi')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamp('vitals_recorded_at')->nullable()->after('vitals_recorded_by');
        });
    }

    public function down(): void
    {
        Schema::table('consultations', function (Blueprint $table): void {
            $table->dropForeign(['vitals_recorded_by']);
            $table->dropColumn(['bmi', 'vitals_recorded_by', 'vitals_recorded_at']);
            $table->timestamp('consulted_at')->nullable(false)->change();
        });
    }
};
