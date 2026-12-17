<?php

namespace Database\Seeders;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MedicineSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $medicineIds = [];

            foreach ($this->readCsv('zenvora_medicines_sample.csv') as $row) {
                $sourceId = $this->requiredValue($row, 'id');
                $medicine = Medicine::query()->updateOrCreate(
                    ['medicine_code' => $this->requiredValue($row, 'medicine_code')],
                    [
                        'medicine_name' => $this->requiredValue($row, 'medicine_name'),
                        'generic_name' => $row['generic_name'] ?? null,
                        'brand_name' => $row['brand_name'] ?? null,
                        'category' => $row['category'] ?? null,
                        'dosage_form' => $row['dosage_form'] ?? null,
                        'strength' => $row['strength'] ?? null,
                        'unit_of_measure' => $this->requiredValue($row, 'unit_of_measure'),
                        'reorder_level' => $this->requiredValue($row, 'reorder_level'),
                        'description' => $row['description'] ?? null,
                        'is_active' => $this->parseBoolean($row, 'is_active'),
                    ]
                );

                $medicineIds[$sourceId] = $medicine->getKey();
            }

            foreach ($this->readCsv('zenvora_medicine_batches_sample.csv') as $row) {
                $sourceMedicineId = $this->requiredValue($row, 'medicine_id');
                if (! isset($medicineIds[$sourceMedicineId])) {
                    throw new RuntimeException(
                        "Medicine batch references unknown medicine id [{$sourceMedicineId}]."
                    );
                }

                MedicineBatch::query()->updateOrCreate(
                    [
                        'medicine_id' => $medicineIds[$sourceMedicineId],
                        'batch_number' => $this->requiredValue($row, 'batch_number'),
                    ],
                    [
                        'manufacturing_date' => ($row['manufacturing_date'] ?? '') ?: null,
                        'expiry_date' => $this->requiredValue($row, 'expiry_date'),
                        'purchase_price' => $this->requiredValue($row, 'purchase_price'),
                        'selling_price' => $this->requiredValue($row, 'selling_price'),
                        'quantity_received' => $this->requiredValue($row, 'quantity_received'),
                        'quantity_remaining' => $this->requiredValue($row, 'quantity_remaining'),
                    ]
                );
            }
        });
    }

    /**
     * @return list<array<string, string>>
     */
    private function readCsv(string $filename): array
    {
        $path = database_path("seeders/data/{$filename}");
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException("Unable to open medicine seed file [{$path}].");
        }

        try {
            $headers = fgetcsv($handle, separator: ',', enclosure: '"', escape: '');
            if ($headers === false || $headers === []) {
                throw new RuntimeException("Medicine seed file [{$path}] is empty.");
            }

            $rows = [];
            while (($values = fgetcsv($handle, separator: ',', enclosure: '"', escape: '')) !== false) {
                if ($values === [null]) {
                    continue;
                }
                if (count($values) !== count($headers)) {
                    throw new RuntimeException("Medicine seed file [{$path}] has a malformed row.");
                }

                $row = array_combine($headers, $values);
                if ($row === false) {
                    throw new RuntimeException("Medicine seed file [{$path}] has invalid headers.");
                }

                $rows[] = $row;
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  array<string, string>  $row
     */
    private function requiredValue(array $row, string $key): string
    {
        $value = trim($row[$key] ?? '');
        if ($value === '') {
            throw new RuntimeException("Medicine seed row is missing required value [{$key}].");
        }

        return $value;
    }

    /**
     * @param  array<string, string>  $row
     */
    private function parseBoolean(array $row, string $key): bool
    {
        $value = filter_var($this->requiredValue($row, $key), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($value === null) {
            throw new RuntimeException("Medicine seed row has invalid boolean value [{$key}].");
        }

        return $value;
    }
}
