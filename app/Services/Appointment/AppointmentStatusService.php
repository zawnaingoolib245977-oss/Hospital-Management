<?php

namespace App\Services\Appointment;

use App\Contracts\AppointmentInterface;
use App\Models\User;
use App\Services\AppointmentStatusResolver;

class AppointmentStatusService
{
    private const ALLOWED_TRANSITIONS = [
        'pending' => ['confirmed', 'rejected', 'cancelled', 'expired'],
        'rejected' => [],
        'confirmed' => ['completed', 'no_show', 'cancelled'],
        'cancelled' => [],
        'completed' => [],
        'no_show' => [],
    ];

    public function __construct(
        private AppointmentInterface $appointments,
        private AppointmentStatusResolver $statusResolver,
        private ?PendingAppointmentExpiration $expiration = null,
    ) {
    }

    public function transition(
        int $appointmentId,
        string $targetStatusKey,
        ?User $actor,
        ?string $reason = null,
    ): AppointmentStatusTransitionResult {
        $targetStatusKey = trim($targetStatusKey);

        if (! in_array($targetStatusKey, AppointmentStatusResolver::REQUIRED_KEYS, true)) {
            return AppointmentStatusTransitionResult::failed(
                'invalid_status',
                'The requested appointment status is invalid.'
            );
        }

        if ($actor === null && $targetStatusKey !== 'expired') {
            return AppointmentStatusTransitionResult::failed(
                'actor_required',
                'An authenticated user is required for this appointment status change.'
            );
        }

        $transitionReason = $reason !== null ? trim($reason) : null;

        if (in_array($targetStatusKey, ['cancelled', 'rejected'], true) && ($transitionReason === null || $transitionReason === '')) {
            return AppointmentStatusTransitionResult::failed(
                $targetStatusKey === 'rejected' ? 'rejection_reason_required' : 'cancellation_reason_required',
                $targetStatusKey === 'rejected' ? 'A rejection reason is required.' : 'A cancellation reason is required.'
            );
        }

        $targetStatus = $this->statusResolver->resolveStatus($targetStatusKey);

        $notifyRejection = false;
        $notifyConfirmation = false;
        $result = $this->appointments->transaction(function () use (
            $appointmentId,
            $targetStatusKey,
            $targetStatus,
            $actor,
            $transitionReason,
            &$notifyRejection,
            &$notifyConfirmation,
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

            if ($targetStatusKey === 'no_show') {
                $visit = $appointment->visit()->with('consultation')->first();

                if (
                    $appointment->checked_in_at !== null
                    || $visit?->checked_in_at !== null
                    || $visit?->consultation !== null
                ) {
                    return AppointmentStatusTransitionResult::failed(
                        'appointment_already_checked_in',
                        'A checked-in appointment cannot be marked as no show.'
                    );
                }
            }

            if (
                $targetStatusKey === 'no_show'
                && ! ($this->expiration ?? new PendingAppointmentExpiration)->hasScheduledEndPassed($appointment)
            ) {
                return AppointmentStatusTransitionResult::failed(
                    'appointment_not_ended',
                    'An appointment can be marked as no show only after its scheduled end time has passed.'
                );
            }

            if (
                $targetStatusKey === 'confirmed'
                && $currentStatusKey === 'pending'
                && ($this->expiration ?? new PendingAppointmentExpiration)->isExpired($appointment)
            ) {
                $expiredStatus = $this->statusResolver->resolveStatus('expired');
                $fromStatus = $appointment->statusOption;
                $updated = $this->appointments->updateAppointmentStatus($appointment, [
                    'status_option_id' => $expiredStatus->getKey(),
                ]);
                $this->appointments->createStatusHistory([
                    'appointment_id' => $updated->getKey(),
                    'from_status_option_id' => $fromStatus?->getKey(),
                    'to_status_option_id' => $expiredStatus->getKey(),
                    'changed_by_user_id' => null,
                    'changed_at' => now(),
                    'action' => 'expired',
                    'reason' => null,
                ]);

                return AppointmentStatusTransitionResult::failed(
                    'appointment_expired',
                    'This pending appointment has expired and cannot be confirmed.'
                );
            }

            if (
                $targetStatusKey === 'expired'
                && $currentStatusKey === 'pending'
                && ! ($this->expiration ?? new PendingAppointmentExpiration)->isExpired($appointment)
            ) {
                return AppointmentStatusTransitionResult::failed(
                    'appointment_not_expired',
                    'This pending appointment has not reached its expiration cutoff.'
                );
            }

            $allowedTargets = self::ALLOWED_TRANSITIONS[$currentStatusKey] ?? [];

            if (! in_array($targetStatusKey, $allowedTargets, true)) {
                return AppointmentStatusTransitionResult::failed(
                    'invalid_transition',
                    "Appointment status transition from {$currentStatusKey} to {$targetStatusKey} is not allowed."
                );
            }

            $notifyRejection = $targetStatusKey === 'rejected' && $currentStatusKey === 'pending';
            $notifyConfirmation = $targetStatusKey === 'confirmed' && $currentStatusKey === 'pending';

            $changedAt = now();
            $attributes = [
                'status_option_id' => $targetStatus->getKey(),
            ];

            if ($targetStatusKey === 'confirmed') {
                $attributes['confirmed_at'] = $changedAt;
                $attributes['confirmed_by'] = $actor?->getKey();
            } elseif ($targetStatusKey === 'cancelled') {
                $attributes['cancelled_at'] = $changedAt;
                $attributes['cancelled_by'] = $actor?->getKey();
                $attributes['cancellation_reason'] = $transitionReason;
            } elseif ($targetStatusKey === 'rejected') {
                $attributes['rejected_at'] = $changedAt;
                $attributes['rejected_by'] = $actor?->getKey();
                $attributes['rejection_reason'] = $transitionReason;
            } elseif ($targetStatusKey === 'completed') {
                $attributes['completed_at'] = $changedAt;
                $attributes['completed_by'] = $actor?->getKey();
            } elseif ($targetStatusKey === 'no_show') {
                $attributes['no_show_at'] = $changedAt;
                $attributes['no_show_by'] = $actor?->getKey();
            }

            $fromStatus = $appointment->statusOption;

            $updated = $this->appointments->updateAppointmentStatus($appointment, $attributes);

            $this->appointments->createStatusHistory([
                'appointment_id' => $updated->getKey(),
                'from_status_option_id' => $fromStatus?->getKey(),
                'to_status_option_id' => $targetStatus->getKey(),
                'changed_by_user_id' => $actor?->getKey(),
                'changed_at' => $changedAt,
                'action' => $targetStatusKey,
                'reason' => in_array($targetStatusKey, ['cancelled', 'rejected'], true) ? $transitionReason : null,
            ]);

            return AppointmentStatusTransitionResult::transitioned($updated);
        });

        if ($result->transitioned && $notifyRejection && $result->appointment !== null) {
            try {
                $notifier = app(AppointmentRejectionNotifier::class);
                $notifier->afterCommit(fn () => $notifier->appointmentRejected(
                    $result->appointment,
                    (string) $transitionReason,
                ));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        if ($result->transitioned && $notifyConfirmation && $result->appointment !== null) {
            try {
                $notifier = app(AppointmentConfirmationNotifier::class);
                $notifier->afterCommit(fn () => $notifier->appointmentConfirmed($result->appointment));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        if ($result->transitioned && $targetStatusKey === 'cancelled' && $result->appointment !== null) {
            try {
                $notifier = app(AppointmentCancellationNotifier::class);
                $notifier->afterCommit(fn () => $notifier->appointmentCancelledByPatient(
                    $result->appointment,
                    $actor,
                    $transitionReason,
                ));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        if ($result->transitioned && $result->appointment !== null
            && in_array($targetStatusKey, ['confirmed', 'rejected', 'cancelled'], true)) {
            try {
                app(AppointmentInAppNotifier::class)->changed(
                    $result->appointment,
                    $targetStatusKey,
                    $transitionReason,
                );
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return $result;
    }
}
