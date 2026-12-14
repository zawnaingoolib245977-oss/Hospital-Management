<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\MedicinesRequest;
use App\Models\Medicine;
use App\Services\Medicines;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MedicineController extends Controller
{
    public function __construct(private Medicines $medicines)
    {
        parent::__construct($this->medicines);
    }

    public function index(): View
    {
        $this->authorize('viewAny', Medicine::class);

        $data = $this->medicines->getIndexData();
        $data['medicines'] = $this->medicines->allByRole(current_role());
        $data['categories'] = Medicine::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('medicines.index', $data);
    }

    public function createPage(): View
    {
        $this->authorize('create', Medicine::class);

        return view('medicines.create', $this->medicines->getIndexData());
    }

    public function store(\Illuminate\Http\Request $request, ?string $roleSlug = null): RedirectResponse
    {
        $this->authorize('create', Medicine::class);

        $medicine = $this->medicines->create(app(MedicinesRequest::class)->validated());

        return redirect()
            ->route('role.medicines.show', ['roleSlug' => $roleSlug, 'medicine' => $medicine->getKey()])
            ->with('success', 'Medicine created successfully.');
    }

    public function show($id = null, $medicine = null): View
    {
        $routeMedicine = request()->route('medicine');

        if ($routeMedicine instanceof Medicine) {
            $medicine = $routeMedicine;
        } elseif ($medicine instanceof Medicine) {
            // Compatibility for direct controller calls.
        } elseif (is_numeric($routeMedicine)) {
            $medicine = Medicine::findOrFail((int) $routeMedicine);
        } else {
            abort(404);
        }

        $medicine = $this->medicines->findById((int) $medicine->getKey());
        $this->authorize('view', $medicine);

        return view('medicines.show', ['medicine' => $medicine]);
    }

    public function editPage($id = null): View
    {
        $medicine = request()->route('medicine');
        $medicine = $medicine instanceof Medicine
            ? $medicine
            : ($id instanceof Medicine ? $id : Medicine::findOrFail((int) ($medicine ?? $id)));

        $medicine = $this->medicines->findById((int) $medicine->getKey());
        $this->authorize('update', $medicine);

        return view('medicines.edit', array_merge(
            $this->medicines->getIndexData(),
            ['medicine' => $medicine, 'data' => $medicine]
        ));
    }

    public function update(\Illuminate\Http\Request $request, $roleSlug = null, $medicine = null): RedirectResponse
    {
        $routeMedicine = request()->route('medicine');

        if ($routeMedicine instanceof Medicine) {
            $medicine = $routeMedicine;
        } elseif ($medicine instanceof Medicine) {
            // Explicit route model binding.
        } elseif (is_numeric($routeMedicine)) {
            $medicine = Medicine::findOrFail((int) $routeMedicine);
        } else {
            abort(404);
        }

        $this->authorize('update', $medicine);
        $this->medicines->update((int) $medicine->getKey(), app(MedicinesRequest::class)->validated());

        return redirect()
            ->route('role.medicines.show', ['roleSlug' => $roleSlug, 'medicine' => $medicine->getKey()])
            ->with('success', 'Medicine updated successfully.');
    }

    public function deactivate(string $roleSlug, Medicine $medicine): RedirectResponse
    {
        $this->authorize('update', $medicine);

        $this->medicines->update((int) $medicine->getKey(), ['is_active' => false]);

        return redirect()
            ->route('role.medicines.show', ['roleSlug' => $roleSlug, 'medicine' => $medicine->getKey()])
            ->with('success', 'Medicine deactivated successfully.');
    }

    public function reactivate(string $roleSlug, Medicine $medicine): RedirectResponse
    {
        $this->authorize('update', $medicine);

        $this->medicines->update((int) $medicine->getKey(), ['is_active' => true]);

        return redirect()
            ->route('role.medicines.show', ['roleSlug' => $roleSlug, 'medicine' => $medicine->getKey()])
            ->with('success', 'Medicine reactivated successfully.');
    }
}
