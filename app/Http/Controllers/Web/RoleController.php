<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\rolesRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Services\roles;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected roles $roleService) {}

    /**
     * Display the role list.
     */
    public function index(Request $request): View|Response
    {
        $this->authorize('viewAny', Role::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'sort' => [
                'nullable',
                Rule::in([
                    'name',
                    'users_count',
                    'permissions_count',
                ]),
            ],
            'direction' => [
                'nullable',
                Rule::in(['asc', 'desc']),
            ],
        ]);

        $viewData = [
            'roles' => $this->roleService->paginateWithPermissions($filters),
            'filters' => $filters,
        ];

        return $request->ajax()
            ? response()->view('roles.partials.results', $viewData)
            : view('roles.index', $viewData);
    }

    /**
     * Show the create role form.
     */
    public function create(string $roleSlug): View
    {
        $this->authorize('create', Role::class);

        return view('roles.create', [
            'permissions' => $this->availablePermissions(request()->user()),
        ]);
    }

    /**
     * Store a newly created role.
     */
    public function store(rolesRequest $request, string $roleSlug): RedirectResponse
    {
        $this->authorize('create', Role::class);

        $this->roleService->createWithPermissions(
            $request->validated(),
            $request->user()
        );

        return redirect()
            ->route('role.roles.index', ['roleSlug' => $roleSlug])
            ->with('success', 'Role created.');
    }

    /**
     * Show the edit role form.
     */
    public function edit(string $roleSlug, Role $role): View
    {
        $this->authorize('update', $role);

        return view('roles.edit', [
            'role' => $role->load('permissions'),
            'permissions' => $this->availablePermissions(request()->user()),
        ]);
    }

    /**
     * Update an existing role.
     */
    public function update(
        rolesRequest $request,
        string $roleSlug,
        Role $role
    ): RedirectResponse {
        $this->authorize('update', $role);

        $this->roleService->updateWithPermissions(
            $role,
            $request->validated(),
            $request->user()
        );

        return redirect()
            ->route('role.roles.index', ['roleSlug' => $roleSlug])
            ->with('success', 'Role updated.');
    }

    /**
     * Delete a role.
     */
    public function destroy(
        string $roleSlug,
        Role $role
    ): RedirectResponse {
        $this->authorize('delete', $role);

        $this->roleService->deleteRole(
            $role,
            request()->user()
        );

        return redirect()
            ->route('role.roles.index', ['roleSlug' => $roleSlug])
            ->with('success', 'Role deleted.');
    }

    /**
     * Get permissions available to the current user.
     */
    private function availablePermissions($user)
    {
        $query = Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name');

        if (! AdminDashboardAccess::isSuperAdmin($user)) {
            $query->whereIn(
                'id',
                $user->getAllPermissions()->modelKeys()
            );
        }

        return $query->get();
    }
}
