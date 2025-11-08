<?php

namespace Tests\Unit;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    protected PaymentService $paymentService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->paymentService = new PaymentService();
    }

    public function test_process_payment_creates_payment_record(): void
    {
        $customer = User::factory()->customer()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'price' => 100.00,
        ]);
        
        $booking = Booking::factory()->pending()->create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
            'quantity' => 2,
        ]);

        $payment = $this->paymentService->processPayment($booking);

        $this->assertInstanceOf(Payment::class, $payment);
        $this->assertEquals($booking->id, $payment->booking_id);
        $this->assertEquals(200.00, $payment->amount);
        $this->assertContains($payment->status, [
            Payment::STATUS_SUCCESS,
            Payment::STATUS_FAILED,
        ]);
    }

    public function test_successful_payment_confirms_booking(): void
    {
        $customer = User::factory()->customer()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        
        $booking = Booking::factory()->pending()->create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
        ]);

        $payment = $this->paymentService->processPayment($booking);

        if ($payment->isSuccess()) {
            $booking->refresh();
            $this->assertEquals(Booking::STATUS_CONFIRMED, $booking->status);
        } else {
            $booking->refresh();
            $this->assertEquals(Booking::STATUS_PENDING, $booking->status);
        }
    }

    public function test_refund_payment_updates_status(): void
    {
        $customer = User::factory()->customer()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        
        $booking = Booking::factory()->confirmed()->create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
        ]);

        $payment = Payment::factory()->success()->create([
            'booking_id' => $booking->id,
            'amount' => $booking->totalAmount(),
        ]);

        $refundedPayment = $this->paymentService->refundPayment($payment);

        $this->assertEquals(Payment::STATUS_REFUNDED, $refundedPayment->status);
        
        $booking->refresh();
        $this->assertEquals(Booking::STATUS_CANCELLED, $booking->status);
    }

    public function test_cannot_refund_failed_payment(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Cannot refund a payment that was not successful.');

        $customer = User::factory()->customer()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        
        $booking = Booking::factory()->pending()->create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
        ]);

        $payment = Payment::factory()->failed()->create([
            'booking_id' => $booking->id,
            'amount' => $booking->totalAmount(),
        ]);

        $this->paymentService->refundPayment($payment);
    }

    public function test_get_payment_status_returns_correct_data(): void
    {
        $customer = User::factory()->customer()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        
        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
        ]);

        $payment = Payment::factory()->success()->create([
            'booking_id' => $booking->id,
            'amount' => 150.00,
        ]);

        $status = $this->paymentService->getPaymentStatus($payment);

        $this->assertIsArray($status);
        $this->assertEquals($payment->id, $status['payment_id']);
        $this->assertEquals($booking->id, $status['booking_id']);
        $this->assertEquals('150.00', $status['amount']);
        $this->assertEquals(Payment::STATUS_SUCCESS, $status['status']);
    }
}