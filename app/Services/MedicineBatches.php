<?php

namespace App\Services;

use App\Contracts\MedicineBatchInterface;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Request;

class MedicineBatches extends Common
{
    public function __construct(protected MedicineBatchInterface $batch)
    {
        parent::__construct($batch);
    }

    public function allByRole(?string $role = null)
    {
        $query = $this->batch->query()->with('medicine');

        if (Request::filled('search')) {
            $search = trim((string) Request::input('search'));
            $query->where(function ($query) use ($search): void {
                $query->where('batch_number', 'like', "%{$search}%")
                    ->orWhereHas('medicine', function ($medicine) use ($search): void {
                        $medicine->where('medicine_name', 'like', "%{$search}%")
                            ->orWhere('medicine_code', 'like', "%{$search}%")
                            ->orWhere('generic_name', 'like', "%{$search}%");
                    });
            });
        }

        if (Request::filled('medicine')) {
            $query->where('medicine_id', Request::integer('medicine'));
        }

        if (Request::filled('expiry_status')) {
            $today = now()->toDateString();
            $urgentEnd = now()->addDays(30)->toDateString();
            $warningEnd = now()->addDays(90)->toDateString();

            match (Request::input('expiry_status')) {
                'expired' => $query->whereDate('expiry_date', '<', $today),
                'urgent' => $query->whereDate('expiry_date', '>=', $today)
                    ->whereDate('expiry_date', '<=', $urgentEnd),
                'warning' => $query->whereDate('expiry_date', '>', $urgentEnd)
                    ->whereDate('expiry_date', '<=', $warningEnd),
                'safe' => $query->whereDate('expiry_date', '>', $warningEnd),
                default => null,
            };
        }

        return $query->latest('expiry_date')->latest('id')->paginate(10)->withQueryString();
    }

    public function getIndexData(): array
    {
        $batches = $this->batch->getModelInstance()->newQuery();
        $today = now()->startOfDay();

        return [
            'medicines' => Medicine::query()->orderBy('medicine_name')->get(['id', 'medicine_name', 'medicine_code']),
            'totalBatches' => (clone $batches)->count(),
            'expiredBatches' => (clone $batches)->whereDate('expiry_date', '<', $today)->count(),
            'urgentBatches' => (clone $batches)
                ->whereDate('expiry_date', '>=', $today)
                ->whereDate('expiry_date', '<=', $today->copy()->addDays(30))
                ->count(),
            'warningBatches' => (clone $batches)
                ->whereDate('expiry_date', '>', $today->copy()->addDays(30))
                ->whereDate('expiry_date', '<=', $today->copy()->addDays(90))
                ->count(),
        ];
    }

    public function findById(int $id): MedicineBatch
    {
        return $this->batch->query()
            ->with(['medicine', 'dispensingItems'])
            ->findOrFail($id);
    }

    public function expiryClassification(MedicineBatch $batch): array
    {
        $expiry = Carbon::parse($batch->expiry_date)->startOfDay();
        $today = now()->startOfDay();

        if ($expiry->lt($today)) {
            return ['key' => 'expired', 'label' => 'Expired'];
        }

        $days = (int) $today->diffInDays($expiry, false);

        if ($days <= 30) {
            return ['key' => 'urgent', 'label' => 'Urgent'];
        }

        if ($days <= 90) {
            return ['key' => 'warning', 'label' => 'Warning'];
        }

        return ['key' => 'safe', 'label' => 'Safe'];
    }

    public function create(array $data): Model
    {
        return $this->batch->create($data);
    }

    public function update(int $id, array $data): Model
    {
        return $this->batch->update($id, $data);
    }
}
