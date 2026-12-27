<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // What still has to be sent to the owner's Google Sheet. A row is removed once Google has saved it.
    public function up(): void
    {
        Schema::create('sheet_changes', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20); // sale, movement or stock
            $table->unsignedBigInteger('record_id');
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->unique(['type', 'record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sheet_changes');
    }
};
