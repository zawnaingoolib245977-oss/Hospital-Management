<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultations', function (Blueprint $table): void {
            $table->decimal('consultation_fee', 10, 2)->nullable()->after('doctor_profile_id');
        });

        DB::table('invoice_items')
            ->whereNotNull('consultation_id')
            ->orderBy('id')
            ->select(['consultation_id', 'unit_price'])
            ->chunk(500, function ($items): void {
                foreach ($items as $item) {
                    DB::table('consultations')->where('id', $item->consultation_id)
                        ->whereNull('consultation_fee')
                        ->update(['consultation_fee' => $item->unit_price]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('consultations', function (Blueprint $table): void {
            $table->dropColumn('consultation_fee');
        });
    }
};
