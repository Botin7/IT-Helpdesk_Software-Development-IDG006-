<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketComment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\TicketAlertService;

class TicketCommentController extends Controller
{
    public function store(Request $request, Ticket $ticket): JsonResponse
    {
        $user = $request->user();

        if ($user->hasRole('requester') && $ticket->user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'comment' => ['required', 'string'],
            'is_internal' => ['sometimes', 'boolean'],
            'attachment' => ['nullable', 'file', 'max:5120'],
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('ticket-attachments', 'public');
        }

        $comment = TicketComment::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'comment' => $validated['comment'],
            'is_internal' => $user->hasRole('requester') ? false : (bool) ($validated['is_internal'] ?? false),
            'attachment_path' => $attachmentPath,
        ]);
        TicketAlertService::commentPosted($ticket, $request->user(), (bool) $comment->is_internal);


        return response()->json(
            $comment->load('author:id,name,role_id', 'author.role:id,name,display_name'),
            201
        );
    }
}