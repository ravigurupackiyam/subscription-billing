<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyUsage extends Model
{
    public $timestamps = false;
    protected $fillable = ['merchant_id', 'customer_id', 'usage_date', 'units'];
}
