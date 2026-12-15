<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_schedule_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_profile_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('slot_duration_minutes');
            $table->timestamps();
            $table->unique(['doctor_profile_id', 'date'], 'doctor_schedule_overrides_doctor_date_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_schedule_overrides');
    }
};
