<?php

namespace App\Services;

use App\Models\Dispensing;
use App\Models\Prescription;
use App\Models\User;

class PharmacistNotifications
{
    public function __construct(private InAppNotifications $notifications) {}

    public function prescriptionReady(Prescription $prescription): void
    {
        $prescription->loadMissing([
            'statusOption',
            'items.medicine',
            'doctorProfile.staff.user',
            'consultation.patientVisit.patient',
            'patient',
        ]);
        if ($prescription->statusOption?->key !== 'pending' || $prescription->items->isEmpty()) return;

        $patientName = $prescription->patient?->full_name
            ?? $prescription->consultation?->patientVisit?->patient?->full_name
            ?? 'patient';
        $doctorName = $prescription->doctorProfile?->staff?->user?->name
            ?: ($prescription->doctorProfile?->staff?->full_name ?: 'Doctor');
        $items = $prescription->items->map(function ($item): string {
            $medicine = $item->medicine?->medicine_name ?? 'Medicine';
            $strength = trim((string) ($item->medicine?->strength ?? ''));
            return $medicine.($strength !== '' ? ' '.$strength : '').' ('.$item->dosage.', qty '.$item->quantity.')';
        })->implode('; ');
        $message = sprintf('Prescription %s for %s from %s is ready: %s.', $prescription->prescription_code, $patientName, $doctorName, $items);

        $this->notifyRole(
            'Pharmacist',
            'prescriptions.view',
            'prescription:'.$prescription->getKey().':ready-for-dispensing',
            'Prescription ready for dispensing',
            $message,
            route('role.prescriptions.show', ['roleSlug' => 'pharmacist', 'prescription' => $prescription->getKey()], false),
        );
    }

    public function dispensingCompleted(Dispensing $dispensing, User $dispenser): void
    {
        $dispensing->loadMissing([
            'prescription.patient',
            'prescription.consultation.patientVisit.patient',
            'prescription.doctorProfile.staff.user',
        ]);
        $prescription = $dispensing->prescription;
        $doctor = $prescription?->doctorProfile?->staff?->user;
        if ($prescription === null || $doctor === null || (int) $doctor->getKey() === (int) $dispenser->getKey()
            || ! $doctor->is_active || ! $doctor->can('prescriptions.view')) {
            return;
        }

        $patientName = $prescription->patient?->full_name
            ?? $prescription->consultation?->patientVisit?->patient?->full_name
            ?? 'patient';
        $this->notifications->send(
            $doctor,
            'dispensing:'.$dispensing->getKey().':completed',
            'Prescription dispensed',
            sprintf('Prescription %s for %s was dispensed.', $prescription->prescription_code, $patientName),
            route('role.prescriptions.show', ['roleSlug' => 'doctor', 'prescription' => $prescription->getKey()], false),
        );
    }

    private function notifyRole(string $role, string $permission, string $eventKey, string $title, string $message, string $url): void
    {
        User::query()->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('name', $role))
            ->get()
            ->filter(fn (User $user) => $user->can($permission))
            ->each(fn (User $user) => $this->notifications->send($user, $eventKey, $title, $message, $url));
    }
}
