<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One stock sheet per trading day (replaces the daily Google Sheet tab)
        Schema::create('daily_sheets', function (Blueprint $table) {
            $table->id();
            $table->date('sheet_date')->unique();
            $table->foreignId('attendant_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('open'); // open, closed

            // Totals worked out from the stock counts
            $table->decimal('total_sales', 12, 2)->default(0);
            $table->decimal('total_cost', 12, 2)->default(0);
            $table->decimal('gross_profit', 12, 2)->default(0);

            // Cash-up entered by the attendant at closing
            $table->decimal('till_amount', 12, 2)->nullable();   // M-Pesa till
            $table->decimal('cash_amount', 12, 2)->nullable();   // cash in the drawer
            $table->decimal('expenses_total', 12, 2)->default(0);
            $table->decimal('credit_given', 12, 2)->default(0);     // drinks taken on debt today
            $table->decimal('credit_received', 12, 2)->default(0);  // old debts paid today
            $table->decimal('expected_money', 12, 2)->default(0);
            $table->decimal('shortage', 12, 2)->default(0);         // positive = money missing
            $table->text('shortage_reason')->nullable();
            $table->text('notes')->nullable();

            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
        });

        // One row per product per day
        Schema::create('daily_sheet_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_sheet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->integer('opening_qty')->default(0);   // filled from yesterday's closing, read-only
            $table->integer('added_qty')->default(0);     // deliveries received today
            $table->integer('closing_qty')->nullable();   // counted at closing
            $table->integer('sold_qty')->default(0);      // opening + added - closing
            $table->decimal('selling_price', 10, 2)->default(0);
            $table->decimal('cost_price', 10, 2)->default(0);
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('profit', 12, 2)->default(0);
            $table->string('note')->nullable();
            $table->timestamps();

            $table->unique(['daily_sheet_id', 'product_id']);
        });

        // Expenses paid out of the day's takings or recorded separately
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_sheet_id')->nullable()->constrained()->nullOnDelete();
            $table->date('expense_date');
            $table->string('category'); // shop, transport, tokens, internet, salary, other
            $table->string('description')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('paid_from')->default('takings'); // takings, owner
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('expense_date');
        });

        // Customer debts: credit given and payments received
        Schema::create('credit_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('daily_sheet_id')->nullable()->constrained()->nullOnDelete();
            $table->date('transaction_date');
            $table->string('type'); // credit (customer took drinks on debt), payment (customer paid back)
            $table->decimal('amount', 12, 2);
            $table->string('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['customer_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_transactions');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('daily_sheet_items');
        Schema::dropIfExists('daily_sheets');
    }
};
