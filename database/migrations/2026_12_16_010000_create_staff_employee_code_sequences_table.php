<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_employee_code_sequences', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedBigInteger('next_number');
        });

        $highestExistingNumber = DB::table('staff')->pluck('employee_code')->reduce(
            function (int $highest, string $code): int {
                if (preg_match('/^EMP-(\d+)$/', $code, $matches) === 1) {
                    return max($highest, (int) $matches[1]);
                }

                return $highest;
            },
            0,
        );

        DB::table('staff_employee_code_sequences')->insert([
            'id' => 1,
            'next_number' => $highestExistingNumber + 1,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_employee_code_sequences');
    }
};
