<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use Exception;

class PaymentService
{
    /**
     * Process a payment for a booking
     *
     * @param Booking $booking
     * @return Payment
     * @throws Exception
     */
    public function processPayment(Booking $booking): Payment
    {
        // Simulate payment processing (80% success rate)
        $isSuccessful = rand(1, 100) <= 80;

        $amount = $booking->totalAmount();

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'amount' => $amount,
            'status' => $isSuccessful ? Payment::STATUS_SUCCESS : Payment::STATUS_FAILED,
        ]);

        if ($isSuccessful) {
            $booking->confirm();
        }

        return $payment;
    }

    /**
     * Refund a payment
     *
     * @param Payment $payment
     * @return Payment
     * @throws Exception
     */
    public function refundPayment(Payment $payment): Payment
    {
        if (!$payment->isSuccess()) {
            throw new Exception('Cannot refund a payment that was not successful.');
        }

        $payment->update(['status' => Payment::STATUS_REFUNDED]);

        // Cancel the associated booking
        $payment->booking->cancel();

        return $payment;
    }

    /**
     * Check payment status
     *
     * @param Payment $payment
     * @return array
     */
    public function getPaymentStatus(Payment $payment): array
    {
        return [
            'payment_id' => $payment->id,
            'booking_id' => $payment->booking_id,
            'amount' => $payment->amount,
            'status' => $payment->status,
            'created_at' => $payment->created_at,
        ];
    }
}