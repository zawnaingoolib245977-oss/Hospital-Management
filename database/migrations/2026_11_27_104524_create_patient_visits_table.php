<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_visits', function (Blueprint $table) {
            $table->id();

            $table->string('visit_code', 50)->unique();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->restrictOnDelete();

            $table->foreignId('appointment_id')
                ->nullable()
                ->unique()
                ->constrained('appointments')
                ->restrictOnDelete();

            $table->foreignId('doctor_profile_id')
                ->constrained('doctor_profiles')
                ->restrictOnDelete();

            $table->date('visit_date');
            $table->unsignedInteger('queue_number');

            $table->foreignId('status_option_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->timestamp('checked_in_at')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique([
                'visit_date',
                'doctor_profile_id',
                'queue_number'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_visits');
    }
};
