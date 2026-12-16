<?php

namespace App\Services;

use App\Models\Staff;
use Illuminate\Support\Facades\DB;
use LogicException;

class StaffEmployeeCodeGenerator
{
    public function next(): string
    {
        return DB::transaction(function (): string {
            $sequence = DB::table('staff_employee_code_sequences')
                ->where('id', 1)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                throw new LogicException('The staff employee code sequence has not been initialized.');
            }

            $highestExistingNumber = Staff::query()->pluck('employee_code')->reduce(
                function (int $highest, string $code): int {
                    if (preg_match('/^EMP-(\d+)$/', $code, $matches) === 1) {
                        return max($highest, (int) $matches[1]);
                    }

                    return $highest;
                },
                0,
            );

            $number = max((int) $sequence->next_number, $highestExistingNumber + 1);

            DB::table('staff_employee_code_sequences')
                ->where('id', 1)
                ->update(['next_number' => $number + 1]);

            return 'EMP-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
        });
    }
}
