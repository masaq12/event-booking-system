<?php

namespace App\Http\Middleware;

use App\Models\Booking;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventDoubleBooking
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $ticketId = $request->route('id') ?? $request->input('ticket_id');

        if (!$user || !$ticketId) {
            return $next($request);
        }

        // Check if user already has a booking for this ticket
        $existingBooking = Booking::where('user_id', $user->id)
            ->where('ticket_id', $ticketId)
            ->whereIn('status', [Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED])
            ->exists();

        if ($existingBooking) {
            return response()->json([
                'message' => 'You already have a booking for this ticket.',
                'error' => 'DOUBLE_BOOKING_PREVENTED'
            ], 422);
        }

        return $next($request);
    }
}