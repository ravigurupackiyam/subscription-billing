<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionSegment extends Model
{
    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date'];

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }
}
