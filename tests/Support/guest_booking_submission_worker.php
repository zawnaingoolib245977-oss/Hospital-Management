<?php

require dirname(__DIR__, 2).'/vendor/autoload.php';

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$readyFile = (string) getenv('GUEST_BOOKING_READY_FILE');
$goFile = (string) getenv('GUEST_BOOKING_GO_FILE');
$payload = json_decode((string) base64_decode((string) getenv('GUEST_BOOKING_PAYLOAD')), true);

if ($readyFile === '' || $goFile === '' || ! is_array($payload)) {
    fwrite(STDERR, "Missing worker synchronization or booking data.\n");
    exit(2);
}

file_put_contents($readyFile, 'ready');
$deadline = microtime(true) + 30;

while (! is_file($goFile)) {
    if (microtime(true) >= $deadline) {
        fwrite(STDERR, "Timed out waiting for the concurrency barrier.\n");
        exit(3);
    }

    usleep(10000);
}

if (($payload['operation'] ?? 'submit') === 'resolve_identity') {
    $result = app(App\Services\Appointment\PatientIdentityMatchingService::class)
        ->evaluatePending((int) $payload['pending_id']);

    echo json_encode([
        'success' => $result->success,
        'reason_code' => $result->reasonCode,
        'status' => $result->status,
        'matched_patient_id' => $result->pending?->matched_patient_id,
        'created_patient_id' => $result->pending?->created_patient_id,
    ], JSON_THROW_ON_ERROR);
} else {
    $result = app(App\Services\Appointment\GuestBookingService::class)->submit(
        $payload['data'],
        $payload['session_binding_hash'],
    );

    echo json_encode([
        'success' => $result->success,
        'reason_code' => $result->reasonCode,
        'pending_id' => $result->pendingId,
    ], JSON_THROW_ON_ERROR);
}
