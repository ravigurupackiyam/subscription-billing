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

    public function toTerms(): array
    {
        return [
            'id' => $this->id,
            'starts_on' => $this->starts_on->toDateString(),
            'ends_on' => $this->ends_on?->toDateString(),
            'base_price' => (string) $this->base_price,
            'included_units' => (int) $this->included_units,
            'overage_rate' => (string) $this->overage_rate,
        ];
    }
}
