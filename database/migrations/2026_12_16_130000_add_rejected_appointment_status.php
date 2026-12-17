<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->timestamp('rejected_at')->nullable()->after('cancelled_by');
            $table->foreignId('rejected_by')->nullable()->after('rejected_at')->constrained('users')->restrictOnDelete();
            $table->text('rejection_reason')->nullable()->after('rejected_by');
        });

        $categoryId = DB::table('master_data_categories')->where('key', 'appointment-status')->value('id');

        if ($categoryId !== null) {
            $now = now();
            DB::table('master_data_items')->insertOrIgnore([
                'master_data_category_id' => $categoryId,
                'key' => 'rejected',
                'value' => 'Rejected',
                'label' => 'Rejected',
                'description' => null,
                'sort_order' => (int) DB::table('master_data_items')->where('master_data_category_id', $categoryId)->max('sort_order') + 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        $categoryId = DB::table('master_data_categories')->where('key', 'appointment-status')->value('id');
        $rejectedId = $categoryId === null ? null : DB::table('master_data_items')
            ->where('master_data_category_id', $categoryId)
            ->where('key', 'rejected')
            ->value('id');

        if ($rejectedId !== null && ! DB::table('appointments')->where('status_option_id', $rejectedId)->exists()
            && ! DB::table('appointment_status_histories')->where('to_status_option_id', $rejectedId)->exists()
        ) {
            DB::table('master_data_items')->where('id', $rejectedId)->delete();
        }

        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('rejected_by');
            $table->dropColumn(['rejected_at', 'rejection_reason']);
        });
    }
};
