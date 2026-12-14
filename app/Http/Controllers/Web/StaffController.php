<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StaffManagementRequest;
use App\Models\Staff;
use App\Services\Staffs;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StaffController extends Controller
{
    protected $staffs;

    public function __construct(Staffs $staffs)
    {
        $this->staffs = $staffs;

        parent::__construct($this->staffs);
    }

    public function storeStaff(StaffManagementRequest $request, string $roleSlug): RedirectResponse
    {
        $this->authorize('create', Staff::class);

        $this->staffs->create($request->validated());

        return redirect()
            ->route('role.staff.index', ['roleSlug' => $roleSlug])
            ->with('success', 'Staff member created successfully.');
    }

    public function editStaff(string $roleSlug, Staff $staff): View
    {
        $this->authorize('update', $staff);

        $extraData = $this->staffs->getIndexData();

        return view('staff.edit', array_merge($extraData, ['staff' => $staff->load(['user.roles', 'role', 'department', 'employmentStatusOption'])]));
    }

    public function updateStaff(StaffManagementRequest $request, string $roleSlug, Staff $staff): RedirectResponse
    {
        $this->authorize('update', $staff);

        $this->staffs->update((int) $staff->getKey(), $request->validated());

        return redirect()
            ->route('role.staff.show', ['roleSlug' => $roleSlug, 'staff' => $staff->getKey()])
            ->with('success', 'Staff member updated successfully.');
    }

    public function destroy($id = null)
    {
        abort(404);
    }

    public function deactivate(string $roleSlug, Staff $staff): RedirectResponse
    {
        $this->authorize('update', $staff);

        $this->staffs->deactivate((int) $staff->getKey());

        return redirect()
            ->route('role.staff.index', ['roleSlug' => $roleSlug])
            ->with('success', 'Staff member deactivated.');
    }

    public function reactivate(string $roleSlug, Staff $staff): RedirectResponse
    {
        $this->authorize('update', $staff);

        $this->staffs->reactivate((int) $staff->getKey());

        return redirect()
            ->route('role.staff.index', ['roleSlug' => $roleSlug])
            ->with('success', 'Staff member reactivated.');
    }
}
