<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceLine extends Model
{
    protected $fillable = ['invoice_id', 'subscription_segment_id', 'from_date', 'to_date', 'included_units', 'used_units', 'overage_units', 'base_amount', 'overage_amount'];
    public $timestamps = false;
}
