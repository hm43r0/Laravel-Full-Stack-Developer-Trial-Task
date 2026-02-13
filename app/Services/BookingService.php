<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\UnavailableDate;
use App\Models\PriceOverride;
use App\Models\BookingHold;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    /**
     * Calculate a quote for a listing.
     */
    public function calculateQuote(Listing $listing, string $startDate, string $endDate, int $guestCount): array
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        // Validation: Min nights
        $nights = $start->diffInDays($end);
        if ($nights < $listing->min_nights) {
            throw ValidationException::withMessages([
                'end_date' => ["Minimum stay is {$listing->min_nights} nights."],
            ]);
        }

        // Validation: Guest limit
        if ($guestCount > $listing->max_guests) {
            throw ValidationException::withMessages([
                'guest_count' => ["Maximum allowed guests is {$listing->max_guests}."],
            ]);
        }

        // Check unavailable dates
        $period = CarbonPeriod::create($start, $end->copy()->subDay()); // Booking nights covers from start up to end-1
        $dates = [];
        foreach ($period as $date) {
            $dates[] = $date->format('Y-m-d');
        }

        $unavailable = UnavailableDate::where('listing_id', $listing->id)
            ->whereIn('date', $dates)
            ->exists();

        if ($unavailable) {
            throw ValidationException::withMessages([
                'dates' => ['One or more selected dates are unavailable.'],
            ]);
        }

        // Also check existing CONFIRMED or ACTIVE holds that overlap
        $this->checkOverlappingBookings($listing->id, $startDate, $endDate);

        // Calculate pricing breakdown
        $breakdown = [];
        $totalNightlyPrice = 0;

        // Fetch overrides for the period
        $overrides = PriceOverride::where('listing_id', $listing->id)
            ->whereIn('date', $dates)
            ->get()
            ->keyBy('date');

        foreach ($period as $date) {
            $dateStr = $date->format('Y-m-d');
            $price = 0;

            if ($overrides->has($dateStr)) {
                $price = $overrides[$dateStr]->price;
            } else {
                // UAE Weekend is Friday and Saturday
                $dayOfWeek = $date->dayOfWeek; // 0 (Sun) to 6 (Sat)
                if ($dayOfWeek === Carbon::FRIDAY || $dayOfWeek === Carbon::SATURDAY) {
                    $price = $listing->weekend_price;
                } else {
                    $price = $listing->base_price;
                }
            }

            $breakdown[] = [
                'date' => $dateStr,
                'price' => (float) $price,
                'is_weekend' => ($date->dayOfWeek === Carbon::FRIDAY || $date->dayOfWeek === Carbon::SATURDAY),
                'is_override' => $overrides->has($dateStr),
            ];
            $totalNightlyPrice += $price;
        }

        $totalAmount = $totalNightlyPrice + $listing->cleaning_fee + $listing->security_deposit;

        return [
            'listing_id' => $listing->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'nights' => $nights,
            'guest_count' => $guestCount,
            'nightly_breakdown' => $breakdown,
            'total_nightly_price' => (float) $totalNightlyPrice,
            'cleaning_fee' => (float) $listing->cleaning_fee,
            'security_deposit' => (float) $listing->security_deposit,
            'total_amount' => (float) $totalAmount,
        ];
    }

    /**
     * Check if there are overlapping holds or bookings.
     */
    protected function checkOverlappingBookings(int $listingId, string $startDate, string $endDate, bool $lock = false)
    {
        $query = BookingHold::where('listing_id', $listingId)
            ->whereIn('status', ['held', 'confirmed'])
            ->where('expires_at', '>', Carbon::now()) // Only active holds
            ->where(function ($query) use ($startDate, $endDate) {
                $query->where('start_date', '<', $endDate)
                    ->where('end_date', '>', $startDate);
            });

        if ($lock) {
            $query->lockForUpdate();
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'dates' => ['The selected dates are already held or booked.'],
            ]);
        }
    }

    /**
     * Create a booking hold.
     */
    public function createHold(Listing $listing, array $data): BookingHold
    {
        return DB::transaction(function () use ($listing, $data) {
            // Lock the listing to prevent concurrent hold creations for the same listing
            Listing::where('id', $listing->id)->lockForUpdate()->first();

            // Re-validate availability within transaction with lock
            $this->checkOverlappingBookings($listing->id, $data['start_date'], $data['end_date'], true);

            // Also check unavailable_dates
            $start = Carbon::parse($data['start_date']);
            $end = Carbon::parse($data['end_date']);
            $period = CarbonPeriod::create($start, $end->copy()->subDay());
            $dates = [];
            foreach ($period as $date) {
                $dates[] = $date->format('Y-m-d');
            }

            if (UnavailableDate::where('listing_id', $listing->id)->whereIn('date', $dates)->exists()) {
                throw ValidationException::withMessages(['dates' => ['One or more dates are unavailable.']]);
            }

            return BookingHold::create([
                'listing_id' => $listing->id,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'guest_count' => $data['guest_count'],
                'expires_at' => Carbon::now()->addMinutes(10), // 10 minute hold
                'status' => 'held',
            ]);
        });
    }

    /**
     * Confirm a booking hold.
     */
    public function confirmHold(int $holdId): BookingHold
    {
        return DB::transaction(function () use ($holdId) {
            $hold = BookingHold::where('id', $holdId)
                ->where('status', 'held')
                ->lockForUpdate()
                ->first();

            if (!$hold) {
                throw new \Exception("Hold not found or already processed.");
            }

            if ($hold->expires_at->isPast()) {
                $hold->update(['status' => 'expired']);
                throw new \Exception("Booking hold has expired.");
            }

            $hold->update(['status' => 'confirmed']);
            return $hold;
        });
    }
}
