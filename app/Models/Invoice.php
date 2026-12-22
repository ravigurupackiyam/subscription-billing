<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = ['merchant_id', 'customer_id', 'subscription_id', 'period_start', 'period_end', 'base_amount', 'overage_amount', 'total'];
    public function lines()
    {
        return $this->hasMany(InvoiceLine::class);
    }
}
