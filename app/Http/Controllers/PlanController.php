<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlanController extends Controller
{
    public function store(Request $request)
    {
        $merchant = $request->attributes->get('merchant');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('plans')->where('merchant_id', $merchant->id)],
            'base_price' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'billing_cycle' => ['required', Rule::in(['monthly', 'yearly'])],
            'included_units' => ['required', 'integer', 'min:0'],
            'overage_rate' => ['required', 'numeric', 'min:0', 'decimal:0,4'],
        ]);

        return response()->json($merchant->plans()->create($data), 201);
    }
    public function update(Request $request, int $id)
    {
        $plan = $request->attributes->get('merchant')->plans()->findOrFail($id);

        $plan->update($request->validate([
            'base_price' => ['sometimes', 'numeric', 'min:0', 'decimal:0,2'],
            'included_units' => ['sometimes', 'integer', 'min:0'],
            'overage_rate' => ['sometimes', 'numeric', 'min:0', 'decimal:0,4'],
        ]));

        return $plan;
    }
}
