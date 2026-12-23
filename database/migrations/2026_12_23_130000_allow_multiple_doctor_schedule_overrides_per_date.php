<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctor_schedule_overrides', function (Blueprint $table): void {
            $table->index(['doctor_profile_id', 'date'], 'doctor_schedule_overrides_doctor_date_index');
        });

        Schema::table('doctor_schedule_overrides', function (Blueprint $table): void {
            $table->dropUnique('doctor_schedule_overrides_doctor_date_unique');
        });
    }

    public function down(): void
    {
        $hasMultipleOverrides = DB::table('doctor_schedule_overrides')
            ->select('doctor_profile_id', 'date')
            ->groupBy('doctor_profile_id', 'date')
            ->havingRaw('COUNT(*) > 1')
            ->exists();
        if ($hasMultipleOverrides) {
            throw new \RuntimeException('Cannot restore the one-override-per-date index while multiple schedule overrides exist. No records were changed.');
        }

        Schema::table('doctor_schedule_overrides', function (Blueprint $table): void {
            $table->unique(['doctor_profile_id', 'date'], 'doctor_schedule_overrides_doctor_date_unique');
        });

        Schema::table('doctor_schedule_overrides', function (Blueprint $table): void {
            $table->dropIndex('doctor_schedule_overrides_doctor_date_index');
        });
    }
};
