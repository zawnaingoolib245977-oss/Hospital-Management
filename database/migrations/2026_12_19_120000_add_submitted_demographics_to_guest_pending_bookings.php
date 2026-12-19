<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guest_appointment_pending_bookings', function (Blueprint $table) {
            $table->text('submitted_demographics_encrypted')->nullable()->after('submitted_full_name');
        });
    }

    public function down(): void
    {
        Schema::table('guest_appointment_pending_bookings', function (Blueprint $table) {
            $table->dropColumn('submitted_demographics_encrypted');
        });
    }
};
