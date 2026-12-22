<?php

namespace App\Http\Controllers;

use App\Services\SubscriptionService;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function store(Request $request, SubscriptionService $service)
    {
        $data = $request->validate([
            'customer_ref' => ['required', 'string', 'max:64'],
            'name' => ['nullable', 'string', 'max:255'],
            'plan_id' => ['required', 'integer'],
        ]);

        $subscription = $service->subscribe(
            $request->attributes->get('merchant'), $data['customer_ref'], $data['name'] ?? null, (int) $data['plan_id']
        );

        return response()->json($subscription->load('segments'), 201);
    }
    public function changePlan(Request $request, int $id, SubscriptionService $service)
    {
        $data = $request->validate(['plan_id' => ['required', 'integer']]);

        return $service->changePlan($request->attributes->get('merchant'), $id, (int) $data['plan_id'])->load('segments');
    }
}
