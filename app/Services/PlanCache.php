<?php

namespace App\Services;

use App\Models\Plan;
use Illuminate\Support\Facades\Cache;

class PlanCache
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function get(int $id): ?array
    {
        return Cache::remember(self::key($id), now()->addMinutes(10), fn() => Plan::find($id)?->attributesToArray());
    }

    public static function key(int $id): string
    {
        return "plan:{$id}";
    }
}
