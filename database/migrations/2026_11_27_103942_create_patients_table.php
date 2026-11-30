<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();

            // Patient account (optional)
            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->constrained('users')
                ->restrictOnDelete();

            // Patient information
            $table->string('patient_code', 50)->unique();
            $table->string('full_name', 150);
            $table->date('date_of_birth')->nullable();

            $table->foreignId('gender_option_id')
                ->nullable()
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();

            // Address
            $table->foreignId('residential_address_id')
                ->nullable()
                ->constrained('addresses')
                ->restrictOnDelete();

            // Emergency contact
            $table->string('emergency_contact_name', 150)->nullable();
            $table->string('emergency_contact_phone', 30)->nullable();
            $table->string('emergency_contact_relationship', 50)->nullable();

            $table->timestamps();

            $table->index('full_name');
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
