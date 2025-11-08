<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_create_booking(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = Event::factory()->create(['created_by' => $organizer->id]);
        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'quantity' => 100,
        ]);
        $token = $customer->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/tickets/{$ticket->id}/bookings", [
            'quantity' => 2,
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'booking' => ['id', 'user_id', 'ticket_id', 'quantity', 'status'],
                'total_amount',
            ]);

        $this->assertDatabaseHas('bookings', [
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
            'quantity' => 2,
            'status' => 'pending',
        ]);
    }

    public function test_customer_cannot_book_more_than_available_tickets(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = Event::factory()->create(['created_by' => $organizer->id]);
        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'quantity' => 5,
        ]);
        $token = $customer->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/tickets/{$ticket->id}/bookings", [
            'quantity' => 10,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Not enough tickets available',
            ]);
    }

    public function test_customer_cannot_book_same_ticket_twice(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = Event::factory()->create(['created_by' => $organizer->id]);
        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'quantity' => 100,
        ]);
        $token = $customer->createToken('test-token')->plainTextToken;

        // First booking
        $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/tickets/{$ticket->id}/bookings", [
            'quantity' => 2,
        ]);

        // Second booking attempt
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/tickets/{$ticket->id}/bookings", [
            'quantity' => 1,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'You already have a booking for this ticket.',
            ]);
    }

    public function test_customer_can_view_their_bookings(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = Event::factory()->create(['created_by' => $organizer->id]);
        
        // Create 3 DIFFERENT tickets for the same event
        $ticket1 = Ticket::factory()->create(['event_id' => $event->id, 'type' => 'VIP']);
        $ticket2 = Ticket::factory()->create(['event_id' => $event->id, 'type' => 'Standard']);
        $ticket3 = Ticket::factory()->create(['event_id' => $event->id, 'type' => 'Economy']);
        
        // Create bookings for each different ticket
        Booking::create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket1->id,
            'quantity' => 2,
            'status' => 'pending',
        ]);
        
        Booking::create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket2->id,
            'quantity' => 1,
            'status' => 'confirmed',
        ]);
        
        Booking::create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket3->id,
            'quantity' => 3,
            'status' => 'pending',
        ]);

        $token = $customer->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/bookings');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'user_id', 'ticket_id', 'quantity', 'status'],
                ],
            ]);

        // Verify we have 3 bookings
        $this->assertCount(3, $response->json('data'));
        
        // Verify all bookings belong to the customer
        foreach ($response->json('data') as $booking) {
            $this->assertEquals($customer->id, $booking['user_id']);
        }
    }

    public function test_customer_can_cancel_booking(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = Event::factory()->create(['created_by' => $organizer->id]);
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        
        $booking = Booking::create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
            'quantity' => 2,
            'status' => 'pending',
        ]);

        $token = $customer->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->putJson("/api/bookings/{$booking->id}/cancel");

        $response->assertStatus(200);
        
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'cancelled',
        ]);
    }

    public function test_customer_cannot_cancel_others_booking(): void
    {
        $customer1 = User::factory()->create(['role' => 'customer']);
        $customer2 = User::factory()->create(['role' => 'customer']);
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = Event::factory()->create(['created_by' => $organizer->id]);
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        
        $booking = Booking::create([
            'user_id' => $customer1->id,
            'ticket_id' => $ticket->id,
            'quantity' => 2,
            'status' => 'pending',
        ]);

        $token = $customer2->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->putJson("/api/bookings/{$booking->id}/cancel");

        $response->assertStatus(403);
    }

    public function test_organizer_cannot_create_booking(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = Event::factory()->create(['created_by' => $organizer->id]);
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        $token = $organizer->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/tickets/{$ticket->id}/bookings", [
            'quantity' => 2,
        ]);

        $response->assertStatus(403);
    }
}