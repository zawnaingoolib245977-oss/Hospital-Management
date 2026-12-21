<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Requests\PatientEmailChangeVerifyRequest;
use App\Http\Requests\PatientProfileUpdateRequest;
use App\Http\Requests\PatientBookingRequest;
use App\Models\MasterDataItem;
use App\Models\User;
use App\Notifications\AppointmentConfirmedNotification;
use App\Notifications\AppointmentRejectedNotification;
use App\Models\Address;
use App\Models\Country;
use App\Models\Ward;
use App\Models\District;
use App\Models\State;
use App\Models\Township;
use App\Support\AdminDashboardAccess;
use App\Services\Appointment\PatientAccountService;
use App\Services\Appointment\PatientBookingService;
use App\Services\MedicalRecords;
use App\Services\PatientEmailChangeService;
use App\Traits\HasMedia;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    use AuthorizesRequests;
    use HasMedia;

    /**
     * Display the user's profile form.
     */
    public function edit(
        Request $request,
        PatientAccountService $patientAccounts,
        MedicalRecords $medicalRecords,
        PatientEmailChangeService $emailChanges,
    ): View|RedirectResponse
    {
        $this->authorize('view', $request->user());

        if ($redirect = $this->legacyProfileRedirect($request)) {
            return $redirect;
        }

        $user = $request->user();

        $user->loadMissing(['roles', 'media', 'staff.department', 'staff.residentialAddress.country']);

        $addresses = $user->addresses()
            ->with(['country', 'state', 'district', 'township', 'ward'])
            ->latest()
            ->get();

        $editingAddressId = $request->query('edit_address');

        $address = $editingAddressId
            ? $user->addresses()->findOrFail($editingAddressId)
            : new Address();

        $countryId = old('country_id', $address->country_id);
        $stateId = old('state_id', $address->state_id);
        $districtId = old('district_id', $address->district_id);
        $townshipId = old('township_id', $address->township_id);
        $resolution = $patientAccounts->resolveForBooking($user);
        $isPatientProfile = $user->hasRole('Patient');
        $linkedPatientCount = $isPatientProfile ? $user->patientRecord()->count() : 0;
        $patient = $isPatientProfile
            ? ($linkedPatientCount === 1
                ? $user->patientRecord()->with(['genderOption', 'residentialAddress.country', 'residentialAddress.state', 'residentialAddress.district', 'residentialAddress.township', 'residentialAddress.ward'])->first()
                : null)
            : ($resolution->resolved ? $resolution->patient : null);
        $patientMedicalRecord = $patient ? $medicalRecords->forPatient($patient) : null;
        $patientMedicalHistory = $patient ? $medicalRecords->completedHistoryForPatient($patient) : collect();
        $upcomingAppointments = $patient
            ? $patient->appointments()
                ->with(['doctorProfile.staff.user', 'statusOption'])
                ->whereDate('appointment_date', '>=', now()->toDateString())
                ->whereHas('statusOption', fn ($query) => $query->whereIn('key', ['pending', 'confirmed']))
                ->orderBy('appointment_date')
                ->orderBy('start_time')
                ->limit(3)
                ->get()
            : collect();

        return view('profile.edit', [
            'user' => $user,
            'addresses' => $addresses,
            'staffAddress' => $user->staff?->residentialAddress,
            'countries' => Country::query()->orderBy('name')->get(),
            'locationOptions' => [
                'state_id' => $countryId
                    ? State::where('country_id', $countryId)->orderBy('name')->get()
                    : collect(),
                'district_id' => $stateId
                    ? District::where('state_id', $stateId)->orderBy('name')->get()
                    : collect(),
                'township_id' => $districtId
                    ? Township::where('district_id', $districtId)->orderBy('name')->get()
                    : collect(),
                'ward_id' => $townshipId
                    ? Ward::where('township_id', $townshipId)->orderBy('name')->get()
                    : collect(),
            ],
            'address' => $address,
            'roleDashboard' => $request->routeIs('role.profile'),
            'canPatientBook' => $resolution->resolved && $resolution->patient !== null,
            'isPatientProfile' => $isPatientProfile,
            'patient' => $patient,
            'pendingEmailChange' => $isPatientProfile ? $emailChanges->pendingFor($user) : null,
            'genderOptions' => $isPatientProfile
                ? MasterDataItem::query()
                    ->whereHas('category', fn ($query) => $query->where('key', 'gender'))
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->get()
                : collect(),
            'patientAppointmentHistory' => $patient
                ? $patient->appointments()
                    ->with(['doctorProfile.staff.user', 'statusOption'])
                    ->orderByDesc('appointment_date')
                    ->orderByDesc('start_time')
                    ->limit(25)
                    ->get()
                : collect(),
            'patientMedicalRecord' => $patientMedicalRecord,
            'patientMedicalHistory' => $patientMedicalHistory,
            'patientTotalCount' => $patient ? $patient->appointments()->count() : 0,
            'patientUpcomingCount' => $patient
                ? $patient->appointments()
                    ->whereDate('appointment_date', '>=', now()->toDateString())
                    ->whereHas('statusOption', fn ($query) => $query->whereIn('key', ['pending', 'confirmed']))
                    ->count()
                : 0,
            'patientUpcomingAppointments' => $upcomingAppointments,
        ]);
    }

    public function markAppointmentNotificationRead(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()
            ->whereKey($notification)
            ->whereIn('type', [
                AppointmentRejectedNotification::class,
                AppointmentConfirmedNotification::class,
            ])
            ->firstOrFail()
            ->markAsRead();

        return redirect()->route('profile.edit', ['tab' => 'overview']);
    }

    public function bookingOptions(
        Request $request,
        PatientBookingService $patientBookings,
        PatientAccountService $patientAccounts,
    ): JsonResponse {
        $resolution = $patientAccounts->resolveForBooking($request->user());

        abort_unless($resolution->resolved && $resolution->patient !== null, 403, $resolution->message);

        $data = $patientBookings->bookingPageData($resolution->patient, $request->query());

        return response()->json([
            'departments' => $data['departments']->map(fn ($department) => [
                'id' => (int) $department->getKey(),
                'name' => (string) $department->name,
            ])->values(),
            'doctors' => $data['doctors']->map(fn ($doctor) => [
                'id' => (int) $doctor->getKey(),
                'name' => (string) ($doctor->staff?->name ?: ($doctor->staff?->full_name ?: 'Doctor #'.$doctor->getKey())),
            ])->values(),
            'dates' => $data['availableDates']->values(),
            'slots' => $data['availableSlots']->map(fn (array $slot) => [
                'start' => (string) $slot['start_time'],
                'end' => (string) $slot['end_time'],
                'available' => (bool) $slot['available'],
                'status' => (string) $slot['status'],
                'reason' => $slot['reason'],
            ])->values(),
        ]);
    }

    public function storeBooking(
        PatientBookingRequest $request,
        PatientBookingService $patientBookings,
    ): JsonResponse {
        $appointment = $patientBookings->book($request->user(), $request->validated());

        return response()->json([
            'message' => "Your appointment {$appointment->appointment_code} has been booked successfully.",
            'appointment_code' => $appointment->appointment_code,
        ], 201);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, ?string $roleSlug = null): RedirectResponse|JsonResponse
    {
        if ($redirect = $this->legacyProfileRedirect($request)) {
            return $redirect;
        }

        abort_if(in_array(strtolower((string) ($request->attributes->get('activeRole')?->name ?? '')), ['doctor', 'accountant', 'pharmacist', 'receptionist', 'patient'], true), 403);

        $this->authorize('updateOwnProfile', $request->user());

        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Profile updated successfully.',
                'name' => $request->user()->name,
                'email' => $request->user()->email,
            ]);
        }

        return Redirect::to($this->profileUrl($roleSlug))->with('status', 'profile-updated');
    }

    public function updatePatient(
        PatientProfileUpdateRequest $request,
        PatientEmailChangeService $emailChanges,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user->hasRole('Patient') && $user->patientRecord()->count() === 1, 403);

        $patient = $user->patientRecord()->firstOrFail();
        $data = $request->validated();
        $newEmail = $data['email'];
        $emailChanged = $user->email !== $newEmail;

        $patientData = $data;
        unset($patientData['email']);

        DB::transaction(function () use ($patient, $user, $patientData): void {
            $patient->fill($patientData)->save();

            $user->name = $patientData['full_name'];
            $user->save();
        });

        if ($emailChanged) {
            $emailChanges->start($user, $newEmail);
        } else {
            $emailChanges->cancel($user);
        }

        return redirect()->route('profile.edit', ['tab' => 'profile'])
            ->with('success', $emailChanged
                ? 'A verification code has been sent to your new email address. Please verify it to complete the change.'
                : 'Your profile information was updated successfully.');
    }

    public function resendEmailChange(
        Request $request,
        PatientEmailChangeService $emailChanges,
    ): RedirectResponse {
        $this->abortUnlessEligiblePatient($request->user());
        $emailChanges->resend($request->user());

        return redirect()->route('profile.edit', ['tab' => 'profile'])
            ->with('success', 'A new verification code has been sent to your new email address.');
    }

    public function verifyEmailChange(
        PatientEmailChangeVerifyRequest $request,
        PatientEmailChangeService $emailChanges,
    ): RedirectResponse {
        $result = $emailChanges->verify($request->user(), $request->validated('otp'));

        return redirect()->route('profile.edit', ['tab' => 'profile'])
            ->with('success', 'Your email address has been verified and updated successfully.');
    }

    public function updateStaffAddress(Request $request, string $roleSlug): never
    {
        $activeRole = $request->attributes->get('activeRole');
        abort_unless(strtolower((string) $activeRole?->name) === 'accountant', 403);
        abort(403, 'Accountant profile information is read only.');
    }

    public function updateImage(Request $request, ?string $roleSlug = null): RedirectResponse
    {
        if ($redirect = $this->legacyProfileRedirect($request)) {
            return $redirect;
        }

        $user = $request->user();
        $this->authorize('updateOwnProfile', $user);

        $validated = $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $this->updateMedia($user, $validated['image']);

        return Redirect::to($this->profileUrl($roleSlug))->with('status', 'profile-image-updated');
    }

    public function deleteImage(Request $request, ?string $roleSlug = null): RedirectResponse
    {
        if ($redirect = $this->legacyProfileRedirect($request)) {
            return $redirect;
        }

        $user = $request->user();
        $this->authorize('updateOwnProfile', $user);

        $this->deleteMedia($user);

        return Redirect::to($this->profileUrl($roleSlug))->with('status', 'profile-image-removed');
    }

    public function image(Request $request, User $user): StreamedResponse
    {
        $this->authorize('view', $user);

        $media = $user->profileImage();
        if (! $media || ! Storage::disk('private')->exists($media->url)) {
            abort(404);
        }

        return Storage::disk('private')->response(
            $media->url,
            $media->original_filename,
            ['Cache-Control' => 'private, max-age=3600']
        );
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request, ?string $roleSlug = null): RedirectResponse
    {
        if ($redirect = $this->legacyProfileRedirect($request)) {
            return $redirect;
        }

        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        $this->authorize('delete', $user);

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    private function abortUnlessEligiblePatient(?User $user): void
    {
        abort_unless(
            $user?->hasRole('Patient') === true && $user->patientRecord()->count() === 1,
            403,
        );
    }

    private function profileUrl(?string $roleSlug): string
    {
        return $roleSlug
            ? route('role.profile', ['roleSlug' => $roleSlug])
            : AdminDashboardAccess::profileUrlFor(request()->user());
    }

    private function legacyProfileRedirect(Request $request): ?RedirectResponse
    {
        if (! $request->routeIs('profile.*')) {
            return null;
        }

        if (AdminDashboardAccess::isPatient($request->user())) {
            return null;
        }

        $role = AdminDashboardAccess::activeRole($request->user());

        return $role
            ? Redirect::to(route('role.profile', ['roleSlug' => AdminDashboardAccess::slugFor($role)]), 307)
            : null;
    }
}
