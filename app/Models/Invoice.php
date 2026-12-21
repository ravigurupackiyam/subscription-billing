<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    public function lines()
    {
        return $this->hasMany(InvoiceLine::class);
    }
}
