<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', [
                            'student', 'parent', 'alumni', 'teacher',
                            'records', 'accounting', 'cashier', 'admin'
                        ])
                ->default('student')
                ->after('email');
            $table->foreignId('station_id')->nullable()->after('role')
                ->constrained('stations');
            $table->string('contact_number')->nullable()->after('station_id');
            $table->boolean('is_active')->default(true)->after('contact_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['station_id']);
            $table->dropColumn(['role', 'station_id', 'contact_number', 'is_active']);
        });
    }
};
