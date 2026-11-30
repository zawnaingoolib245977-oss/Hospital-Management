<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispensings', function (Blueprint $table) {
            $table->id();

            $table->string('dispensing_code', 50)->unique();

            $table->foreignId('prescription_id')
                ->unique()
                ->constrained('prescriptions')
                ->restrictOnDelete();

            $table->dateTime('dispensed_at');

            $table->foreignId('status_option_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->foreignId('dispensed_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index('dispensed_at');
            $table->index('dispensed_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispensings');
    }
};
