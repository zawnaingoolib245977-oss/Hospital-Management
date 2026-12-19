<?php

namespace App\Services;

use App\Models\Department;
use Closure;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DepartmentCodeGenerator
{
    private const LOCK_NAME = 'zenvora_department_code_sequence';

    /**
     * Serialize code allocation and the insert that consumes the code.
     *
     * @template T
     * @param Closure(string): T $create
     * @return T
     */
    public function withNextCode(Closure $create): mixed
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $hasSessionLock = false;

        if ($driver === 'mysql') {
            $result = $connection->selectOne('SELECT GET_LOCK(?, 10) AS acquired', [self::LOCK_NAME]);
            $hasSessionLock = (int) ($result->acquired ?? 0) === 1;

            if (! $hasSessionLock) {
                throw new RuntimeException('Unable to reserve the next department code. Please try again.');
            }
        }

        try {
            return DB::transaction(function () use ($create, $driver) {
                if ($driver === 'pgsql') {
                    DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', [self::LOCK_NAME]);
                }

                return $create($this->nextCode());
            });
        } finally {
            if ($hasSessionLock) {
                $connection->selectOne('SELECT RELEASE_LOCK(?) AS released', [self::LOCK_NAME]);
            }
        }
    }

    private function nextCode(): string
    {
        $highest = 0;

        foreach (Department::query()->pluck('department_code') as $code) {
            if (preg_match('/^DEPT-(\d+)$/i', (string) $code, $matches) === 1) {
                $highest = max($highest, (int) $matches[1]);
            }
        }

        return 'DEPT-'.str_pad((string) ($highest + 1), 3, '0', STR_PAD_LEFT);
    }
}
