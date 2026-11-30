<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();

            $table->string('prescription_code', 50)->unique();

            $table->foreignId('consultation_id')
                ->unique()
                ->constrained('consultations')
                ->restrictOnDelete();

            $table->foreignId('doctor_profile_id')
                ->constrained('doctor_profiles')
                ->restrictOnDelete();

            $table->dateTime('prescribed_at');

            $table->text('notes')->nullable();

            $table->foreignId('status_option_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();

            $table->index('doctor_profile_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescriptions');
    }
};
