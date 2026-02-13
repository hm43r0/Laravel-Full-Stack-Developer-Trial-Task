<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuoteResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'listing_id' => $this['listing_id'],
            'start_date' => $this['start_date'],
            'end_date' => $this['end_date'],
            'nights' => $this['nights'],
            'guest_count' => $this['guest_count'],
            'nightly_breakdown' => $this['nightly_breakdown'],
            'total_nightly_price' => $this['total_nightly_price'],
            'cleaning_fee' => $this['cleaning_fee'],
            'security_deposit' => $this['security_deposit'],
            'total_amount' => $this['total_amount'],
        ];
    }
}
