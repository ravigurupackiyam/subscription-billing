<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = ['merchant_id', 'external_ref', 'name'];
    public function merchant()
    {
        return $this->belongsTo(Merchant::class);
    }
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }
}
