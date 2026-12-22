<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Merchant extends Model
{
    protected $fillable = ['name', 'api_key', 'api_key_hash'];
    protected $hidden = ['api_key', 'api_key_hash'];
    public function plans()
    {
        return $this->hasMany(Plan::class);
    }
    public function customers()
    {
        return $this->hasMany(Customer::class);
    }
}
