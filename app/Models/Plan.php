<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = ['merchant_id', 'name', 'base_price', 'billing_cycle', 'included_units', 'overage_rate'];
    public function merchant()
    {
        return $this->belongsTo(Merchant::class);
    }
}
