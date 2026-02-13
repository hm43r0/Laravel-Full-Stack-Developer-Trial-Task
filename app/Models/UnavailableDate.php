<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnavailableDate extends Model
{
    protected $fillable = ['listing_id', 'date'];

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }
}
