<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_patient_email_match_locks', function (Blueprint $table): void {
            $table->char('email_hmac', 64)->primary();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_patient_email_match_locks');
    }
};
