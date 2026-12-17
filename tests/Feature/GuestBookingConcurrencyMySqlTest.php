<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Staff;
use App\Services\AppointmentStatusResolver;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class GuestBookingConcurrencyMySqlTest extends TestCase
{
    use RefreshDatabase;

    private DoctorProfile $doctor;

    private string $appointmentDate;

    public function beginDatabaseTransaction(): void
    {
        // Worker processes must see committed fixture rows on their own connections.
    }

    protected function setUp(): void
    {
        RefreshDatabaseState::$migrated = false;

        $testDatabase = trim((string) getenv('GUEST_BOOKING_MYSQL_TEST_DATABASE'));
        if ($testDatabase === '' && strtolower((string) getenv('DB_CONNECTION')) === 'mysql') {
            $this->markTestSkipped('Set GUEST_BOOKING_MYSQL_TEST_DATABASE to a dedicated disposable schema before running MySQL concurrency tests.');
        }

        if ($testDatabase !== '') {
            putenv('DB_CONNECTION=mysql');
            putenv('DB_DATABASE='.$testDatabase);
            $_ENV['DB_CONNECTION'] = 'mysql';
            $_ENV['DB_DATABASE'] = $testDatabase;
            $_SERVER['DB_CONNECTION'] = 'mysql';
            $_SERVER['DB_DATABASE'] = $testDatabase;
        }

        parent::setUp();

        if ($testDatabase !== '') {
            config([
                'database.default' => 'mysql',
                'database.connections.mysql.database' => $testDatabase,
            ]);
            DB::purge('mysql');
            DB::setDefaultConnection('mysql');
        }

        if ($testDatabase === '' || DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('This concurrency test requires a real MySQL connection.');
        }

        $this->createFixture();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        RefreshDatabaseState::$migrated = false;
        RefreshDatabaseState::$inMemoryConnections = [];
    }

    public function test_parallel_guest_submissions_use_separate_processes_and_only_one_reserves_the_slot(): void
    {
        if (! class_exists(Process::class)) {
            $this->markTestSkipped('Symfony Process is required to run independent booking workers.');
        }

        $coordinationDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'guest-booking-race-'.bin2hex(random_bytes(8));
        if (! mkdir($coordinationDirectory, 0700) && ! is_dir($coordinationDirectory)) {
            $this->fail('Could not create the worker coordination directory.');
        }

        $goFile = $coordinationDirectory.DIRECTORY_SEPARATOR.'go';
        $processes = [];

        try {
            for ($index = 1; $index <= 2; $index++) {
                $payload = [
                    'data' => [
                        'doctor_profile_id' => $this->doctor->getKey(),
                        'appointment_date' => $this->appointmentDate,
                        'start_time' => '09:00:00',
                        'end_time' => '09:30:00',
                        'reason' => 'Concurrent guest reservation',
                        'full_name' => 'Concurrent Guest '.$index,
                        'email' => 'concurrent-'.$index.'@example.test',
                        'phone' => '09100000'.(100 + $index),
                        'idempotency_key' => bin2hex(random_bytes(32)),
                    ],
                    'session_binding_hash' => hash('sha256', 'worker-session-'.$index),
                ];

                $readyFile = $coordinationDirectory.DIRECTORY_SEPARATOR.'ready-'.$index;
                $process = new Process(
                    [PHP_BINARY, base_path('tests/Support/guest_booking_submission_worker.php')],
                    base_path(),
                    [
                        'APP_ENV' => 'testing',
                        'MAIL_MAILER' => 'array',
                        'GUEST_BOOKING_READY_FILE' => $readyFile,
                        'GUEST_BOOKING_GO_FILE' => $goFile,
                        'GUEST_BOOKING_PAYLOAD' => base64_encode(json_encode($payload, JSON_THROW_ON_ERROR)),
                        ...$this->workerDatabaseEnvironment(),
                    ],
                );
                $process->setTimeout(60);
                $process->start();
                $processes[] = ['process' => $process, 'ready' => $readyFile];
            }

            $readyDeadline = microtime(true) + 30;
            foreach ($processes as $worker) {
                while (! is_file($worker['ready'])) {
                    if (microtime(true) >= $readyDeadline) {
                        $this->fail('Booking workers did not reach the start barrier.');
                    }

                    usleep(10000);
                }
            }

            file_put_contents($goFile, 'go');

            $results = [];
            foreach ($processes as $worker) {
                $worker['process']->wait();
                $this->assertTrue($worker['process']->isSuccessful(), $worker['process']->getErrorOutput());
                $results[] = json_decode($worker['process']->getOutput(), true, flags: JSON_THROW_ON_ERROR);
            }

            $this->assertCount(1, array_filter($results, fn (array $result): bool => $result['success'] === true));
            $this->assertCount(1, array_filter($results, fn (array $result): bool => $result['reason_code'] === 'selected_slot_unavailable'));
            $this->assertSame(1, GuestAppointmentPendingBooking::query()
                ->where('doctor_profile_id', $this->doctor->getKey())
                ->whereDate('appointment_date', $this->appointmentDate)
                ->where('start_time', '09:00:00')
                ->where('end_time', '09:30:00')
                ->count());
        } finally {
            foreach ($processes as $worker) {
                if ($worker['process']->isRunning()) {
                    $worker['process']->stop(1);
                }
            }

            foreach (glob($coordinationDirectory.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($coordinationDirectory);
        }
    }

    public function test_parallel_verified_requests_with_same_email_create_one_patient_and_no_appointments(): void
    {
        if (! class_exists(Process::class)) {
            $this->markTestSkipped('Symfony Process is required to run independent booking workers.');
        }

        $submissionResults = $this->runWorkers([
            [
                'data' => [
                    'doctor_profile_id' => $this->doctor->getKey(),
                    'appointment_date' => $this->appointmentDate,
                    'start_time' => '09:00:00',
                    'end_time' => '09:30:00',
                    'full_name' => 'Shared Email Guest One',
                    'email' => 'shared-concurrency@example.test',
                    'phone' => '0910000101',
                    'idempotency_key' => bin2hex(random_bytes(32)),
                ],
                'session_binding_hash' => hash('sha256', 'shared-email-session-one'),
            ],
            [
                'data' => [
                    'doctor_profile_id' => $this->doctor->getKey(),
                    'appointment_date' => $this->appointmentDate,
                    'start_time' => '09:30:00',
                    'end_time' => '10:00:00',
                    'full_name' => 'Shared Email Guest Two',
                    'email' => 'shared-concurrency@example.test',
                    'phone' => '0910000102',
                    'idempotency_key' => bin2hex(random_bytes(32)),
                ],
                'session_binding_hash' => hash('sha256', 'shared-email-session-two'),
            ],
        ], 'same-email-submit');

        $this->assertCount(2, array_filter($submissionResults, fn (array $result): bool => $result['success'] === true));
        $pendingIds = array_map('intval', array_column($submissionResults, 'pending_id'));
        $this->assertCount(2, array_unique($pendingIds));

        GuestAppointmentPendingBooking::query()
            ->whereIn('id', $pendingIds)
            ->update(['otp_verified_at' => now()]);

        $results = $this->runWorkers(array_map(
            static fn (int $pendingId): array => ['operation' => 'resolve_identity', 'pending_id' => $pendingId],
            $pendingIds,
        ), 'same-email-match');

        $this->assertCount(2, array_filter($results, fn (array $result): bool => $result['success'] === true));
        $linkedPatientIds = array_values(array_filter(array_merge(
            array_column($results, 'matched_patient_id'),
            array_column($results, 'created_patient_id'),
        )));
        $this->assertCount(2, $linkedPatientIds);
        $this->assertCount(1, array_unique($linkedPatientIds));
        $this->assertSame(1, Patient::query()->where('email', 'shared-concurrency@example.test')->count());
        $this->assertSame(0, Appointment::query()->count());
    }

    /** @param array<int, array<string, mixed>> $payloads
     *  @return array<int, array<string, mixed>>
     */
    private function runWorkers(array $payloads, string $phase): array
    {
        $coordinationDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'guest-race-'.$phase.'-'.bin2hex(random_bytes(8));
        if (! mkdir($coordinationDirectory, 0700) && ! is_dir($coordinationDirectory)) {
            $this->fail('Could not create the worker coordination directory.');
        }

        $goFile = $coordinationDirectory.DIRECTORY_SEPARATOR.'go';
        $processes = [];

        try {
            foreach ($payloads as $index => $payload) {
                $readyFile = $coordinationDirectory.DIRECTORY_SEPARATOR.'ready-'.$index;
                $process = new Process(
                    [PHP_BINARY, base_path('tests/Support/guest_booking_submission_worker.php')],
                    base_path(),
                    [
                        'APP_ENV' => 'testing',
                        'MAIL_MAILER' => 'array',
                        'GUEST_BOOKING_READY_FILE' => $readyFile,
                        'GUEST_BOOKING_GO_FILE' => $goFile,
                        'GUEST_BOOKING_PAYLOAD' => base64_encode(json_encode($payload, JSON_THROW_ON_ERROR)),
                        ...$this->workerDatabaseEnvironment(),
                    ],
                );
                $process->setTimeout(60);
                $process->start();
                $processes[] = ['process' => $process, 'ready' => $readyFile];
            }

            $readyDeadline = microtime(true) + 30;
            foreach ($processes as $worker) {
                while (! is_file($worker['ready'])) {
                    if (microtime(true) >= $readyDeadline) {
                        $this->fail('Workers did not reach the start barrier.');
                    }
                    usleep(10000);
                }
            }

            file_put_contents($goFile, 'go');
            $results = [];
            foreach ($processes as $worker) {
                $worker['process']->wait();
                $this->assertTrue($worker['process']->isSuccessful(), $worker['process']->getErrorOutput());
                $results[] = json_decode($worker['process']->getOutput(), true, flags: JSON_THROW_ON_ERROR);
            }

            return $results;
        } finally {
            foreach ($processes as $worker) {
                if ($worker['process']->isRunning()) {
                    $worker['process']->stop(1);
                }
            }
            foreach (glob($coordinationDirectory.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($coordinationDirectory);
        }
    }

    private function createFixture(): void
    {
        $statusCategory = MasterDataCategory::create([
            'key' => 'status', 'name' => 'Status', 'sort_order' => 1, 'is_active' => true,
        ]);
        $active = MasterDataItem::create([
            'master_data_category_id' => $statusCategory->id,
            'key' => 'active', 'value' => 'Active', 'label' => 'Active', 'sort_order' => 1, 'is_active' => true,
        ]);
        $appointmentCategory = MasterDataCategory::create([
            'key' => AppointmentStatusResolver::CATEGORY_KEY,
            'name' => 'Appointment Status', 'sort_order' => 2, 'is_active' => true,
        ]);

        foreach (AppointmentStatusResolver::REQUIRED_KEYS as $index => $key) {
            MasterDataItem::create([
                'master_data_category_id' => $appointmentCategory->id,
                'key' => $key,
                'value' => ucfirst(str_replace('_', ' ', $key)),
                'label' => ucfirst(str_replace('_', ' ', $key)),
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }

        $department = Department::create([
            'department_code' => 'DEP-GUEST-CONCURRENCY',
            'name' => 'Guest Concurrency',
            'status_option_id' => $active->id,
        ]);
        $staff = Staff::create([
            'user_id' => null,
            'full_name' => 'Concurrency Doctor',
            'employee_code' => 'EMP-GUEST-CONCURRENCY',
            'department_id' => $department->id,
            'employment_status_option_id' => $active->id,
        ]);
        $this->doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-GUEST-CONCURRENCY',
        ]);

        $date = CarbonImmutable::now(config('hospital.timezone', 'Asia/Yangon'))->addDays(10);
        $this->appointmentDate = $date->toDateString();
        DoctorSchedule::create([
            'doctor_profile_id' => $this->doctor->getKey(),
            'day_of_week' => $date->dayOfWeek,
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'slot_duration_minutes' => 30,
            'is_active' => true,
        ]);
    }

    /** @return array<string, string> */
    private function workerDatabaseEnvironment(): array
    {
        $connection = config('database.connections.mysql');

        return [
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => (string) ($connection['host'] ?? '127.0.0.1'),
            'DB_PORT' => (string) ($connection['port'] ?? '3306'),
            'DB_DATABASE' => (string) ($connection['database'] ?? ''),
            'DB_USERNAME' => (string) ($connection['username'] ?? ''),
            'DB_PASSWORD' => (string) ($connection['password'] ?? ''),
            'DB_SOCKET' => (string) ($connection['unix_socket'] ?? ''),
        ];
    }
}
