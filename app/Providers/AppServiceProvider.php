<?php

namespace App\Providers;

use App\Contracts\AppointmentInterface;
use App\Contracts\ClientProfileInterface;
use App\Contracts\CommonTableInterface;
use App\Contracts\ConsultationDiagnosisInterface;
use App\Contracts\ConsultationInterface;
use App\Contracts\DepartmentInterface;
use App\Contracts\DispensingInterface;
use App\Contracts\DoctorProfileInterface;
use App\Contracts\DoctorScheduleInterface;
use App\Contracts\GuestAppointmentInterface;
use App\Contracts\InvoiceInterface;
use App\Contracts\PaymentInterface;
use App\Contracts\MasterDataCategoryInterface;
use App\Contracts\MasterDataItemInterface;
use App\Contracts\MediaInterface;
use App\Contracts\MedicineBatchInterface;
use App\Contracts\MedicineInterface;
use App\Contracts\messageInterface;
use App\Contracts\OrganizationInterface;
use App\Contracts\PatientAccountInterface;
use App\Contracts\PatientIdentityMatchingInterface;
use App\Contracts\PatientInterface;
use App\Contracts\PatientMedicalRecordInterface;
use App\Contracts\PatientVisitInterface;
use App\Contracts\permissionInterface;
use App\Contracts\PrescriptionInterface;
use App\Contracts\roleInterface;
use App\Contracts\StaffInterface;
use App\Contracts\UserInterface;
use App\Contracts\WebsitePageInterface;
use App\Contracts\WebsiteSettingsInterface;
use App\Repositories\AppointmentRepository;
use App\Repositories\ClientProfileRepository;
use App\Repositories\CommonTableRepository;
use App\Repositories\ConsultationDiagnosisRepository;
use App\Repositories\ConsultationRepository;
use App\Repositories\DepartmentRepository;
use App\Repositories\DispensingRepository;
use App\Repositories\DoctorProfileRepository;
use App\Repositories\DoctorScheduleRepository;
use App\Repositories\GuestAppointmentRepository;
use App\Repositories\InvoiceRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\MasterDataCategoryRepository;
use App\Repositories\MasterDataItemRepository;
use App\Repositories\MediaRepository;
use App\Repositories\MedicineBatchRepository;
use App\Repositories\MedicineRepository;
use App\Repositories\messageRepository;
use App\Repositories\OrganizationRepository;
use App\Repositories\PatientAccountRepository;
use App\Repositories\PatientIdentityMatchingRepository;
use App\Repositories\PatientRepository;
use App\Repositories\PatientMedicalRecordRepository;
use App\Repositories\PatientVisitRepository;
use App\Repositories\permissionRepository;
use App\Repositories\PrescriptionRepository;
use App\Repositories\roleRepository;
use App\Repositories\StaffRepository;
use App\Repositories\UserRepository;
use App\Repositories\WebsitePageRepository;
use App\Repositories\WebsiteSettingsRepository;
use App\Services\WebsiteContent;
use App\Services\WebsiteSettings;
use App\Services\configFiles;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;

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
        $this->app->bind(ConsultationInterface::class, ConsultationRepository::class);
        $this->app->bind(ConsultationDiagnosisInterface::class, ConsultationDiagnosisRepository::class);
        $this->app->bind(MasterDataCategoryInterface::class, MasterDataCategoryRepository::class);
        $this->app->bind(MasterDataItemInterface::class, MasterDataItemRepository::class);
        $this->app->bind(MediaInterface::class, MediaRepository::class);
        $this->app->bind(configFiles::class);
        $this->app->bind(DepartmentInterface::class, DepartmentRepository::class);
        $this->app->bind(DispensingInterface::class, DispensingRepository::class);
        $this->app->bind(DoctorProfileInterface::class, DoctorProfileRepository::class);
        $this->app->bind(StaffInterface::class, StaffRepository::class);
        $this->app->bind(PatientInterface::class, PatientRepository::class);
        $this->app->bind(PatientMedicalRecordInterface::class, PatientMedicalRecordRepository::class);
        $this->app->bind(PatientVisitInterface::class, PatientVisitRepository::class);
        $this->app->bind(PatientAccountInterface::class, PatientAccountRepository::class);
        $this->app->bind(PatientIdentityMatchingInterface::class, PatientIdentityMatchingRepository::class);
        $this->app->bind(DoctorScheduleInterface::class, DoctorScheduleRepository::class);
        $this->app->bind(AppointmentInterface::class, AppointmentRepository::class);
        $this->app->bind(GuestAppointmentInterface::class, GuestAppointmentRepository::class);
        $this->app->bind(InvoiceInterface::class, InvoiceRepository::class);
        $this->app->bind(PaymentInterface::class, PaymentRepository::class);
        $this->app->bind(MedicineInterface::class, MedicineRepository::class);
        $this->app->bind(MedicineBatchInterface::class, MedicineBatchRepository::class);
        $this->app->bind(PrescriptionInterface::class, PrescriptionRepository::class);
        $this->app->bind(WebsitePageInterface::class, WebsitePageRepository::class);
        $this->app->bind(WebsiteSettingsInterface::class, WebsiteSettingsRepository::class);
    }

    public function boot(): void
    {
        require_once app_path('Support/helpers.php');

        View::composer('components.notification-menu', function ($view): void {
            $user = Auth::user();
            $view->with('notificationMenu', $user?->notifications()->latest()->limit(5)->get() ?? collect());
            $view->with('unreadNotificationCount', $user?->unreadNotifications()->count() ?? 0);
        });

        View::composer('public.sections.guest-booking-modal', function ($view): void {
            $view->with('guestBookingGenders', app(AppointmentInterface::class)->genderOptions());
        });

        View::composer('home', function ($view): void {
            $content = app(WebsiteContent::class);
            $data = $view->getData();
            $preview = $data['websitePreview'] ?? null;
            $previewPage = $data['websitePreviewPage'] ?? null;
            $view->with('websiteHome', $previewPage === 'home' ? $preview : $content->content('home'));
            $view->with('websiteDepartments', $previewPage === 'departments' ? $preview : $content->content('departments'));
            $view->with('websiteServices', $previewPage === 'services' ? $preview : $content->content('services'));
            $view->with('websiteContact', $previewPage === 'contact' ? $preview : $content->content('contact'));
        });

        View::composer('public.about', function ($view): void {
            $view->with('websiteAbout', $view->getData()['websitePreview'] ?? app(WebsiteContent::class)->content('about'));
        });

        View::composer('*', function ($view): void {
            if (\Illuminate\Support\Facades\Schema::hasTable('website_settings')) {
                $view->with('websiteSettings', app(WebsiteSettings::class)->current());
            }
        });
        Event::listen(MessageSending::class, function (MessageSending $event): void {
            if (! \Illuminate\Support\Facades\Schema::hasTable('website_settings')) {
                return;
            }
            $event->message->from(new \Symfony\Component\Mime\Address(
                config('mail.from.address'),
                app(WebsiteSettings::class)->current()['website_name'],
            ));
        });
    }
}
