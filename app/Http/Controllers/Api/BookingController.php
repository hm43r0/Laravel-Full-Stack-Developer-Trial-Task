<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GetQuoteRequest;
use App\Http\Requests\CreateHoldRequest;
use App\Http\Requests\ConfirmHoldRequest;
use App\Http\Resources\QuoteResource;
use App\Http\Resources\HoldResource;
use App\Models\Listing;
use App\Services\BookingService;

class BookingController extends Controller
{
    protected $bookingService;

    public function __construct(BookingService $bookingService)
    {
        $this->bookingService = $bookingService;
    }

    public function quote(GetQuoteRequest $request)
    {
        $listing = Listing::findOrFail($request->listing_id);

        $quote = $this->bookingService->calculateQuote(
            $listing,
            $request->start_date,
            $request->end_date,
            $request->guest_count
        );

        return new QuoteResource($quote);
    }

    public function hold(CreateHoldRequest $request)
    {
        $listing = Listing::findOrFail($request->listing_id);

        $hold = $this->bookingService->createHold($listing, $request->validated());

        return new HoldResource($hold);
    }

    public function confirm(ConfirmHoldRequest $request)
    {
        try {
            $hold = $this->bookingService->confirmHold($request->hold_id);
            return new HoldResource($hold);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
