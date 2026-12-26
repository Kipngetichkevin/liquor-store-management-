<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            // The migration before this one already adds the column on a new install.
            if (!Schema::hasColumn('sale_items', 'subtotal')) {
                $table->decimal('subtotal', 12, 2)->default(0)->after('unit_price');
            }
        });
    }

    public function down(): void
    {
        // The migration before this one removes the column.
    }
};