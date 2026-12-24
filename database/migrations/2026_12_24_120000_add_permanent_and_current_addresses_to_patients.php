<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table): void {
            $table->foreignId('permanent_address_id')->nullable()->after('residential_address_id')->constrained('addresses')->restrictOnDelete();
            $table->foreignId('current_address_id')->nullable()->after('permanent_address_id')->constrained('addresses')->restrictOnDelete();
        });

        DB::table('patients')->whereNotNull('residential_address_id')->update([
            'permanent_address_id' => DB::raw('residential_address_id'),
            'current_address_id' => DB::raw('residential_address_id'),
        ]);
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('current_address_id');
            $table->dropConstrainedForeignId('permanent_address_id');
        });
    }
};
