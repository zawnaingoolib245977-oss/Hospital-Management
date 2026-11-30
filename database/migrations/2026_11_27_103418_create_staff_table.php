<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('employee_code', 50)->unique();

            $table->foreignId('department_id')
                ->nullable()
                ->constrained('departments')
                ->restrictOnDelete();

            $table->string('phone', 30)->nullable();
            $table->date('date_of_birth')->nullable();

            $table->foreignId('gender_option_id')
                ->nullable()
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->foreignId('residential_address_id')
                ->nullable()
                ->constrained('addresses')
                ->restrictOnDelete();

            $table->date('hire_date')->nullable();

            $table->foreignId('employment_status_option_id')
                ->nullable()
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff');
    }
};