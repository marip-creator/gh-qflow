<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Add the called_at timestamp.
        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('called_at')
                ->nullable()
                ->after('window_id');
        });

        // MySQL-specific ENUM modification.
        // SQLite does not support ALTER TABLE ... MODIFY COLUMN.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE tickets MODIFY COLUMN status ENUM(
                    'pending',
                    'waiting_records_intake',
                    'at_records_intake',
                    'held_records_intake',
                    'waiting_accounting',
                    'at_accounting',
                    'held_accounting',
                    'waiting_cashier',
                    'at_cashier',
                    'held_cashier',
                    'waiting_release',
                    'at_release',
                    'held_release',
                    'completed',
                    'cancelled'
                ) NOT NULL DEFAULT 'waiting_records_intake'
            ");
        }
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn('called_at');
        });

        // Restore the original MySQL ENUM values.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE tickets MODIFY COLUMN status ENUM(
                    'pending',
                    'waiting_records_intake',
                    'at_records_intake',
                    'waiting_accounting',
                    'at_accounting',
                    'waiting_cashier',
                    'at_cashier',
                    'waiting_release',
                    'at_release',
                    'completed',
                    'cancelled'
                ) NOT NULL DEFAULT 'waiting_records_intake'
            ");
        }
    }
};