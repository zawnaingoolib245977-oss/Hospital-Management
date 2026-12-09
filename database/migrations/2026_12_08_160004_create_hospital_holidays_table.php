<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hospital_holidays', function (Blueprint $table) {
            $table->id();

            $table->date('holiday_date');
            $table->string('name');
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique('holiday_date', 'hospital_holidays_holiday_date_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hospital_holidays');
    }
};
