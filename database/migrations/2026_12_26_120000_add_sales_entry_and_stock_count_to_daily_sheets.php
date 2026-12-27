<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Daily sheet v2: the attendant types what she SOLD; closing stock is worked out.
 * Once a week (count day) she also counts the shelf, and the difference is recorded as missing stock.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_sheet_items', function (Blueprint $table) {
            if (! Schema::hasColumn('daily_sheet_items', 'counted_qty')) {
                $table->integer('counted_qty')->nullable()->after('closing_qty');
            }
            if (! Schema::hasColumn('daily_sheet_items', 'variance_qty')) {
                $table->integer('variance_qty')->nullable()->after('counted_qty');
            }
        });

        // Same order as the Google stock sheet
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'sort_order')) {
                $table->integer('sort_order')->default(0);
            }
        });

        Schema::table('daily_sheets', function (Blueprint $table) {
            if (! Schema::hasColumn('daily_sheets', 'is_count_day')) {
                $table->boolean('is_count_day')->default(false)->after('status');
            }
            if (! Schema::hasColumn('daily_sheets', 'missing_value')) {
                $table->decimal('missing_value', 12, 2)->default(0)->after('shortage');
            }
        });
    }

    public function down(): void
    {
        Schema::table('daily_sheet_items', function (Blueprint $table) {
            $table->dropColumn(['counted_qty', 'variance_qty']);
        });
        Schema::table('daily_sheets', function (Blueprint $table) {
            $table->dropColumn(['is_count_day', 'missing_value']);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
    }
};
