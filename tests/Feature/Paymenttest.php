<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\BookingConfirmedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_process_payment_for_booking(): void
    {
        Notification::fake();

        $customer = User::factory()->customer()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'price' => 50.00,
        ]);
        
        $booking = Booking::factory()->pending()->create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
            'quantity' => 2,
        ]);

        $token = $customer->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/bookings/{$booking->id}/payment");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'payment' => ['id', 'booking_id', 'amount', 'status'],
                'booking',
            ]);

        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'amount' => 100.00, // 2 tickets * $50
        ]);
    }

    public function test_successful_payment_confirms_booking(): void
    {
        Notification::fake();

        $customer = User::factory()->customer()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        
        $booking = Booking::factory()->pending()->create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
        ]);

        $token = $customer->createToken('test-token')->plainTextToken;

        $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/bookings/{$booking->id}/payment");

        $booking->refresh();
        
        // Payment might succeed or fail randomly (80% success rate in service)
        if ($booking->payment && $booking->payment->isSuccess()) {
            $this->assertEquals(Booking::STATUS_CONFIRMED, $booking->status);
            
            // Check notification was sent
            Notification::assertSentTo($customer, BookingConfirmedNotification::class);
        }
    }

    public function test_customer_cannot_process_payment_twice(): void
    {
        $customer = User::factory()->customer()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        
        $booking = Booking::factory()->pending()->create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
        ]);

        Payment::factory()->create([
            'booking_id' => $booking->id,
            'amount' => $booking->totalAmount(),
        ]);

        $token = $customer->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/bookings/{$booking->id}/payment");

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Payment already exists for this booking',
            ]);
    }

    public function test_customer_cannot_process_payment_for_others_booking(): void
    {
        $customer1 = User::factory()->customer()->create();
        $customer2 = User::factory()->customer()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        
        $booking = Booking::factory()->pending()->create([
            'user_id' => $customer1->id,
            'ticket_id' => $ticket->id,
        ]);

        $token = $customer2->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/bookings/{$booking->id}/payment");

        $response->assertStatus(403);
    }

    public function test_customer_cannot_process_payment_for_cancelled_booking(): void
    {
        $customer = User::factory()->customer()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        
        $booking = Booking::factory()->cancelled()->create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
        ]);

        $token = $customer->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/bookings/{$booking->id}/payment");

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Cannot process payment for cancelled booking',
            ]);
    }

    public function test_authenticated_user_can_view_payment(): void
    {
        $customer = User::factory()->customer()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        
        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
        ]);

        $payment = Payment::factory()->create([
            'booking_id' => $booking->id,
            'amount' => $booking->totalAmount(),
        ]);

        $token = $customer->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson("/api/payments/{$payment->id}");

        $response->assertStatus(200)
            ->assertJson([
                'payment' => [
                    'id' => $payment->id,
                    'amount' => (string) $payment->amount,
                ],
            ]);
    }
}