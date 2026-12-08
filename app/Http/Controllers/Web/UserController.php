<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\UserManagementRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\users;
use App\Support\AdminDashboardAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    use AuthorizesRequests;

    private const SYSTEM_ROLES = [
        'super-admin',
        'user-administrator',
        'role-administrator',
        'permission-administrator',
    ];

    public function __construct(private users $userService) {}

    public function index(Request $request): View|Response
    {
        $this->authorize('viewAny', User::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', 'integer', Rule::exists('roles', 'id')->where('guard_name', 'web')],
            'verified' => ['nullable', 'in:verified,unverified'],
            'sort' => ['nullable', Rule::in(['name', 'email', 'email_verified_at', 'created_at', 'roles_count'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $viewData = [
            'users' => $this->userService->paginateForAdministration($filters),
            'roles' => $request->ajax()
                ? collect()
                : $this->assignableRoles(),
            'filters' => $filters,
        ];

        return $request->ajax()
            ? response()->view('users.partials.results', $viewData)
            : view('users.index', $viewData);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users.create', [
            'roles' => $this->assignableRoles(),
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

        return view('users.edit', [
            'user' => $this->userService->loadForAdministration($user),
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

    /**
     * Return only roles the current administrator is allowed to assign.
     */
    private function assignableRoles(): Collection
    {
        $user = request()->user();

        $query = Role::query()
            ->where('guard_name', 'web')
            ->withCount('permissions')
            ->orderBy('name');

        // Super Admin can manage system-level roles.
        if (AdminDashboardAccess::isSuperAdmin($user)) {
            return $query->get();
        }

        // Hospital Admin cannot assign system-level roles.
        $query->whereNotIn('name', self::SYSTEM_ROLES);

        // Only allow roles whose permissions are a subset
        // of the current administrator's permissions.
        $permissionIds = $user->getAllPermissions()->modelKeys();

        return $query
            ->whereDoesntHave(
                'permissions',
                fn ($permissions) => $permissions->whereNotIn(
                    'permissions.id',
                    $permissionIds
                )
            )
            ->get();
    }
}
