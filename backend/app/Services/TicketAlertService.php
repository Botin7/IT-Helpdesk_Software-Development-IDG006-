<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAlertNotification;
use Illuminate\Support\Facades\Notification;

class TicketAlertService
{
    public static function ticketCreated(Ticket $ticket, User $actor): void
    {
        $admins = User::whereHas('role', fn ($q) => $q->where('name', 'admin'))
            ->where('is_active', true)
            ->where('id', '!=', $actor->id)
            ->get();

        Notification::send($admins, new TicketAlertNotification('created', $ticket, $actor->name));

        if ($ticket->assigned_to && $ticket->assigned_to !== $actor->id) {
            $tech = User::find($ticket->assigned_to);
            if ($tech) {
                $tech->notify(new TicketAlertNotification('assigned', $ticket, $actor->name));
            }
        }
    }

    public static function ticketAssigned(Ticket $ticket, User $actor): void
    {
        if (!$ticket->assigned_to || $ticket->assigned_to === $actor->id) {
            return;
        }

        $tech = User::find($ticket->assigned_to);
        if ($tech) {
            $tech->notify(new TicketAlertNotification('assigned', $ticket, $actor->name));
        }
    }

    public static function commentPosted(Ticket $ticket, User $author, bool $isInternal): void
    {
        $recipients = collect();

        // Notify requester only for public replies
        if (!$isInternal && $ticket->user_id !== $author->id) {
            $requester = User::find($ticket->user_id);
            if ($requester) {
                $recipients->push($requester);
            }
        }

        // Notify assigned technician
        if ($ticket->assigned_to && $ticket->assigned_to !== $author->id) {
            $tech = User::find($ticket->assigned_to);
            if ($tech) {
                $recipients->push($tech);
            }
        }

        // If unassigned, alert active admins
        if (!$ticket->assigned_to) {
            $admins = User::whereHas('role', fn ($q) => $q->where('name', 'admin'))
                ->where('is_active', true)
                ->where('id', '!=', $author->id)
                ->get();
            $recipients = $recipients->merge($admins);
        }

        $uniqueRecipients = $recipients->unique('id')->values();
        if ($uniqueRecipients->isNotEmpty()) {
            Notification::send(
                $uniqueRecipients,
                new TicketAlertNotification('commented', $ticket, $author->name, [
                    'is_internal' => $isInternal,
                ])
            );
        }
    }
}
