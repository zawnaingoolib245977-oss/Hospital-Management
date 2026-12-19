<?php

namespace App\Repositories;

use App\Contracts\PrescriptionInterface;
use App\Models\Consultation;
use App\Models\Medicine;
use App\Models\Prescription;
use Illuminate\Support\Facades\DB;

class PrescriptionRepository extends BaseRepository implements PrescriptionInterface
{
    private const DETAIL_RELATIONS = [
        'patient',
        'consultation.patientVisit.patient',
        'consultation.patientVisit.statusOption',
        'doctorProfile.staff.user',
        'doctorProfile.staff.department',
        'statusOption',
        'creator',
        'items.medicine',
    ];

    public function __construct()
    {
        parent::__construct('Prescription');
    }

    public function transaction(callable $callback): mixed
    {
        return DB::transaction($callback);
    }

    public function lockConsultationForPrescription(int $consultationId): ?Consultation
    {
        return Consultation::query()
            ->with(['patientVisit.statusOption'])
            ->whereKey($consultationId)
            ->lockForUpdate()
            ->first();
    }

    public function findByConsultationId(int $consultationId): ?Prescription
    {
        return Prescription::query()
            ->where('consultation_id', $consultationId)
            ->first();
    }

    public function findDetails(int $prescriptionId): ?Prescription
    {
        return Prescription::query()
            ->with(self::DETAIL_RELATIONS)
            ->find($prescriptionId);
    }

    public function paginatedPrescriptions(array $filters = [], ?int $doctorProfileId = null): mixed
    {
        $query = Prescription::query()->with([
            'patient:id,patient_code,full_name',
            'consultation:id,consultation_code,patient_visit_id,doctor_profile_id,consulted_at',
            'consultation.patientVisit:id,visit_code,patient_id,doctor_profile_id,status_option_id,visit_date',
            'consultation.patientVisit.patient:id,patient_code,full_name',
            'doctorProfile:id,staff_id,license_number',
            'doctorProfile.staff:id,user_id,full_name,employee_code,department_id',
            'doctorProfile.staff.user:id,first_name,middle_name,last_name,email',
            'statusOption:id,key,value,label,is_active',
            'items.medicine:id,medicine_code,medicine_name,generic_name,strength,unit_of_measure,is_active',
        ]);

        if ($doctorProfileId !== null) {
            $query->where('doctor_profile_id', $doctorProfileId);
        }

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function ($prescriptionQuery) use ($search): void {
                $prescriptionQuery
                    ->where('prescription_code', 'like', '%'.$search.'%')
                    ->orWhereHas('consultation', fn ($consultation) => $consultation
                        ->where('consultation_code', 'like', '%'.$search.'%'))
                    ->orWhereHas('consultation.patientVisit.patient', fn ($patient) => $patient
                        ->where('full_name', 'like', '%'.$search.'%')
                        ->orWhere('patient_code', 'like', '%'.$search.'%'))
                    ->orWhereHas('patient', fn ($patient) => $patient
                        ->where('full_name', 'like', '%'.$search.'%')
                        ->orWhere('patient_code', 'like', '%'.$search.'%'))
                    ->orWhereHas('doctorProfile.staff', fn ($staff) => $staff
                        ->where('full_name', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn ($user) => $user
                            ->where('first_name', 'like', '%'.$search.'%')
                            ->orWhere('middle_name', 'like', '%'.$search.'%')
                            ->orWhere('last_name', 'like', '%'.$search.'%')));
            });
        }

        return $query
            ->orderByDesc('prescribed_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();
    }

    public function prescriptionCodeExists(string $prescriptionCode): bool
    {
        return Prescription::query()
            ->where('prescription_code', $prescriptionCode)
            ->exists();
    }

    public function activeMedicineIds(array $medicineIds): array
    {
        $medicineIds = array_values(array_unique(array_map('intval', $medicineIds)));

        if ($medicineIds === []) {
            return [];
        }

        return Medicine::query()
            ->whereIn('id', $medicineIds)
            ->where('is_active', true)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    public function createWithItems(array $attributes, array $items): Prescription
    {
        $prescription = Prescription::query()->create($attributes);
        $prescription->items()->createMany($items);

        return $prescription->refresh()->load(['items.medicine', 'statusOption']);
    }
}
