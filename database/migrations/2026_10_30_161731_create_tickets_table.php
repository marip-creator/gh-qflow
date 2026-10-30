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
            $table->enum('status', [
                'pending',
                'waiting_records', 'at_records',
                'waiting_accounting', 'at_accounting',
                'waiting_cashier', 'at_cashier',
                'waiting_release', 'at_release',
                'completed', 'cancelled',
            ])->default('waiting_records');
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