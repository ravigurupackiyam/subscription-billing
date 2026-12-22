<?php

namespace App\Http\Controllers;

use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MerchantController extends Controller
{
    public function createMerchants(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);

        $apiKey = 'key_' . Str::random(40);
        $merchant = Merchant::create(['name' => $data['name'], 'api_key' => $apiKey, 'api_key_hash' => hash('sha256', $apiKey)]);

        return response()->json([
            'id' => $merchant->id,
            'name' => $merchant->name,
            'api_key' => $apiKey,
        ], 201);
    }
    public function createCustomers(Request $request)
    {
        $merchant = $request->attributes->get('merchant');

        $data = $request->validate([
            'customer_ref' => [
                'required',
                'string',
                'max:64',
                Rule::unique('customers', 'external_ref')->where('merchant_id', $merchant->id)
            ],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $customer = $merchant->customers()->create([
            'external_ref' => $data['customer_ref'],
            'name' => $data['name'],
        ]);

        return response()->json($customer, 201);
    }
}
