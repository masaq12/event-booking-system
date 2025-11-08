<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_events(): void
    {
        Event::factory()->count(5)->create();

        $response = $this->getJson('/api/events');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'title', 'description', 'date', 'location'],
                ],
            ]);
    }

    public function test_guest_can_view_single_event(): void
    {
        $event = Event::factory()->create();

        $response = $this->getJson("/api/events/{$event->id}");

        $response->assertStatus(200)
            ->assertJson([
                'event' => [
                    'id' => $event->id,
                    'title' => $event->title,
                ],
            ]);
    }

    public function test_organizer_can_create_event(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $token = $organizer->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/events', [
            'title' => 'Test Event',
            'description' => 'Test Description',
            'date' => now()->addDays(10)->format('Y-m-d H:i:s'),
            'location' => 'Test Location',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'event' => ['id', 'title', 'description'],
            ]);

        $this->assertDatabaseHas('events', [
            'title' => 'Test Event',
            'created_by' => $organizer->id,
        ]);
    }

    public function test_customer_cannot_create_event(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $token = $customer->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/events', [
            'title' => 'Test Event',
            'description' => 'Test Description',
            'date' => now()->addDays(10)->format('Y-m-d H:i:s'),
            'location' => 'Test Location',
        ]);

        $response->assertStatus(403);
    }

    public function test_organizer_can_update_own_event(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = Event::factory()->create(['created_by' => $organizer->id]);
        $token = $organizer->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->putJson("/api/events/{$event->id}", [
            'title' => 'Updated Event Title',
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'Updated Event Title',
        ]);
    }

    public function test_organizer_cannot_update_others_event(): void
    {
        $organizer1 = User::factory()->create(['role' => 'organizer']);
        $organizer2 = User::factory()->create(['role' => 'organizer']);
        $event = Event::factory()->create(['created_by' => $organizer1->id]);
        $token = $organizer2->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->putJson("/api/events/{$event->id}", [
            'title' => 'Updated Event Title',
        ]);

        $response->assertStatus(403);
    }

    public function test_organizer_can_delete_own_event(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = Event::factory()->create(['created_by' => $organizer->id]);
        $token = $organizer->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->deleteJson("/api/events/{$event->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }

    public function test_events_can_be_searched_by_title(): void
    {
        Event::factory()->create(['title' => 'Laravel Conference']);
        Event::factory()->create(['title' => 'PHP Summit']);

        $response = $this->getJson('/api/events?search=Laravel');

        $response->assertStatus(200);
        $data = $response->json('data');
        
        $this->assertCount(1, $data);
        $this->assertEquals('Laravel Conference', $data[0]['title']);
    }
}