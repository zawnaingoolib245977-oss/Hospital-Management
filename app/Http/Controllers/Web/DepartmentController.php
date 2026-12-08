<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Services\Departments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    protected $departments;

    public function __construct(Departments $departments)
    {
        $this->departments = $departments;

        parent::__construct($this->departments);
    }

    public function destroy($id = null)
    {
        abort(404);
    }

    public function deactivate(Request $request, string $roleSlug, Department $department): RedirectResponse
    {
        $this->authorize('update', $department);

        if ($department->isActive()) {
            $this->departments->setStatus($department, 'inactive');
            $message = 'Department deactivated successfully.';
        } else {
            $message = 'Department is already inactive.';
        }

        return redirect()
            ->route('role.departments.index', ['roleSlug' => $roleSlug])
            ->with('success', $message);
    }

    public function reactivate(Request $request, string $roleSlug, Department $department): RedirectResponse
    {
        $this->authorize('update', $department);

        if (! $department->isActive()) {
            $this->departments->setStatus($department, 'active');
            $message = 'Department reactivated successfully.';
        } else {
            $message = 'Department is already active.';
        }

        return redirect()
            ->route('role.departments.index', ['roleSlug' => $roleSlug])
            ->with('success', $message);
    }
}