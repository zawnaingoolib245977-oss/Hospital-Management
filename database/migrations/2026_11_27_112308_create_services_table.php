<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();

            $table->string('service_code', 50)->unique();
            $table->string('service_name', 255);
            $table->text('description')->nullable();

            $table->decimal('standard_price', 12, 2)->default(0);

            $table->foreignId('category_option_id')
                ->nullable()
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index('service_name');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
