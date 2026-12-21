<?php

namespace App\Contracts;

use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\GuestAppointmentOtp;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\Patient;

interface GuestAppointmentInterface extends BaseInterface
{
    public function findDoctor(int $doctorId): ?DoctorProfile;

    public function paginatedPendingRequests(array $filters = []): mixed;

    public function findPendingById(int $id, ?int $doctorProfileId = null): ?GuestAppointmentPendingBooking;

    public function findPendingByPublicTokenHash(string $hash): ?GuestAppointmentPendingBooking;

    public function findOtpForPending(int $pendingId): ?GuestAppointmentOtp;

    public function createPending(array $attributes): GuestAppointmentPendingBooking;

    public function lockPendingAndOtp(int $pendingId): array;

    public function invalidateOtp(GuestAppointmentOtp $otp): GuestAppointmentOtp;

    public function saveOtp(GuestAppointmentOtp $otp): GuestAppointmentOtp;

    public function savePending(GuestAppointmentPendingBooking $pending): GuestAppointmentPendingBooking;

    public function transaction(callable $callback): mixed;

    public function findPendingByIdempotencyKey(string $key): ?GuestAppointmentPendingBooking;

    public function lockPendingById(int $pendingId, ?int $doctorProfileId = null): ?GuestAppointmentPendingBooking;

    public function lockPatientById(int $patientId): ?Patient;

    public function createGuestPatient(array $attributes): Patient;

    public function findPatientById(int $patientId): ?Patient;

    public function findAppointmentById(int $appointmentId): ?Appointment;
}
