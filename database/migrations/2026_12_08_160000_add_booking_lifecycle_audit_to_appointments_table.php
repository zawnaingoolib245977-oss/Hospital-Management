<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('booking_channel', 20)->nullable();

            $table->timestamp('confirmed_at')->nullable();
            $table->unsignedBigInteger('confirmed_by')->nullable();

            $table->timestamp('cancelled_at')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();

            $table->timestamp('completed_at')->nullable();
            $table->unsignedBigInteger('completed_by')->nullable();

            $table->timestamp('no_show_at')->nullable();
            $table->unsignedBigInteger('no_show_by')->nullable();

            $table->unsignedBigInteger('rescheduled_from_appointment_id')->nullable();
            $table->text('reschedule_reason')->nullable();

            $table->index(['booking_channel', 'appointment_date'], 'appointments_booking_channel_appointment_date_index');
            $table->index('rescheduled_from_appointment_id', 'appointments_rescheduled_from_appointment_id_index');

            $table->foreign('confirmed_by', 'appointments_confirmed_by_foreign')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();

            $table->foreign('cancelled_by', 'appointments_cancelled_by_foreign')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();

            $table->foreign('completed_by', 'appointments_completed_by_foreign')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();

            $table->foreign('no_show_by', 'appointments_no_show_by_foreign')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();

            $table->foreign('rescheduled_from_appointment_id', 'appointments_rescheduled_from_appointment_id_foreign')
                ->references('id')
                ->on('appointments')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropForeign('appointments_confirmed_by_foreign');
            $table->dropForeign('appointments_cancelled_by_foreign');
            $table->dropForeign('appointments_completed_by_foreign');
            $table->dropForeign('appointments_no_show_by_foreign');
            $table->dropForeign('appointments_rescheduled_from_appointment_id_foreign');

            $table->dropIndex('appointments_booking_channel_appointment_date_index');
            $table->dropIndex('appointments_rescheduled_from_appointment_id_index');

            $table->dropColumn([
                'booking_channel',
                'confirmed_at',
                'confirmed_by',
                'cancelled_at',
                'cancelled_by',
                'completed_at',
                'completed_by',
                'no_show_at',
                'no_show_by',
                'rescheduled_from_appointment_id',
                'reschedule_reason',
            ]);
        });
    }
};
