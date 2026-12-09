<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_appointment_otps', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('pending_booking_id');
            $table->string('delivery_channel', 10);
            $table->text('delivery_target_encrypted');
            $table->char('delivery_target_hmac', 64);
            $table->string('otp_hash', 255);

            $table->timestamp('expires_at');
            $table->timestamp('resend_available_at');
            $table->timestamp('sent_at');
            $table->unsignedTinyInteger('attempt_count')->default(0);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('invalidated_at')->nullable();

            $table->timestamps();

            $table->unique(
                'pending_booking_id',
                'guest_appointment_otps_pending_booking_id_unique'
            );

            $table->index(
                ['delivery_channel', 'delivery_target_hmac', 'expires_at'],
                'guest_appointment_otps_delivery_expiry_index'
            );
            $table->index(
                ['expires_at', 'verified_at'],
                'guest_appointment_otps_expiry_verified_index'
            );
            $table->index(
                'resend_available_at',
                'guest_appointment_otps_resend_available_at_index'
            );

            $table->foreign(
                'pending_booking_id',
                'guest_appointment_otps_pending_booking_id_foreign'
            )
                ->references('id')
                ->on('guest_appointment_pending_bookings')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_appointment_otps');
    }
};
