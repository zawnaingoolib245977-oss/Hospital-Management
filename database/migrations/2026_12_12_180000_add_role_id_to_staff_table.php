<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->foreignId('role_id')
                ->nullable()
                ->after('user_id')
                ->constrained('roles')
                ->restrictOnDelete();
        });

        $doctorRoleId = DB::table('roles')
            ->where('guard_name', 'web')
            ->where('name', 'Doctor')
            ->value('id');

        if ($doctorRoleId !== null) {
            DB::table('staff')
                ->whereIn('id', DB::table('doctor_profiles')->pluck('staff_id'))
                ->update(['role_id' => $doctorRoleId]);
        }
    }

    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
        });

        Schema::table('staff', function (Blueprint $table) {
            $table->dropColumn('role_id');
        });
    }
};
