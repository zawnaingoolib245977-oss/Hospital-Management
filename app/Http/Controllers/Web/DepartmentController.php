<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\DepartmentsRequest;
use App\Models\Department;
use App\Services\Departments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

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

    public function show($id = null, $department = null): View
    {
        $department = $department instanceof Department
            ? $department
            : ($id instanceof Department ? $id : Department::findOrFail((int) ($department ?? $id)));

        $department = $this->departments->findById((int) $department->getKey());

        $this->authorize('view', $department);

        return view('departments.show', [
            'department' => $department,
        ]);
    }

    public function editPage($id = null): View
    {
        $department = request()->route('department');
        $department = $department instanceof Department
            ? $department
            : Department::findOrFail((int) ($department ?? $id));

        $department = $this->departments->findById((int) $department->getKey());

        $this->authorize('update', $department);

        return view('departments.edit', array_merge(
            $this->departments->getIndexData(),
            ['department' => $department, 'data' => $department]
        ));
    }

    public function update(Request $request, $roleSlug = null, $department = null): RedirectResponse
    {
        $department = request()->route('department');
        $department = $department instanceof Department
            ? $department
            : Department::findOrFail((int) $department);

        $this->authorize('update', $department);

        $validated = app(DepartmentsRequest::class)->validated();

        $this->departments->update(
            (int) $department->getKey(),
            $validated
        );

        return redirect()
            ->route('role.departments.show', [
                'roleSlug' => $roleSlug,
                'department' => $department->getKey(),
            ])
            ->with('success', 'Department updated successfully.');
    }
}
