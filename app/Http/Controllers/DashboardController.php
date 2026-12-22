<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\MerchantDashboard;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public function show(Request $request, int $id, MerchantDashboard $dashboard)
    {
        $merchant = $request->attributes->get('merchant');
        abort_if($merchant->id !== $id, 403);

        return Cache::remember("dashboard:{$id}", 60, fn () => json_decode(json_encode($dashboard->build($merchant)), true));
    }
}
