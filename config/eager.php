<?php

return [
    'models' => [
    App\Models\User::class => [
        'roles' => ['label' => 'name'],
        'media' => ['label' => 'url'],
        'clientProfiles' => ['label' => 'id'],
        'eager_load' => [
            'roles:id,name,guard_name',
            'roles.permissions:id,name,guard_name',
            'media:id,mediable_id,mediable_type,url',
            'clientProfiles:id,user_id,organization_id',
            'clientProfiles.organization:id,name',
        ],
    ],

    App\Models\Role::class => [
        'permissions' => ['label' => 'name'],
        'users' => ['label' => 'name'],
        'eager_load' => [
            'permissions:id,name,guard_name',
            'users:id,first_name,middle_name,last_name,email',
        ],
    ],

    App\Models\Permission::class => [
        'roles' => ['label' => 'name'],
        'eager_load' => [
            'roles:id,name,guard_name',
        ],
    ],

    App\Models\Organization::class => [
        'clientProfiles' => ['label' => 'user.name'],
        'eager_load' => [
            'clientProfiles:id,user_id,organization_id',
            'clientProfiles.user:id,first_name,middle_name,last_name,email',
        ],
    ],

    App\Models\ClientProfile::class => [
        'user' => ['label' => 'name'],
        'organization' => ['label' => 'name'],
        'eager_load' => [
            'user:id,first_name,middle_name,last_name,email',
            'organization:id,name',
        ],
    ],

    App\Models\Media::class => [
        'mediable' => ['label' => 'id'],
        'eager_load' => ['mediable'],
    ],

    App\Models\Message::class => [
        'eager_load' => [],
    ],

    App\Models\CommonTable::class => [
        'eager_load' => [],
    ],

    App\Models\MasterDataCategory::class => [
        'items' => ['label' => 'value'],
        'eager_load' => [
            'items:id,master_data_category_id,key,value,label,is_active,sort_order',
        ],
    ],

    App\Models\MasterDataItem::class => [
        'category' => ['label' => 'name'],
        'eager_load' => [
            'category:id,key,name',
        ],
    ],

    App\Models\Department::class => [
        'statusOption' => ['label' => 'value'],
        'eager_load' => [
            'statusOption:id,key,value,label,is_active',
        ],
    ],

    App\Models\DoctorProfile::class => [
        'staff' => ['label' => 'employee_code'],
        'schedules' => ['label' => 'day_of_week'],
        'unavailabilities' => ['label' => 'reason'],
        'appointments' => ['label' => 'appointment_code'],
        'eager_load' => [
            'staff:id,user_id,employee_code,department_id,phone,employment_status_option_id',
            'staff.user:id,first_name,middle_name,last_name,email',
            'staff.department:id,name',
            'staff.employmentStatusOption:id,key,value,label,is_active',
            'schedules:id,doctor_profile_id,day_of_week,start_time,end_time,slot_duration_minutes,is_active',
            'schedules.breaks:id,doctor_schedule_id,break_start_time,break_end_time,label',
            'unavailabilities:id,doctor_profile_id,start_datetime,end_datetime,reason,is_active',
            'appointments:id,appointment_code,patient_id,status_option_id,appointment_date,start_time,end_time,booking_channel',
        ],
    ],

    App\Models\Staff::class => [
        'user' => ['label' => 'name'],
        'department' => ['label' => 'name'],
        'genderOption' => ['label' => 'label'],
        'residentialAddress' => ['label' => 'address_line_1'],
        'employmentStatusOption' => ['label' => 'label'],
        'doctorProfile' => ['label' => 'license_number'],
        'eager_load' => [
            'user:id,first_name,middle_name,last_name,email',
            'department:id,name,status_option_id',
            'department.statusOption:id,key,value,label,is_active',
            'genderOption:id,key,value,label,is_active',
            'residentialAddress:id,address_line_1,building_name,landmark',
            'employmentStatusOption:id,key,value,label,is_active',
            'doctorProfile:id,staff_id,license_number,specialization,consultation_fee',
        ],
    ],

    App\Models\Patient::class => [
        'user' => ['label' => 'name'],
        'genderOption' => ['label' => 'label'],
        'residentialAddress' => ['label' => 'address_line_1'],
        'eager_load' => [
            'user:id,first_name,middle_name,last_name,email',
            'genderOption:id,key,value,label,is_active',
            'residentialAddress:id,address_line_1,address_line_2,building_name,unit_number,postal_code,landmark',
        ],
    ],

    App\Models\Address::class => [
        'country' => ['label' => 'name'],
        'state' => ['label' => 'name'],
        'district' => ['label' => 'name'],
        'township' => ['label' => 'name'],
        'ward' => ['label' => 'name'],
        'street' => ['label' => 'name'],
        'eager_load' => [
            'country:id,name',
            'state:id,name',
            'district:id,name',
            'township:id,name',
            'ward:id,name',
            'street:id,name',
        ],
    ],

    App\Models\Appointment::class => [
        'patient' => ['label' => 'full_name'],
        'doctorProfile' => ['label' => 'license_number'],
        'statusOption' => ['label' => 'label'],
        'creator' => ['label' => 'name'],
        'confirmedBy' => ['label' => 'name'],
        'cancelledBy' => ['label' => 'name'],
        'completedBy' => ['label' => 'name'],
        'noShowBy' => ['label' => 'name'],
        'statusHistories' => ['label' => 'action'],
        'eager_load' => [
            'patient:id,patient_code,full_name,phone,email',
            'doctorProfile:id,staff_id,license_number,specialization,consultation_fee',
            'doctorProfile.staff:id,user_id,full_name,employee_code,department_id,phone,employment_status_option_id',
            'doctorProfile.staff.user:id,first_name,middle_name,last_name,email',
            'statusOption:id,key,value,label,is_active',
            'creator:id,first_name,middle_name,last_name,email',
            'confirmedBy:id,first_name,middle_name,last_name,email',
            'cancelledBy:id,first_name,middle_name,last_name,email',
            'completedBy:id,first_name,middle_name,last_name,email',
            'noShowBy:id,first_name,middle_name,last_name,email',
            'statusHistories:id,appointment_id,from_status_option_id,to_status_option_id,changed_by_user_id,changed_at,action,reason',
        ],
    ],

    App\Models\AppointmentStatusHistory::class => [
        'appointment' => ['label' => 'appointment_code'],
        'fromStatusOption' => ['label' => 'label'],
        'toStatusOption' => ['label' => 'label'],
        'changedBy' => ['label' => 'name'],
        'eager_load' => [
            'appointment:id,appointment_code,patient_id,doctor_profile_id,status_option_id,appointment_date,start_time,end_time',
            'fromStatusOption:id,key,value,label,is_active',
            'toStatusOption:id,key,value,label,is_active',
            'changedBy:id,first_name,middle_name,last_name,email',
        ],
    ],

    App\Models\DoctorSchedule::class => [
        'doctorProfile' => ['label' => 'license_number'],
        'breaks' => ['label' => 'label'],
        'eager_load' => [
            'doctorProfile:id,staff_id,license_number,specialization,consultation_fee',
            'doctorProfile.staff:id,user_id,full_name,employee_code,department_id,employment_status_option_id',
            'breaks:id,doctor_schedule_id,break_start_time,break_end_time,label',
        ],
    ],

    App\Models\DoctorScheduleBreak::class => [
        'doctorSchedule' => ['label' => 'id'],
        'eager_load' => [
            'doctorSchedule:id,doctor_profile_id,day_of_week,start_time,end_time,slot_duration_minutes,is_active',
        ],
    ],

    App\Models\DoctorUnavailability::class => [
        'doctorProfile' => ['label' => 'license_number'],
        'eager_load' => [
            'doctorProfile:id,staff_id,license_number,specialization,consultation_fee',
        ],
    ],

    App\Models\HospitalHoliday::class => [
        'eager_load' => [],
    ],

    App\Models\GuestAppointmentPendingBooking::class => [
        'doctorProfile' => ['label' => 'license_number'],
        'matchedPatient' => ['label' => 'full_name'],
        'createdPatient' => ['label' => 'full_name'],
        'appointment' => ['label' => 'appointment_code'],
        'otp' => ['label' => 'delivery_channel'],
        'eager_load' => [
            'doctorProfile:id,staff_id,license_number,specialization,consultation_fee',
            'matchedPatient:id,patient_code,full_name,phone,email',
            'createdPatient:id,patient_code,full_name,phone,email',
            'appointment:id,appointment_code,status_option_id,appointment_date,start_time,end_time',
            'otp:id,pending_booking_id,delivery_channel,expires_at,resend_available_at,verified_at,invalidated_at',
        ],
    ],

    App\Models\GuestAppointmentOtp::class => [
        'pendingBooking' => ['label' => 'idempotency_key'],
        'eager_load' => [
            'pendingBooking:id,idempotency_key,doctor_profile_id,appointment_date,start_time,end_time,match_status,expires_at',
        ],
    ],
    ],
];
