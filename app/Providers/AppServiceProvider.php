<?php

namespace App\Providers;

use App\Contracts\ClientProfileInterface;
use App\Contracts\CommonTableInterface;
use App\Contracts\DepartmentInterface;
use App\Contracts\DoctorProfileInterface;
use App\Contracts\DoctorScheduleInterface;
use App\Contracts\MasterDataCategoryInterface;
use App\Contracts\MasterDataItemInterface;
use App\Contracts\MediaInterface;
use App\Contracts\messageInterface;
use App\Contracts\OrganizationInterface;
use App\Contracts\PatientInterface;
use App\Contracts\permissionInterface;
use App\Contracts\roleInterface;
use App\Contracts\UserInterface;
use App\Contracts\StaffInterface;
use App\Repositories\ClientProfileRepository;
use App\Repositories\CommonTableRepository;
use App\Repositories\DepartmentRepository;
use App\Repositories\DoctorProfileRepository;
use App\Repositories\DoctorScheduleRepository;
use App\Repositories\MasterDataCategoryRepository;
use App\Repositories\MasterDataItemRepository;
use App\Repositories\MediaRepository;
use App\Repositories\messageRepository;
use App\Repositories\OrganizationRepository;
use App\Repositories\permissionRepository;
use App\Repositories\UserRepository;
use App\Repositories\roleRepository;
use App\Services\configFiles;
use Illuminate\Support\ServiceProvider;
use App\Repositories\StaffRepository;
use App\Repositories\PatientRepository;
use App\Repositories\AppointmentRepository;
use App\Contracts\AppointmentInterface;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(roleInterface::class, roleRepository::class);
        $this->app->bind(permissionInterface::class, permissionRepository::class);
        $this->app->bind(UserInterface::class, UserRepository::class);
        $this->app->bind(messageInterface::class, messageRepository::class);
        $this->app->bind(OrganizationInterface::class, OrganizationRepository::class);
        $this->app->bind(ClientProfileInterface::class, ClientProfileRepository::class);
        $this->app->bind(CommonTableInterface::class, CommonTableRepository::class);
        $this->app->bind(MasterDataCategoryInterface::class, MasterDataCategoryRepository::class);
        $this->app->bind(MasterDataItemInterface::class, MasterDataItemRepository::class);
        $this->app->bind(MediaInterface::class, MediaRepository::class);
        $this->app->bind(configFiles::class);
        $this->app->bind(DepartmentInterface::class, DepartmentRepository::class);
        $this->app->bind(DoctorProfileInterface::class, DoctorProfileRepository::class);
        $this->app->bind(StaffInterface::class, StaffRepository::class);
        $this->app->bind(PatientInterface::class, PatientRepository::class);
        $this->app->bind(DoctorScheduleInterface::class, DoctorScheduleRepository::class);
        $this->app->bind(AppointmentInterface::class, AppointmentRepository::class);
    }

    public function boot(): void
    {
        require_once app_path('Support/helpers.php');
    }
}
