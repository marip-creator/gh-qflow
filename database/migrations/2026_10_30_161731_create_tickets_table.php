<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 20)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('purpose', 100);
            // Keep the base column portable across SQLite and MySQL.
            // The following migration upgrades this to the expanded MySQL ENUM;
            // SQLite retains a string column so later held_* states are supported.
            $table->string('status', 50)->default('waiting_records_intake');
            $table->unsignedInteger('window_id')->nullable();
            $table->decimal('amount_due', 8, 2)->nullable();
            $table->enum('payment_method', ['cash', 'online', 'waived'])->nullable();
            $table->enum('payment_status', ['unpaid', 'paid'])->default('unpaid');
            $table->string('payment_reference', 100)->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};