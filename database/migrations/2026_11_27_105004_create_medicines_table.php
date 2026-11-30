
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicines', function (Blueprint $table) {
            $table->id();

            $table->string('medicine_code', 50)->unique();
            $table->string('medicine_name', 255);
            $table->string('generic_name', 255)->nullable();
            $table->string('brand_name', 150)->nullable();

            $table->string('category', 100)->nullable();
            $table->string('dosage_form', 100)->nullable();
            $table->string('strength', 100)->nullable();

            $table->string('unit_of_measure', 50);

            $table->decimal('reorder_level', 12, 3)->default(0);

            $table->text('description')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index('medicine_name');
            $table->index('generic_name');
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medicines');
    }
};
