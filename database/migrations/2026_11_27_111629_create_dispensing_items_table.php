
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispensing_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('dispensing_id')
                ->constrained('dispensings')
                ->restrictOnDelete();

            $table->foreignId('prescription_item_id')
                ->constrained('prescription_items')
                ->restrictOnDelete();

            $table->foreignId('medicine_id')
                ->constrained('medicines')
                ->restrictOnDelete();

            $table->foreignId('medicine_batch_id')
                ->constrained('medicine_batches')
                ->restrictOnDelete();

            $table->decimal('quantity_dispensed', 12, 3);

            $table->decimal('unit_price', 12, 2);

            $table->decimal('subtotal', 12, 2);

            $table->text('instructions')->nullable();

            $table->timestamps();

            $table->unique(
                ['dispensing_id', 'prescription_item_id', 'medicine_batch_id'],
                'dispensing_item_batch_unique'
            );

            $table->index('medicine_id');
            $table->index('medicine_batch_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispensing_items');
    }
};
