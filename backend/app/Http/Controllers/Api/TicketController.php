<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\TicketAlertService;

class TicketController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Ticket::with(['requester:id,name,email,department', 'technician:id,name', 'category:id,name,color']);

        if ($user->hasRole('requester')) {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('assigned_to')) {
            $query->where('assigned_to', $request->assigned_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%");
            });
        }

        return response()->json($query->latest()->paginate(10));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'category_id' => ['required', 'exists:categories,id'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);

        $ticket = Ticket::create([
            ...$validated,
            'user_id' => $request->user()->id,
            'status' => 'open',

        ]);

        TicketAlertService::ticketCreated($ticket, $request->user());
        
        

        return response()->json(
            $ticket->load(['requester', 'technician', 'category']),
            201
        );
    }

    public function show(Request $request, Ticket $ticket): JsonResponse
    {
        $user = $request->user();

        if ($user->hasRole('requester') && $ticket->user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $ticket->load([
            'requester:id,name,email,department,phone',
            'technician:id,name,email',
            'category:id,name,color',
            'comments' => function ($query) use ($user) {
                if ($user->hasRole('requester')) {
                    $query->where('is_internal', false);
                }
                $query->with('author:id,name,role_id', 'author.role:id,name,display_name');
            },
            'histories.actor:id,name',
        ]);

        return response()->json($ticket);
    }

      public function update(Request $request, Ticket $ticket): JsonResponse
    {
        $user = $request->user();

        if ($user->hasRole('requester') && $ticket->user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $rules = [
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'string'],
            'category_id' => ['sometimes', 'exists:categories,id'],
            'priority' => ['sometimes', 'in:low,medium,high,urgent'],
        ];

        // Only admins and technicians can change ticket status or assign technicians
        if (!$user->hasRole('requester')) {
            $rules['status'] = ['sometimes', 'in:open,in_progress,pending,resolved,closed'];
            $rules['assigned_to'] = ['nullable', 'exists:users,id'];
        }

        $validated = $request->validate($rules);
        $ticket->update($validated);

        if ($ticket->wasChanged('assigned_to') && $ticket->assigned_to) {
            TicketAlertService::ticketAssigned($ticket, $user);
        }

        return response()->json($ticket->load(['requester', 'technician', 'category']));
    }


    public function destroy(Ticket $ticket): JsonResponse
    {
        $ticket->delete();

        return response()->json(['message' => 'Ticket deleted successfully.']);
    }
}