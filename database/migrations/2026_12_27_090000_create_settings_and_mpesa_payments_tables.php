<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('name')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // One row for every payment prompt sent to a customer's phone.
        Schema::create('mpesa_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('sale_id')->nullable()->unique()->constrained();
            $table->string('checkout_request_id', 100)->unique();
            $table->string('phone', 12);
            $table->unsignedInteger('amount');
            $table->string('status', 10)->default('pending'); // pending, paid or failed
            $table->string('message')->nullable();
            $table->string('receipt', 20)->nullable();
            $table->boolean('is_test')->default(false);
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });

        // The same M-Pesa code can pay for one sale only.
        Schema::table('sales', function (Blueprint $table) {
            $table->unique('mpesa_receipt');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropUnique(['mpesa_receipt']);
        });
        Schema::dropIfExists('mpesa_payments');
        Schema::dropIfExists('settings');
    }
};
