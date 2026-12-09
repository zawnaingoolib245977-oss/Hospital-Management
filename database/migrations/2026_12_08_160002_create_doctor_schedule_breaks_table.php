<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_schedule_breaks', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('doctor_schedule_id');
            $table->time('break_start_time');
            $table->time('break_end_time');
            $table->string('label')->nullable();

            $table->timestamps();

            $table->foreign('doctor_schedule_id', 'doctor_schedule_breaks_doctor_schedule_id_foreign')
                ->references('id')
                ->on('doctor_schedules')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_schedule_breaks');
    }
};
