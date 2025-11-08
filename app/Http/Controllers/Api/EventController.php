<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class EventController extends Controller
{
    /**
     * Display a listing of events
     */
    public function index(Request $request)
    {
        $cacheKey = 'events_' . md5(json_encode($request->all()));
        
        $events = Cache::remember($cacheKey, 300, function () use ($request) {
            $query = Event::with('tickets', 'creator:id,name,email')
                ->searchByTitle($request->search)
                ->filterByDate($request->from, $request->to)
                ->when($request->location, function ($q) use ($request) {
                    $q->byLocation($request->location);
                })
                ->orderBy('date', 'desc');

            return $query->paginate($request->per_page ?? 15);
        });

        return response()->json($events);
    }

    /**
     * Display a specific event with tickets
     */
    public function show(Event $event)
    {
        $event->load(['tickets', 'creator:id,name,email']);
        
        return response()->json([
            'event' => $event,
        ]);
    }

    /**
     * Store a newly created event
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'date' => 'required|date|after:now',
            'location' => 'required|string|max:255',
        ]);

        $event = Event::create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        // Clear cache
        Cache::flush();

        return response()->json([
            'message' => 'Event created successfully',
            'event' => $event->load('creator:id,name,email'),
        ], 201);
    }

    /**
     * Update the specified event
     */
    public function update(Request $request, Event $event)
    {
        // Check if user owns the event
        if ($event->created_by !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json([
                'message' => 'Unauthorized to update this event'
            ], 403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'date' => 'sometimes|required|date|after:now',
            'location' => 'sometimes|required|string|max:255',
        ]);

        $event->update($validated);

        // Clear cache
        Cache::flush();

        return response()->json([
            'message' => 'Event updated successfully',
            'event' => $event->load('creator:id,name,email'),
        ]);
    }

    /**
     * Remove the specified event
     */
    public function destroy(Request $request, Event $event)
    {
        // Check if user owns the event
        if ($event->created_by !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json([
                'message' => 'Unauthorized to delete this event'
            ], 403);
        }

        $event->delete();

        // Clear cache
        Cache::flush();

        return response()->json([
            'message' => 'Event deleted successfully',
        ]);
    }
}