<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Listing extends Model
{
    protected $fillable = [
        'title',
        'base_price',
        'weekend_price',
        'max_guests',
        'min_nights',
        'cleaning_fee',
        'security_deposit',
    ];

    public function unavailableDates()
    {
        return $this->hasMany(UnavailableDate::class);
    }

    public function priceOverrides()
    {
        return $this->hasMany(PriceOverride::class);
    }

    public function bookingHolds()
    {
        return $this->hasMany(BookingHold::class);
    }
}
