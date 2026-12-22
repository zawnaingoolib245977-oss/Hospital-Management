<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\UserManagementRequest;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Services\users;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class UserController extends Controller
{
    use AuthorizesRequests;

    private const HOSPITAL_ROLES = [
        'Hospital Admin',
        'Doctor',
        'Receptionist',
        'Accountant',
        'Pharmacist',
    ];

    public function __construct(private users $userService) {}

    public function index(Request $request): View|Response
    {
        $this->authorize('viewAny', User::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', 'integer', Rule::exists('roles', 'id')->where('guard_name', 'web')],
            'status' => ['nullable', Rule::in(['1', '0'])],
            'email_status' => ['nullable', Rule::in(['verified', 'pending'])],
            'sort' => ['nullable', Rule::in(['name', 'email', 'is_active', 'created_at', 'roles_count'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $viewData = [
            'users' => $this->userService->paginateForAdministration($filters),
            'roles' => $request->ajax()
                ? collect()
                : $this->filterableRoles(),
            'filters' => $filters,
        ];

        if (! $request->ajax()) {
            $viewData['stats'] = [
                'total' => User::query()->count(),
                'active' => User::query()->where('is_active', true)->count(),
                'inactive' => User::query()->where('is_active', false)->count(),
                'staff' => User::query()
                    ->whereHas('roles', fn ($query) => $query
                        ->where('guard_name', 'web')
                        ->whereIn('name', self::HOSPITAL_ROLES))
                    ->count(),
            ];
        }

        return $request->ajax()
            ? response()->view('users.partials.results', $viewData)
            : view('users.index', $viewData);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users.create', [
            'roles' => $this->assignableRoles(),
            'unlinkedStaffByRole' => $this->unlinkedStaffByRole(),
            'staffRoleIds' => $this->assignableRoles()
                ->whereIn('name', ['Doctor', 'Receptionist', 'Accountant', 'Pharmacist'])
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->all(),
        ]);
    }

    public function store(UserManagementRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $result = $this->userService->createForAdministration($request->validated());

        return redirect()
            ->route('role.users.create')
            ->with('success', 'User account created successfully.')
            ->with('temporary_password', $result['temporary_password']);
    }

    public function recoverAccountForm(): View
    {
        $this->authorize('recoverStaffAccount', User::class);

        return view('users.recover-account', [
            'staffAccounts' => $this->userService->recoverableStaffAccounts(),
        ]);
    }

    public function recoverAccount(Request $request): RedirectResponse
    {
        $this->authorize('recoverStaffAccount', User::class);

        $staffId = (int) $request->input('staff_id');
        $linkedUserId = Staff::query()->whereKey($staffId)->value('user_id');
        $validated = $request->validate([
            'staff_id' => ['required', 'integer', Rule::exists('staff', 'id')->whereNotNull('user_id')],
            'email' => [
                'required', 'string', 'lowercase', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($linkedUserId),
            ],
        ]);
        $validated['email'] = Str::lower(trim($validated['email']));

        $result = $this->userService->recoverStaffAccount((int) $validated['staff_id'], $validated['email']);

        return redirect()
            ->route('role.users.recover-account')
            ->with('success', 'Staff account recovered. A welcome email was sent to the updated address.')
            ->with('temporary_password', $result['temporary_password']);
    }

    public function show(string $roleSlug, User $user): View
    {
        $this->authorize('view', $user);

        return view('users.show', [
            'user' => $this->userService->loadForAdministration($user),
        ]);
    }

    public function edit(string $roleSlug, User $user): View
    {
        $this->authorize('update', $user);

        $user = $this->userService->loadForAdministration($user)->loadMissing('staff.role');

        return view('users.edit', [
            'user' => $user,
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function update(
        UserManagementRequest $request,
        string $roleSlug,
        User $user
    ): RedirectResponse {
        $this->authorize('update', $user);

        $this->userService->updateForAdministration($user, $request->validated());

        return redirect()
            ->route('role.users.show', ['user' => $user])
            ->with('success', 'User updated.');
    }

    public function destroy(string $roleSlug, User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $this->userService->deleteForAdministration($user);

        return redirect()
            ->route('role.users.index')
            ->with('success', 'User deleted.');
    }

    public function activate(string $roleSlug, User $user): RedirectResponse
    {
        $this->authorize('manageStatus', $user);
        if (! $user->is_active) {
            $user->forceFill(['is_active' => true])->save();
            $message = 'User account activated successfully.';
        } else {
            $message = 'User account is already active.';
        }

        return redirect()->route('role.users.index', ['roleSlug' => $roleSlug])
            ->with('success', $message);
    }

    public function deactivate(string $roleSlug, User $user): RedirectResponse
    {
        $this->authorize('manageStatus', $user);
        if ($user->is_active) {
            $user->forceFill(['is_active' => false])->save();
            $message = 'User account deactivated successfully.';
        } else {
            $message = 'User account is already inactive.';
        }

        return redirect()->route('role.users.index', ['roleSlug' => $roleSlug])
            ->with('success', $message);
    }



    /**
     * Return only roles the current administrator is allowed to assign.
     */
    private function assignableRoles(): Collection
    {
        $query = Role::query()
            ->where('guard_name', 'web')
            ->whereIn('name', self::HOSPITAL_ROLES)
            ->withCount('permissions')
            ->orderBy('name');

        return $query->get();
    }

    /**
     * Roles available in the User Management filter (includes Patient for filtering).
     */
    private function filterableRoles(): Collection
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->whereIn('name', [...self::HOSPITAL_ROLES, 'Patient'])
            ->withCount('permissions')
            ->orderBy('name')
            ->get();
    }

    private function unlinkedStaffByRole(): array
    {
        $doctorRoleId = Role::query()
            ->where('guard_name', 'web')
            ->where('name', 'Doctor')
            ->value('id');

        $staffRoles = Staff::query()
            ->whereNull('user_id')
            ->where(function ($query) use ($doctorRoleId) {
                $query->whereHas('role', fn ($roleQuery) => $roleQuery
                    ->where('guard_name', 'web')
                    ->whereIn('name', ['Doctor', 'Receptionist', 'Accountant', 'Pharmacist']))
                    ->orWhere(function ($legacyQuery) {
                        $legacyQuery->whereNull('role_id')
                            ->whereHas('doctorProfile');
                    });
            })
            ->with(['role:id,name', 'doctorProfile:id,staff_id'])
            ->orderBy('full_name')
            ->orderBy('employee_code')
            ->get(['id', 'role_id', 'full_name', 'employee_code']);

        $grouped = [];

        foreach ($staffRoles as $staff) {
            $roleId = $staff->role_id;

            if ($roleId === null && $staff->doctorProfile !== null) {
                $roleId = $doctorRoleId;
            }

            if ($roleId !== null) {
                $grouped[(string) $roleId][] = $staff;
            }
        }

        return $grouped;
    }
}
