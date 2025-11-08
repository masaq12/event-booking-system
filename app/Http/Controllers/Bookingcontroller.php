<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Ticket;
use App\Notifications\BookingConfirmedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    /**
     * Create a new booking for a ticket
     */
    public function store(Request $request, $ticketId)
    {
        $ticket = Ticket::with('event')->findOrFail($ticketId);

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        // Check ticket availability
        if (!$ticket->hasAvailableTickets($validated['quantity'])) {
            return response()->json([
                'message' => 'Not enough tickets available',
                'available' => $ticket->availableQuantity(),
            ], 422);
        }

        try {
            $booking = DB::transaction(function () use ($request, $ticket, $validated) {
                $booking = Booking::create([
                    'user_id' => $request->user()->id,
                    'ticket_id' => $ticket->id,
                    'quantity' => $validated['quantity'],
                    'status' => Booking::STATUS_PENDING,
                ]);

                return $booking;
            });

            return response()->json([
                'message' => 'Booking created successfully',
                'booking' => $booking->load(['ticket.event', 'user']),
                'total_amount' => $booking->totalAmount(),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create booking',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all bookings for the authenticated user
     */
    public function index(Request $request)
    {
        $bookings = Booking::with(['ticket.event', 'payment'])
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json($bookings);
    }

    /**
     * Cancel a booking
     */
    public function cancel(Request $request, Booking $booking)
    {
        // Check if user owns the booking
        if ($booking->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Unauthorized to cancel this booking'
            ], 403);
        }

        if ($booking->isCancelled()) {
            return response()->json([
                'message' => 'Booking is already cancelled'
            ], 422);
        }

        $booking->cancel();

        return response()->json([
            'message' => 'Booking cancelled successfully',
            'booking' => $booking->load(['ticket.event']),
        ]);
    }
}