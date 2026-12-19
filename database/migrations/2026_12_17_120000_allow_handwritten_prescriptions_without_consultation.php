<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table): void {
            $table->dropForeign(['consultation_id']);
            $table->dropUnique(['consultation_id']);
            $table->foreignId('consultation_id')->nullable()->change();
            $table->foreign('consultation_id')
                ->references('id')
                ->on('consultations')
                ->restrictOnDelete();
            $table->unique('consultation_id');
            $table->foreignId('patient_id')
                ->nullable()
                ->after('consultation_id')
                ->constrained('patients')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('prescriptions')->whereNull('consultation_id')->exists()) {
            throw new RuntimeException(
                'Cannot restore the required consultation link while handwritten prescriptions exist.'
            );
        }

        Schema::table('prescriptions', function (Blueprint $table): void {
            $table->dropForeign(['patient_id']);
            $table->dropColumn('patient_id');
            $table->dropForeign(['consultation_id']);
            $table->dropUnique(['consultation_id']);
            $table->foreignId('consultation_id')->nullable(false)->change();
            $table->foreign('consultation_id')
                ->references('id')
                ->on('consultations')
                ->restrictOnDelete();
            $table->unique('consultation_id');
        });
    }
};
