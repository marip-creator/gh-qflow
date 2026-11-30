<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->text('notes')->nullable();
        });

        // Preserve request details submitted before this column existed.
        DB::table('tickets')
            ->select('id')
            ->orderBy('id')
            ->chunkById(200, function ($tickets) {
                foreach ($tickets as $ticket) {
                    $originalNotes = DB::table('ticket_logs')
                        ->where('ticket_id', $ticket->id)
                        ->where('action', 'created')
                        ->whereNotNull('notes')
                        ->orderBy('id')
                        ->value('notes');

                    if ($originalNotes !== null) {
                        DB::table('tickets')
                            ->where('id', $ticket->id)
                            ->whereNull('notes')
                            ->update(['notes' => $originalNotes]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn('notes');
        });
    }
};
