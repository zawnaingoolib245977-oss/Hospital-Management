<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_profiles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('staff_id')
                ->unique()
                ->constrained('staff')
                ->restrictOnDelete();

            $table->string('license_number', 100)->unique();
            $table->string('specialization', 150)->nullable();
            $table->text('qualification')->nullable();
            $table->decimal('consultation_fee', 10, 2)->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_profiles');
    }
};