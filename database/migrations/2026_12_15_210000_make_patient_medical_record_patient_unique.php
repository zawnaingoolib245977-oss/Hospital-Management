<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patient_medical_records', function (Blueprint $table): void {
            $table->unique('patient_id', 'patient_medical_records_patient_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('patient_medical_records', function (Blueprint $table): void {
            $table->dropUnique('patient_medical_records_patient_id_unique');
        });
    }
};
