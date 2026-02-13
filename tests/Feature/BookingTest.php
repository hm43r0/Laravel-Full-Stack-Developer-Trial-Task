<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\UnavailableDate;
use App\Models\PriceOverride;
use App\Models\BookingHold;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_pricing()
    {
        $listing = Listing::create([
            'title' => 'Test Listing',
            'base_price' => 100,
            'weekend_price' => 150,
            'max_guests' => 4,
            'min_nights' => 1,
            'cleaning_fee' => 50,
            'security_deposit' => 200,
        ]);

        // Explicitly set dates far in the future to avoid any "today" issues, and ensure order.
        $startDate = Carbon::now()->addMonth()->next(Carbon::FRIDAY)->format('Y-m-d');
        $endDate = Carbon::parse($startDate)->addDays(2)->format('Y-m-d'); // Sunday

        $response = $this->getJson("/api/quote?listing_id={$listing->id}&start_date={$startDate}&end_date={$endDate}&guest_count=2");

        $response->assertStatus(200)
            ->assertJsonPath('data.total_nightly_price', 300) // 150 + 150
            ->assertJsonPath('data.total_amount', 550); // 300 + 50 + 200
    }

    public function test_unavailable()
    {
        $listing = Listing::create([
            'title' => 'Test Listing',
            'base_price' => 100,
            'weekend_price' => 150,
            'max_guests' => 4,
            'min_nights' => 1,
            'cleaning_fee' => 50,
            'security_deposit' => 200,
        ]);

        $date = Carbon::now()->addDays(2)->format('Y-m-d');
        UnavailableDate::create([
            'listing_id' => $listing->id,
            'date' => $date,
        ]);

        $response = $this->postJson('/api/hold', [
            'listing_id' => $listing->id,
            'start_date' => $date,
            'end_date' => Carbon::parse($date)->addDay()->format('Y-m-d'),
            'guest_count' => 2,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['dates']);
    }

    public function test_hold_cycle()
    {
        $listing = Listing::create([
            'title' => 'Test Listing',
            'base_price' => 100,
            'weekend_price' => 150,
            'max_guests' => 4,
            'min_nights' => 1,
            'cleaning_fee' => 50,
            'security_deposit' => 200,
        ]);

        $startDate = Carbon::now()->addDays(5)->format('Y-m-d');
        $endDate = Carbon::now()->addDays(7)->format('Y-m-d');

        $holdResponse = $this->postJson('/api/hold', [
            'listing_id' => $listing->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'guest_count' => 2,
        ]);

        $holdResponse->assertStatus(201);
        $holdId = $holdResponse->json('data.id');

        $confirmResponse = $this->postJson('/api/confirm', [
            'hold_id' => $holdId,
        ]);

        $confirmResponse->assertStatus(200)
            ->assertJsonPath('data.status', 'confirmed');
    }

    public function test_overlap_logic()
    {
        $listing = Listing::create([
            'title' => 'Test Listing',
            'base_price' => 100,
            'weekend_price' => 150,
            'max_guests' => 4,
            'min_nights' => 1,
            'cleaning_fee' => 50,
            'security_deposit' => 200,
        ]);

        $startDate = Carbon::now()->addDays(10)->format('Y-m-d');
        $endDate = Carbon::now()->addDays(12)->format('Y-m-d');

        // Create a hold that was supposed to expire 1 minute ago but is CONFIRMED
        $hold = BookingHold::create([
            'listing_id' => $listing->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'guest_count' => 2,
            'expires_at' => Carbon::now()->subMinute(),
            'status' => 'confirmed',
        ]);

        // Trying to get a quote for the same dates should fail
        $response = $this->getJson("/api/quote?listing_id={$listing->id}&start_date={$startDate}&end_date={$endDate}&guest_count=2");

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['dates']);
    }
}
