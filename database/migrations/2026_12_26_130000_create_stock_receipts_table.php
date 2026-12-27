<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Photos of supplier delivery receipts, attached to the day the stock was added. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('stock_receipts')) {
            return;
        }

        Schema::create('stock_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_sheet_id')->constrained('daily_sheets')->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->string('mime_type')->nullable();
            $table->string('supplier')->nullable();
            $table->decimal('amount', 12, 2)->nullable();
            $table->string('note')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_receipts');
    }
};
