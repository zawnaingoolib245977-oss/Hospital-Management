<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_status_histories', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('appointment_id');
            $table->unsignedBigInteger('from_status_option_id')->nullable();
            $table->unsignedBigInteger('to_status_option_id');
            $table->unsignedBigInteger('changed_by_user_id')->nullable();

            $table->timestamp('changed_at');
            $table->string('action', 50);
            $table->text('reason')->nullable();

            $table->timestamps();

            $table->index(
                ['appointment_id', 'changed_at'],
                'appointment_status_histories_appointment_changed_at_index'
            );

            $table->foreign('appointment_id', 'appointment_status_histories_appointment_id_foreign')
                ->references('id')
                ->on('appointments')
                ->restrictOnDelete();

            $table->foreign('from_status_option_id', 'appointment_status_histories_from_status_foreign')
                ->references('id')
                ->on('master_data_items')
                ->restrictOnDelete();

            $table->foreign('to_status_option_id', 'appointment_status_histories_to_status_foreign')
                ->references('id')
                ->on('master_data_items')
                ->restrictOnDelete();

            $table->foreign('changed_by_user_id', 'appointment_status_histories_changed_by_foreign')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_status_histories');
    }
};
