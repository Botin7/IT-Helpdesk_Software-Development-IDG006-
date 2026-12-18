<?php

namespace App\Observers;

use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class TicketObserver
{
    public function created(Ticket $ticket): void
    {
        if (!Auth::check()) {
            return;
        }

        TicketHistory::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'action' => 'created',
            'description' => 'Ticket created by ' . Auth::user()->name,
        ]);
    }

    public function updating(Ticket $ticket): void
    {
        if ($ticket->isDirty('status')) {
            if ($ticket->status === 'resolved' && !$ticket->resolved_at) {
                $ticket->resolved_at = now();
            }
            if ($ticket->status === 'closed' && !$ticket->closed_at) {
                $ticket->closed_at = now();
            }
        }
    }

    public function updated(Ticket $ticket): void
    {
        if (!Auth::check()) {
            return;
        }

        $actor = Auth::user();

        if ($ticket->wasChanged('status')) {
            TicketHistory::create([
                'ticket_id' => $ticket->id,
                'user_id' => $actor->id,
                'action' => 'status_changed',
                'field_name' => 'status',
                'old_value' => $ticket->getOriginal('status'),
                'new_value' => $ticket->status,
                'description' => "{$actor->name} changed status from {$ticket->getOriginal('status')} to {$ticket->status}",
            ]);
        }

        if ($ticket->wasChanged('assigned_to')) {
            $techName = $ticket->assigned_to
                ? (User::find($ticket->assigned_to)?->name ?? 'Technician')
                : 'Unassigned';

            TicketHistory::create([
                'ticket_id' => $ticket->id,
                'user_id' => $actor->id,
                'action' => 'assigned',
                'field_name' => 'assigned_to',
                'old_value' => (string) $ticket->getOriginal('assigned_to'),
                'new_value' => (string) $ticket->assigned_to,
                'description' => "{$actor->name} assigned ticket to {$techName}",
            ]);
        }

        if ($ticket->wasChanged('priority')) {
            TicketHistory::create([
                'ticket_id' => $ticket->id,
                'user_id' => $actor->id,
                'action' => 'priority_changed',
                'field_name' => 'priority',
                'old_value' => $ticket->getOriginal('priority'),
                'new_value' => $ticket->priority,
                'description' => "{$actor->name} changed priority from {$ticket->getOriginal('priority')} to {$ticket->priority}",
            ]);
        }
    }
}