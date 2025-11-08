<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class TicketController extends Controller
{
    /**
     * Store a newly created ticket for an event
     */
    public function store(Request $request, $eventId)
    {
        $event = Event::findOrFail($eventId);

        // Check if user owns the event
        if ($event->created_by !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json([
                'message' => 'Unauthorized to add tickets to this event'
            ], 403);
        }

        $validated = $request->validate([
            'type' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:1',
        ]);

        $ticket = Ticket::create([
            ...$validated,
            'event_id' => $event->id,
        ]);

        // Clear cache
        Cache::flush();

        return response()->json([
            'message' => 'Ticket created successfully',
            'ticket' => $ticket->load('event'),
        ], 201);
    }

    /**
     * Update the specified ticket
     */
    public function update(Request $request, Ticket $ticket)
    {
        // Check if user owns the event
        if ($ticket->event->created_by !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json([
                'message' => 'Unauthorized to update this ticket'
            ], 403);
        }

        $validated = $request->validate([
            'type' => 'sometimes|required|string|max:255',
            'price' => 'sometimes|required|numeric|min:0',
            'quantity' => 'sometimes|required|integer|min:1',
        ]);

        $ticket->update($validated);

        // Clear cache
        Cache::flush();

        return response()->json([
            'message' => 'Ticket updated successfully',
            'ticket' => $ticket->load('event'),
        ]);
    }

    /**
     * Remove the specified ticket
     */
    public function destroy(Request $request, Ticket $ticket)
    {
        // Check if user owns the event
        if ($ticket->event->created_by !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json([
                'message' => 'Unauthorized to delete this ticket'
            ], 403);
        }

        $ticket->delete();

        // Clear cache
        Cache::flush();

        return response()->json([
            'message' => 'Ticket deleted successfully',
        ]);
    }
}