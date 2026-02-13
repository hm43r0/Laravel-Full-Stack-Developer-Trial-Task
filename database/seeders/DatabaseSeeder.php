<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Listing;
use App\Models\UnavailableDate;
use App\Models\PriceOverride;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 2 Listings
        $listing1 = Listing::create([
            'title' => 'Luxury Villa in Dubai',
            'base_price' => 500.00,
            'weekend_price' => 750.00,
            'max_guests' => 6,
            'min_nights' => 2,
            'cleaning_fee' => 150.00,
            'security_deposit' => 1000.00,
        ]);

        $listing2 = Listing::create([
            'title' => 'Downtown Apartment',
            'base_price' => 200.00,
            'weekend_price' => 300.00,
            'max_guests' => 4,
            'min_nights' => 1,
            'cleaning_fee' => 80.00,
            'security_deposit' => 500.00,
        ]);

        // Blocked dates for Listing 1
        UnavailableDate::create([
            'listing_id' => $listing1->id,
            'date' => Carbon::now()->addDays(5)->format('Y-m-d'),
        ]);

        // Price override for Listing 2
        PriceOverride::create([
            'listing_id' => $listing2->id,
            'date' => Carbon::now()->addDays(10)->format('Y-m-d'),
            'price' => 450.00,
        ]);

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    }
}
