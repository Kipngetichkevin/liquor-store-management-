<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('daily_sheet_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::table('credit_transactions', function (Blueprint $table) {
            $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
        });

        // sold_qty stays the total. These say how much of it came from the till by itself.
        Schema::table('daily_sheet_items', function (Blueprint $table) {
            $table->integer('pos_qty')->default(0);
            $table->decimal('pos_amount', 12, 2)->default(0);
            $table->integer('other_qty')->default(0); // stock changed on other pages that day, + or -
        });

        Schema::table('daily_sheets', function (Blueprint $table) {
            $table->decimal('card_sales', 12, 2)->default(0); // paid by card, so not in the till or the drawer
        });
    }

    public function down(): void
    {
        Schema::table('daily_sheets', fn (Blueprint $table) => $table->dropColumn('card_sales'));
        Schema::table('daily_sheet_items', fn (Blueprint $table) => $table->dropColumn(['pos_qty', 'pos_amount', 'other_qty']));
        Schema::table('credit_transactions', fn (Blueprint $table) => $table->dropConstrainedForeignId('sale_id'));
        Schema::table('sales', fn (Blueprint $table) => $table->dropConstrainedForeignId('daily_sheet_id'));
    }
};
