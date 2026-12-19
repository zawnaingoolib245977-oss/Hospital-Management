<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\InAppAlert;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InAppNotifications
{
    public function send(
        User $user,
        string $eventKey,
        string $title,
        string $message,
        ?string $actionUrl = null,
    ): void {
        if (trim($eventKey) === '' || trim($title) === '' || trim($message) === '') {
            throw ValidationException::withMessages(['notification' => 'An event key, title, and message are required.']);
        }

        if ($actionUrl !== null && (! str_starts_with($actionUrl, '/') || str_starts_with($actionUrl, '//') || str_contains($actionUrl, "\r") || str_contains($actionUrl, "\n"))) {
            throw ValidationException::withMessages(['action_url' => 'Notification destinations must be local application paths.']);
        }

        $persist = function () use ($user, $eventKey, $title, $message, $actionUrl): void {
            DB::transaction(function () use ($user, $eventKey, $title, $message, $actionUrl): void {
                $recipient = User::query()->whereKey($user->getKey())->lockForUpdate()->first();
                if ($recipient === null) {
                    return;
                }

                $exists = $recipient->notifications()
                    ->where('data->event_key', $eventKey)
                    ->exists();

                if (! $exists) {
                    $recipient->notify(new InAppAlert($eventKey, $title, $message, $actionUrl));
                }
            });
        };

        if (DB::transactionLevel() > 0) {
            DB::afterCommit($persist);

            return;
        }

        $persist();
    }
}
