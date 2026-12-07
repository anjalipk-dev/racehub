<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Event;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        Event::create([
            'name' => 'London Spring Marathon',
            'location' => 'London, Ontario',
            'event_date' => '2027-05-16',
            'distance' => 42.20,
            'category' => 'marathon',
            'description' => 'A sample full marathon event for the RaceHub portfolio project.',
            'status' => 'upcoming',
        ]);

        Event::create([
            'name' => 'Toronto Waterfront Half Marathon',
            'location' => 'Toronto, Ontario',
            'event_date' => '2027-06-12',
            'distance' => 21.10,
            'category' => 'half-marathon',
            'description' => 'A sample half marathon event for the RaceHub portfolio project.',
            'status' => 'upcoming',
        ]);

        Event::create([
            'name' => 'Ottawa Community 10K',
            'location' => 'Ottawa, Ontario',
            'event_date' => '2027-07-18',
            'distance' => 10.00,
            'category' => '10k',
            'description' => 'A sample 10K running event for the RaceHub portfolio project.',
            'status' => 'upcoming',
        ]);
    }
}
