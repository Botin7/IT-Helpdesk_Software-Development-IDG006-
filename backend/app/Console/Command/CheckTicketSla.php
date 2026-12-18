<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAlertNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class CheckTicketSla extends Command
{
    protected $signature = 'tickets:check-sla';
    protected $description = 'Notify staff when active tickets approach or breach SLA deadlines';

    private const SLA_HOURS = [
        'urgent' => 4,
        'high' => 24,
        'medium' => 48,
        'low' => 72,
    ];

    public function handle(): int
    {
        $admins = User::whereHas('role', fn ($q) => $q->where('name', 'admin'))
            ->where('is_active', true)
            ->get();

        // Build deduplication lookup of already-sent SLA notifications
        $existingKeys = DB::table('notifications')
            ->where('type', TicketAlertNotification::class)
            ->get(['notifiable_id', 'data'])
            ->map(function ($row) {
                $data = json_decode($row->data, true) ?: [];
                return ($data['event'] ?? '') . ':' . ($data['ticket_id'] ?? '') . ':' . $row->notifiable_id;
            })
            ->flip();

        $activeTickets = Ticket::whereIn('status', ['open', 'in_progress', 'pending'])->get();
        $sentCount = 0;

        foreach ($activeTickets as $ticket) {
            $limitHours = self::SLA_HOURS[$ticket->priority] ?? 48;
            $dueAt = $ticket->created_at->copy()->addHours($limitHours);
            $minutesLeft = now()->diffInMinutes($dueAt, false);
            $warningThreshold = max(60, (int) ($limitHours * 60 * 0.25)); // last 25% of SLA window

            $event = null;
            if ($minutesLeft <= 0) {
                $event = 'sla_overdue';
            } elseif ($minutesLeft <= $warningThreshold) {
                $event = 'sla_warning';
            }

            if (!$event) {
                continue;
            }

            $recipients = $admins->values();
            if ($ticket->assigned_to) {
                $tech = User::find($ticket->assigned_to);
                if ($tech && !$recipients->contains('id', $tech->id)) {
                    $recipients->push($tech);
                }
            }

            $toNotify = $recipients->filter(function ($user) use ($event, $ticket, $existingKeys) {
                return !$existingKeys->has("{$event}:{$ticket->id}:{$user->id}");
            });

            if ($toNotify->isNotEmpty()) {
                Notification::send(
                    $toNotify,
                    new TicketAlertNotification($event, $ticket, null, [
                        'minutes_left' => (int) $minutesLeft,
                    ])
                );
                $sentCount += $toNotify->count();
            }
        }

        $this->info("SLA check complete. Sent {$sentCount} new notification(s).");
        return self::SUCCESS;
    }
}
