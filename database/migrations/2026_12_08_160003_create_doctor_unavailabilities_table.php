<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_unavailabilities', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('doctor_profile_id');
            $table->dateTime('start_datetime');
            $table->dateTime('end_datetime');
            $table->text('reason')->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(
                ['doctor_profile_id', 'start_datetime', 'end_datetime', 'is_active'],
                'doctor_unavailabilities_availability_index'
            );

            $table->foreign('doctor_profile_id', 'doctor_unavailabilities_doctor_profile_id_foreign')
                ->references('id')
                ->on('doctor_profiles')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_unavailabilities');
    }
};
