<?php

namespace App\Services;

use App\Contracts\MedicineInterface;
use App\Models\Medicine;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;

class Medicines extends Common
{
    public function __construct(protected MedicineInterface $medicine)
    {
        parent::__construct($medicine);
    }

    public function allByRole(?string $role = null)
    {
        $query = $this->medicine->query()
            ->with(['batches']);

        if (Request::filled('search')) {
            $search = trim((string) Request::input('search'));

            $query->where(function ($query) use ($search): void {
                $query->where('medicine_code', 'like', "%{$search}%")
                    ->orWhere('medicine_name', 'like', "%{$search}%")
                    ->orWhere('generic_name', 'like', "%{$search}%")
                    ->orWhere('brand_name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('dosage_form', 'like', "%{$search}%");
            });
        }

        if (Request::filled('category')) {
            $query->where('category', Request::input('category'));
        }

        if (Request::filled('status')) {
            $query->where('is_active', Request::input('status') === 'active');
        }

        return $query->latest('id')->paginate(10)->withQueryString();
    }

    public function getIndexData(): array
    {
        $medicines = $this->medicine->getModelInstance()->newQuery();

        return [
            'totalMedicines' => (clone $medicines)->count(),
            'activeMedicines' => (clone $medicines)->where('is_active', true)->count(),
            'inactiveMedicines' => (clone $medicines)->where('is_active', false)->count(),
        ];
    }

    public function findById(int $id)
    {
        return $this->medicine->query()
            ->with(['batches', 'prescriptionItems'])
            ->findOrFail($id);
    }

    public function create(array $data): Model
    {
        return DB::transaction(function () use ($data): Medicine {
            $data['medicine_code'] = $this->generateMedicineCode();
            $data['is_active'] = array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : true;

            unset($data['medicine_code_confirmation']);

            return $this->medicine->create($data);
        });
    }

    public function update(int $id, array $data): Model
    {
        return DB::transaction(function () use ($id, $data): Medicine {
            unset($data['medicine_code']);

            if (array_key_exists('is_active', $data)) {
                $data['is_active'] = (bool) $data['is_active'];
            }

            $medicine = $this->medicine->query()->findOrFail($id);
            $medicine->update($data);

            return $medicine->refresh()->load(['batches', 'prescriptionItems']);
        });
    }

    private function generateMedicineCode(): string
    {
        do {
            $code = 'MED-' . Str::upper(Str::random(8));
        } while ($this->medicine->query()->where('medicine_code', $code)->exists());

        return $code;
    }
}
