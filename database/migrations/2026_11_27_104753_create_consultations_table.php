
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultations', function (Blueprint $table) {
            $table->id();

            $table->string('consultation_code', 50)->unique();

            $table->foreignId('patient_visit_id')
                ->unique()
                ->constrained('patient_visits')
                ->restrictOnDelete();

            $table->foreignId('doctor_profile_id')
                ->constrained('doctor_profiles')
                ->restrictOnDelete();

            $table->timestamp('consulted_at');

            // Clinical information
            $table->text('chief_complaint')->nullable();
            $table->text('symptoms')->nullable();
            $table->text('medical_history')->nullable();
            $table->text('physical_examination')->nullable();

            // Vital signs
            $table->decimal('temperature', 4, 1)->nullable();
            $table->unsignedSmallInteger('pulse_rate')->nullable();
            $table->unsignedSmallInteger('respiratory_rate')->nullable();
            $table->unsignedSmallInteger('systolic_bp')->nullable();
            $table->unsignedSmallInteger('diastolic_bp')->nullable();
            $table->decimal('weight', 6, 2)->nullable();
            $table->decimal('height', 5, 2)->nullable();
            $table->decimal('oxygen_saturation', 5, 2)->nullable();

            $table->text('assessment')->nullable();
            $table->text('treatment_plan')->nullable();
            $table->text('doctor_notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();

            $table->index('doctor_profile_id');
            $table->index('consulted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultations');
    }
};
