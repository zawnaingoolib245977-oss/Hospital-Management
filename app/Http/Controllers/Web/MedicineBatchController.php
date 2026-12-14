<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\MedicineBatchesRequest;
use App\Models\MedicineBatch;
use App\Services\MedicineBatches;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MedicineBatchController extends Controller
{
    public function __construct(private MedicineBatches $batches)
    {
        parent::__construct($this->batches);
    }

    public function index(): View
    {
        $this->authorize('viewAny', MedicineBatch::class);

        $data = $this->batches->getIndexData();
        $data['batches'] = $this->batches->allByRole(current_role());

        return view('medicine-batches.index', $data);
    }

    public function createPage(): View
    {
        $this->authorize('create', MedicineBatch::class);

        return view('medicine-batches.create', $this->batches->getIndexData());
    }

    public function store(Request $request, ?string $roleSlug = null): RedirectResponse
    {
        $this->authorize('create', MedicineBatch::class);

        $batch = $this->batches->create(app(MedicineBatchesRequest::class)->validated());

        return redirect()
            ->route('role.medicine-batches.show', [
                'roleSlug' => $roleSlug,
                'batch' => $batch->getKey(),
            ])
            ->with('success', 'Medicine batch created successfully.');
    }

    public function show($id = null, $batch = null): View
    {
        $routeBatch = request()->route('batch');

        if ($routeBatch instanceof MedicineBatch) {
            $batch = $routeBatch;
        } elseif ($batch instanceof MedicineBatch) {
            // Direct controller compatibility.
        } elseif (is_numeric($routeBatch)) {
            $batch = MedicineBatch::findOrFail((int) $routeBatch);
        } else {
            abort(404);
        }

        $batch = $this->batches->findById((int) $batch->getKey());
        $this->authorize('view', $batch);

        return view('medicine-batches.show', [
            'batch' => $batch,
            'expiry' => $this->batches->expiryClassification($batch),
        ]);
    }

    public function editPage($id = null): View
    {
        $routeBatch = request()->route('batch');
        $batch = $routeBatch instanceof MedicineBatch
            ? $routeBatch
            : MedicineBatch::findOrFail((int) ($routeBatch ?? $id));

        $batch = $this->batches->findById((int) $batch->getKey());
        $this->authorize('update', $batch);

        return view('medicine-batches.edit', array_merge(
            $this->batches->getIndexData(),
            [
                'batch' => $batch,
                'data' => $batch,
                'expiry' => $this->batches->expiryClassification($batch),
            ]
        ));
    }

    public function update(Request $request, $roleSlug = null, $batch = null): RedirectResponse
    {
        $routeBatch = request()->route('batch');

        if ($routeBatch instanceof MedicineBatch) {
            $batch = $routeBatch;
        } elseif ($batch instanceof MedicineBatch) {
            // Explicit route model binding.
        } elseif (is_numeric($routeBatch)) {
            $batch = MedicineBatch::findOrFail((int) $routeBatch);
        } else {
            abort(404);
        }

        $this->authorize('update', $batch);
        $this->batches->update((int) $batch->getKey(), app(MedicineBatchesRequest::class)->validated());

        return redirect()
            ->route('role.medicine-batches.show', [
                'roleSlug' => $roleSlug,
                'batch' => $batch->getKey(),
            ])
            ->with('success', 'Medicine batch updated successfully.');
    }
}
