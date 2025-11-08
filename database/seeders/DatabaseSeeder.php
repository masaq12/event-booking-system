<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create admin user
        $admin = User::factory()->admin()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);

        // Create organizers
        $organizers = User::factory()->organizer()->count(5)->create();

        // Create customers
        $customers = User::factory()->customer()->count(20)->create();

        // Create events with tickets
        $organizers->each(function ($organizer) use ($customers) {
            $events = Event::factory()->count(3)->create([
                'created_by' => $organizer->id,
            ]);

            $events->each(function ($event) use ($customers) {
                // Create tickets for each event
                $tickets = Ticket::factory()->count(3)->create([
                    'event_id' => $event->id,
                ]);

                // Create bookings for some customers
                $tickets->each(function ($ticket) use ($customers) {
                    $selectedCustomers = $customers->random(rand(2, 5));

                    $selectedCustomers->each(function ($customer) use ($ticket) {
                        $booking = Booking::factory()->create([
                            'user_id' => $customer->id,
                            'ticket_id' => $ticket->id,
                            'quantity' => rand(1, 3),
                        ]);

                        // Create payment for confirmed bookings
                        if ($booking->isConfirmed()) {
                            Payment::factory()->success()->create([
                                'booking_id' => $booking->id,
                                'amount' => $booking->totalAmount(),
                            ]);
                        }
                    });
                });
            });
        });

        $this->command->info('Database seeded successfully!');
    }
}