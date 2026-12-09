<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_schedules', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('doctor_profile_id');
            $table->unsignedTinyInteger('day_of_week');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('slot_duration_minutes');
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(
                ['doctor_profile_id', 'day_of_week', 'is_active'],
                'doctor_schedules_availability_index'
            );

            $table->foreign('doctor_profile_id', 'doctor_schedules_doctor_profile_id_foreign')
                ->references('id')
                ->on('doctor_profiles')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_schedules');
    }
};
