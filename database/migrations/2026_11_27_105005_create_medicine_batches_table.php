
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicine_batches', function (Blueprint $table) {
            $table->id();

            $table->foreignId('medicine_id')
                ->constrained('medicines')
                ->restrictOnDelete();

            $table->string('batch_number', 100);

            $table->date('manufacturing_date')->nullable();
            $table->date('expiry_date');

            $table->decimal('purchase_price', 12, 2)->default(0);
            $table->decimal('selling_price', 12, 2)->default(0);

            $table->decimal('quantity_received', 12, 3)->default(0);
            $table->decimal('quantity_remaining', 12, 3)->default(0);

            $table->timestamps();

            $table->unique(['medicine_id', 'batch_number']);
            $table->index('expiry_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medicine_batches');
    }
};
