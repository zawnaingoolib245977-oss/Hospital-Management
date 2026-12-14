<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guest_appointment_pending_bookings', function (Blueprint $table) {
            $table->string('review_status', 20)->default('pending')->after('match_status');
            $table->timestamp('review_expires_at')->nullable()->after('expires_at');
            $table->timestamp('reviewed_at')->nullable()->after('review_expires_at');
            $table->unsignedBigInteger('reviewed_by')->nullable()->after('reviewed_at');
            $table->text('rejection_reason')->nullable()->after('reviewed_by');

            $table->index(['review_status', 'review_expires_at'], 'guest_pending_review_status_expiry_index');

            $table->foreign('reviewed_by', 'guest_pending_reviewed_by_foreign')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });

        DB::table('guest_appointment_pending_bookings')
            ->select(['id', 'otp_verified_at', 'expires_at'])
            ->orderBy('id')
            ->chunkById(100, function ($pendingRequests): void {
                foreach ($pendingRequests as $pendingRequest) {
                    $base = $pendingRequest->otp_verified_at
                        ? CarbonImmutable::parse($pendingRequest->otp_verified_at)
                        : ($pendingRequest->expires_at
                            ? CarbonImmutable::parse($pendingRequest->expires_at)
                            : now());

                    DB::table('guest_appointment_pending_bookings')
                        ->where('id', $pendingRequest->id)
                        ->update([
                            'review_status' => 'pending',
                            'review_expires_at' => $base->addDays(30),
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('guest_appointment_pending_bookings', function (Blueprint $table) {
            $table->dropForeign('guest_pending_reviewed_by_foreign');
            $table->dropIndex('guest_pending_review_status_expiry_index');
            $table->dropColumn([
                'review_status',
                'review_expires_at',
                'reviewed_at',
                'reviewed_by',
                'rejection_reason',
            ]);
        });
    }
};
