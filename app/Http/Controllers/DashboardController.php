<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\MerchantDashboard;

class DashboardController extends Controller
{
    public function show(Request $request, int $id, MerchantDashboard $dashboard)
    {
        $merchant = $request->attributes->get('merchant');
        dd($merchant);
    }
}
