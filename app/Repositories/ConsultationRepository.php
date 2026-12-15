<?php

namespace App\Repositories;

use App\Contracts\ConsultationInterface;
use App\Models\Consultation;
use Illuminate\Support\Collection;

class ConsultationRepository extends BaseRepository implements ConsultationInterface
{
    private const DETAIL_RELATIONS = [
        'patientVisit.patient',
        'patientVisit.statusOption',
        'doctorProfile.staff.user',
        'doctorProfile.staff.department',
        'creator',
        'updater',
        'vitalsRecorder',
        'prescription',
    ];

    public function __construct()
    {
        parent::__construct('Consultation');
    }

    public function findByPatientVisitId(int $patientVisitId): ?Consultation
    {
        return Consultation::query()
            ->where('patient_visit_id', $patientVisitId)
            ->first();
    }

    public function findConsultationDetails(int $consultationId): ?Consultation
    {
        return Consultation::query()
            ->with(self::DETAIL_RELATIONS)
            ->find($consultationId);
    }

    public function consultationCodeExists(
        string $consultationCode,
        ?int $ignoreConsultationId = null
    ): bool {
        return Consultation::query()
            ->where('consultation_code', $consultationCode)
            ->when(
                $ignoreConsultationId !== null,
                fn ($query) => $query->whereKeyNot($ignoreConsultationId)
            )
            ->exists();
    }

    public function paginatedConsultations(array $filters = [], ?int $doctorProfileId = null): mixed
    {
        $query = Consultation::query()->with([
            'patientVisit:id,visit_code,patient_id,doctor_profile_id,status_option_id,visit_date,queue_number',
            'patientVisit.patient:id,patient_code,full_name,phone,email',
            'doctorProfile:id,staff_id,license_number',
            'doctorProfile.staff:id,user_id,full_name,employee_code,department_id',
            'doctorProfile.staff.user:id,first_name,middle_name,last_name,email',
        ]);

        if ($doctorProfileId !== null) {
            $query->where('doctor_profile_id', $doctorProfileId);
        }

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function ($consultationQuery) use ($search) {
                $consultationQuery
                    ->where('consultation_code', 'like', '%'.$search.'%')
                    ->orWhereHas('patientVisit.patient', fn ($patient) => $patient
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
            ->orderByDesc('consulted_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();
    }

    public function recentConsultationsForDoctor(int $doctorProfileId, int $limit = 5): Collection
    {
        return Consultation::query()
            ->with([
                'patientVisit:id,visit_code,patient_id,doctor_profile_id,status_option_id,visit_date,queue_number',
                'patientVisit.patient:id,patient_code,full_name,phone,email',
                'doctorProfile:id,staff_id,license_number',
                'doctorProfile.staff:id,user_id,full_name,employee_code,department_id',
                'doctorProfile.staff.user:id,first_name,middle_name,last_name,email',
            ])
            ->where('doctor_profile_id', $doctorProfileId)
            ->orderByDesc('consulted_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
