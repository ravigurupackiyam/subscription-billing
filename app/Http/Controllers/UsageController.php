<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\StoreUsageRequest;
use App\Services\RecordUsage;

class UsageController extends Controller
{
    public function store(StoreUsageRequest $request, RecordUsage $recorder)
    {
        $created = $recorder->handle($request->attributes->get('merchant'), $request->validated());
        return response()->json(['duplicate' => ! $created], $created ? 201 : 200);
    }
}
