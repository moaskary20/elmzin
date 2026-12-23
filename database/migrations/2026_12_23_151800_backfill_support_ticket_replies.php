<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $tickets = DB::table('support_tickets')
            ->whereNotNull('message')
            ->where('message', '!=', '')
            ->orderBy('id')
            ->get(['id', 'user_id', 'message', 'created_at', 'updated_at']);

        foreach ($tickets as $ticket) {
            $hasReply = DB::table('support_ticket_replies')
                ->where('support_ticket_id', $ticket->id)
                ->exists();

            if ($hasReply) {
                continue;
            }

            DB::table('support_ticket_replies')->insert([
                'support_ticket_id' => $ticket->id,
                'user_id' => $ticket->user_id,
                'is_staff' => false,
                'body' => $ticket->message,
                'created_at' => $ticket->created_at,
                'updated_at' => $ticket->updated_at,
            ]);
        }
    }

    public function down(): void
    {
        //
    }
};
