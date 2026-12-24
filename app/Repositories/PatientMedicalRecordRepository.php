<?php

namespace App\Repositories;

use App\Contracts\PatientMedicalRecordInterface;
use App\Models\Patient;
use App\Models\PatientMedicalRecord;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PatientMedicalRecordRepository extends BaseRepository implements PatientMedicalRecordInterface
{
    public function __construct()
    {
        parent::__construct('PatientMedicalRecord');
    }

    public function forPatient(Patient $patient): ?PatientMedicalRecord
    {
        return $patient->medicalRecord()->with(['bloodGroupOption', 'creator'])->first();
    }

    public function saveForPatient(Patient $patient, array $data, int $userId): PatientMedicalRecord
    {
        return DB::transaction(function () use ($patient, $data, $userId): PatientMedicalRecord {
            $record = $patient->medicalRecord()->lockForUpdate()->first();

            if ($record === null) {
                $record = new PatientMedicalRecord([
                    'record_number' => $this->newRecordNumber(),
                    'created_by' => $userId,
                ]);
                $patient->medicalRecord()->save($record);
            }

            $record->fill($data)->save();

            return $record->load(['bloodGroupOption', 'creator']);
        });
    }

    public function historyForPatient(Patient $patient, ?int $doctorProfileId = null): Collection
    {
        $query = $patient->visits()
            ->with([
                'doctorProfile.staff.user',
                'statusOption',
                'consultation.diagnoses.creator',
                'consultation.prescription.statusOption',
                'consultation.prescription.items.medicine',
                'consultation.vitalsRecorder',
            ])
            ->whereHas('consultation')
            ;

        if ($doctorProfileId !== null) {
            $query->whereHas('consultation', fn ($consultations) => $consultations->where('doctor_profile_id', $doctorProfileId));
        }

        return $query->get()
            ->sortByDesc(fn ($visit) => $visit->consultation?->consulted_at ?? $visit->visit_date)
            ->values();
    }

    public function completedHistoryForPatient(Patient $patient): Collection
    {
        return $patient->visits()
            ->with([
                'doctorProfile.staff.user',
                'doctorProfile.staff.department',
                'consultation.diagnoses',
                'consultation.prescription.statusOption',
                'consultation.prescription.items.medicine',
                'consultation.prescription.dispensing.statusOption',
                'consultation.vitalsRecorder',
            ])
            ->whereHas('statusOption', fn ($status) => $status->where('key', 'completed'))
            ->whereHas('consultation')
            ->get()
            ->sortByDesc(fn ($visit) => $visit->consultation?->consulted_at ?? $visit->visit_date)
            ->values();
    }

    public function paginatedPatients(
        array $filters = [],
        ?int $doctorProfileId = null,
        bool $requireVisit = false,
    ): LengthAwarePaginator {
        $query = Patient::query()
            ->with(['medicalRecord.bloodGroupOption'])
            ->withMax('visits as last_visit_date', 'visit_date');

        if ($doctorProfileId !== null) {
            $query->where(function ($related) use ($doctorProfileId): void {
                $related->whereHas('appointments', fn ($appointments) => $appointments->where('doctor_profile_id', $doctorProfileId))
                    ->orWhereHas('visits', fn ($visits) => $visits->where('doctor_profile_id', $doctorProfileId))
                    ->orWhereHas('visits.consultation', fn ($consultations) => $consultations->where('doctor_profile_id', $doctorProfileId));
            });
        } elseif ($requireVisit) {
            $query->whereHas('visits');
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(fn ($patients) => $patients
                ->where('full_name', 'like', '%'.$search.'%')
                ->orWhere('patient_code', 'like', '%'.$search.'%'));
        }

        return $query
            ->orderByRaw('last_visit_date IS NULL ASC')
            ->orderByDesc('last_visit_date')
            ->orderBy('full_name')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();
    }

    private function newRecordNumber(): string
    {
        do {
            $number = 'MR-'.strtoupper(bin2hex(random_bytes(5)));
        } while (PatientMedicalRecord::query()->where('record_number', $number)->exists());

        return $number;
    }
}
