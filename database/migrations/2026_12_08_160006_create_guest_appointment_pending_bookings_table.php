<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_appointment_pending_bookings', function (Blueprint $table) {
            $table->id();

            $table->char('idempotency_key', 64);
            $table->char('public_token_hash', 64);

            $table->unsignedBigInteger('doctor_profile_id');
            $table->date('appointment_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->text('reason')->nullable();

            $table->string('submitted_full_name', 150);
            $table->text('submitted_phone_encrypted')->nullable();
            $table->text('submitted_email_encrypted')->nullable();
            $table->char('normalized_phone_hmac', 64)->nullable();
            $table->char('normalized_email_hmac', 64)->nullable();

            $table->unsignedBigInteger('matched_patient_id')->nullable();
            $table->unsignedBigInteger('created_patient_id')->nullable();
            $table->unsignedBigInteger('appointment_id')->nullable();

            $table->string('match_status', 20);
            $table->boolean('manual_verification_required')->default(false);
            $table->timestamp('otp_verified_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();

            $table->char('ip_hash', 64)->nullable();
            $table->char('session_binding_hash', 64)->nullable();

            $table->timestamps();

            $table->unique('idempotency_key', 'guest_pending_idempotency_key_unique');
            $table->unique('public_token_hash', 'guest_pending_public_token_hash_unique');
            $table->unique('appointment_id', 'guest_pending_appointment_id_unique');

            $table->index('matched_patient_id', 'guest_pending_matched_patient_id_index');
            $table->index('created_patient_id', 'guest_pending_created_patient_id_index');

            $table->index(
                ['normalized_phone_hmac', 'expires_at'],
                'guest_pending_phone_expiry_index'
            );
            $table->index(
                ['normalized_email_hmac', 'expires_at'],
                'guest_pending_email_expiry_index'
            );
            $table->index(
                ['match_status', 'manual_verification_required', 'expires_at'],
                'guest_pending_match_expiry_index'
            );
            $table->index(
                ['doctor_profile_id', 'appointment_date', 'start_time'],
                'guest_pending_availability_index'
            );
            $table->index(
                ['expires_at', 'consumed_at'],
                'guest_pending_expiry_cleanup_index'
            );

            $table->foreign('doctor_profile_id', 'guest_pending_doctor_profile_id_foreign')
                ->references('id')
                ->on('doctor_profiles')
                ->restrictOnDelete();

            $table->foreign('matched_patient_id', 'guest_pending_matched_patient_id_foreign')
                ->references('id')
                ->on('patients')
                ->restrictOnDelete();

            $table->foreign('created_patient_id', 'guest_pending_created_patient_id_foreign')
                ->references('id')
                ->on('patients')
                ->restrictOnDelete();

            $table->foreign('appointment_id', 'guest_pending_appointment_id_foreign')
                ->references('id')
                ->on('appointments')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_appointment_pending_bookings');
    }
};
