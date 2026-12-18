<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Notifications\Notification;

class TicketAlertNotification extends Notification
{
    public function __construct(
        public string $event, // created | assigned | commented | sla_warning | sla_overdue
        public Ticket $ticket,
        public ?string $actorName = null,
        public array $extra = []
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return array_merge([
            'event' => $this->event,
            'ticket_id' => $this->ticket->id,
            'ticket_number' => $this->ticket->ticket_number,
            'title' => $this->ticket->title,
            'priority' => $this->ticket->priority,
            'actor_name' => $this->actorName,
            'url' => "/tickets/{$this->ticket->id}",
        ], $this->extra);
    }
}
