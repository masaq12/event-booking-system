<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Notifications\BookingConfirmedNotification;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    protected PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Process payment for a booking
     */
    public function processPayment(Request $request, $bookingId)
    {
        $booking = Booking::with(['ticket.event', 'user'])->findOrFail($bookingId);

        // Check if user owns the booking
        if ($booking->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Unauthorized to make payment for this booking'
            ], 403);
        }

        // Check if booking already has a payment
        if ($booking->payment()->exists()) {
            return response()->json([
                'message' => 'Payment already exists for this booking',
                'payment' => $booking->payment,
            ], 422);
        }

        // Check if booking is cancelled
        if ($booking->status === 'cancelled') {
            return response()->json([
                'message' => 'Cannot process payment for cancelled booking'
            ], 422);
        }

        try {
            $payment = $this->paymentService->processPayment($booking);

            // Send notification if payment is successful
            if ($payment->status === 'success') {
                $booking->user->notify(new BookingConfirmedNotification($booking));
            }

            return response()->json([
                'message' => $payment->status === 'success' 
                    ? 'Payment processed successfully' 
                    : 'Payment failed',
                'payment' => $payment,
                'booking' => $booking->fresh(),
            ], $payment->status === 'success' ? 200 : 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to process payment',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get payment details
     */
    public function show(Payment $payment)
    {
        $payment->load(['booking.ticket.event', 'booking.user']);

        return response()->json([
            'payment' => $payment,
        ]);
    }
}