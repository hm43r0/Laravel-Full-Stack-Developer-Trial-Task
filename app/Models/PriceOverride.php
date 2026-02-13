<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceOverride extends Model
{
    protected $fillable = ['listing_id', 'date', 'price'];

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }
}
