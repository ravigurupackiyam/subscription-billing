<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    protected $fillable = ['merchant_id', 'customer_id', 'started_on', 'ended_on'];
    protected $casts = ['started_on' => 'date', 'ended_on' => 'date'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function segments()
    {
        return $this->hasMany(SubscriptionSegment::class)->orderBy('starts_on');
    }
}
