<?php

namespace App\Services\Appointment;

use App\Contracts\AppointmentInterface;
use App\Models\User;
use App\Services\AppointmentStatusResolver;

class AppointmentStatusService
{
    private const ALLOWED_TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['completed', 'no_show', 'cancelled'],
        'cancelled' => [],
        'completed' => [],
        'no_show' => [],
    ];

    public function __construct(
        private AppointmentInterface $appointments,
        private AppointmentStatusResolver $statusResolver,
    ) {
    }

    public function transition(
        int $appointmentId,
        string $targetStatusKey,
        User $actor,
        ?string $reason = null,
    ): AppointmentStatusTransitionResult {
        $targetStatusKey = trim($targetStatusKey);

        if (! in_array($targetStatusKey, AppointmentStatusResolver::REQUIRED_KEYS, true)) {
            return AppointmentStatusTransitionResult::failed(
                'invalid_status',
                'The requested appointment status is invalid.'
            );
        }

        $cancellationReason = $reason !== null ? trim($reason) : null;

        if ($targetStatusKey === 'cancelled' && ($cancellationReason === null || $cancellationReason === '')) {
            return AppointmentStatusTransitionResult::failed(
                'cancellation_reason_required',
                'A cancellation reason is required.'
            );
        }

        $targetStatus = $this->statusResolver->resolveStatus($targetStatusKey);

        return $this->appointments->transaction(function () use (
            $appointmentId,
            $targetStatusKey,
            $targetStatus,
            $actor,
            $cancellationReason,
        ): AppointmentStatusTransitionResult {
            $appointment = $this->appointments->lockAppointmentForStatusTransition($appointmentId);

            if ($appointment === null) {
                return AppointmentStatusTransitionResult::failed(
                    'appointment_not_found',
                    'The appointment no longer exists.'
                );
            }

            $currentStatusKey = $appointment->statusOption?->key;

            if (! is_string($currentStatusKey) || $currentStatusKey === '') {
                return AppointmentStatusTransitionResult::failed(
                    'status_missing',
                    'The appointment status is missing.'
                );
            }

            $allowedTargets = self::ALLOWED_TRANSITIONS[$currentStatusKey] ?? [];

            if (! in_array($targetStatusKey, $allowedTargets, true)) {
                return AppointmentStatusTransitionResult::failed(
                    'invalid_transition',
                    "Appointment status transition from {$currentStatusKey} to {$targetStatusKey} is not allowed."
                );
            }

            $changedAt = now();
            $attributes = [
                'status_option_id' => $targetStatus->getKey(),
            ];

            if ($targetStatusKey === 'confirmed') {
                $attributes['confirmed_at'] = $changedAt;
                $attributes['confirmed_by'] = $actor->getKey();
            } elseif ($targetStatusKey === 'cancelled') {
                $attributes['cancelled_at'] = $changedAt;
                $attributes['cancelled_by'] = $actor->getKey();
                $attributes['cancellation_reason'] = $cancellationReason;
            } elseif ($targetStatusKey === 'completed') {
                $attributes['completed_at'] = $changedAt;
                $attributes['completed_by'] = $actor->getKey();
            } elseif ($targetStatusKey === 'no_show') {
                $attributes['no_show_at'] = $changedAt;
                $attributes['no_show_by'] = $actor->getKey();
            }

            $fromStatus = $appointment->statusOption;

            $updated = $this->appointments->updateAppointmentStatus($appointment, $attributes);

            $this->appointments->createStatusHistory([
                'appointment_id' => $updated->getKey(),
                'from_status_option_id' => $fromStatus?->getKey(),
                'to_status_option_id' => $targetStatus->getKey(),
                'changed_by_user_id' => $actor->getKey(),
                'changed_at' => $changedAt,
                'action' => $targetStatusKey,
                'reason' => $targetStatusKey === 'cancelled' ? $cancellationReason : null,
            ]);

            return AppointmentStatusTransitionResult::transitioned($updated);
        });
    }
}
