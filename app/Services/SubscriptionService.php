<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    /**
     * Create a new class instance.
     */
    public function __construct(private PlanCache $plans)
    {
        //
    }
    public function subscribe(Merchant $merchant, string $ref, ?string $name, int $planId): Subscription
    {
        $plan = $this->plan($merchant, $planId);

        return DB::transaction(function () use ($merchant, $ref, $name, $plan) {
            $customer = $merchant->customers()->firstOrCreate(['external_ref' => $ref], ['name' => $name ?? $ref]);
            Customer::whereKey($customer->id)->lockForUpdate()->first(); // one subscribe at a time

            if ($customer->subscriptions()->whereNull('ended_on')->exists()) {
                $this->fail('customer_ref', 'Customer already has an active subscription.');
            }

            $subscription = $customer->subscriptions()->create([
                'merchant_id' => $merchant->id,
                'started_on' => $this->today(),
            ]);
            $subscription->segments()->create($this->terms($plan, $this->today()));

            return $subscription;
        });
    }
    public function changePlan(Merchant $merchant, int $subscriptionId, int $planId): Subscription
    {
        $plan = $this->plan($merchant, $planId);

        return DB::transaction(function () use ($merchant, $subscriptionId, $plan) {
            $subscription = Subscription::where('merchant_id', $merchant->id)
                ->whereNull('ended_on')->lockForUpdate()->findOrFail($subscriptionId);
            $current = $subscription->segments()->whereNull('ends_on')->firstOrFail();

            if ($current->plan_id === $plan['id']) {
                return $subscription;
            }
            if ($current->billing_cycle !== $plan['billing_cycle']) {
                $this->fail('plan_id', 'The new plan must have the same billing cycle.');
            }

            $today = $this->today();
            $terms = $this->terms($plan, $today);

            if ($current->starts_on->toDateString() === $today) {
                $current->update($terms);
            } else {
                $current->update(['ends_on' => CarbonImmutable::parse($today)->subDay()->toDateString()]);
                $subscription->segments()->create($terms);
            }

            return $subscription;
        });
    }
    private function plan(Merchant $merchant, int $id): array
    {
        $plan = $this->plans->get($id);

        if (! $plan || (int) $plan['merchant_id'] !== $merchant->id) {
            $this->fail('plan_id', 'Unknown plan.');
        }

        return $plan;
    }
    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
    private function today(): string
    {
        return CarbonImmutable::today(config('billing.timezone'))->toDateString();
    }
    private function terms(array $plan, string $from): array
    {
        return ['plan_id' => $plan['id'], 'starts_on' => $from]
            + array_intersect_key($plan, array_flip(['base_price', 'billing_cycle', 'included_units', 'overage_rate']));
    }
}
