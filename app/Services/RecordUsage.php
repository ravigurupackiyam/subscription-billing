<?php

namespace App\Services;

use App\Models\Merchant;
use App\Models\Customer;
use App\Models\UsageEvent;
use App\Models\UsageIdempotencyKey;
use App\Models\Invoice;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Carbon\CarbonImmutable;

class RecordUsage
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function handle(Merchant $merchant, array $data): bool
    {
        $customer = Customer::where('merchant_id', $merchant->id)
            ->where('external_ref', $data['customer_ref'])
            ->first();

        if (! $customer) {
            throw ValidationException::withMessages(['customer_ref' => 'Unknown customer.']);
        }

        $date = CarbonImmutable::parse($data['occurred_at'] ?? 'now')
            ->setTimezone(config('billing.timezone'))
            ->toDateString();

        return DB::transaction(function () use ($merchant, $customer, $data, $date) {

            $claimed = UsageIdempotencyKey::insertOrIgnore([
                'merchant_id' => $merchant->id,
                'idempotency_key' => $data['idempotency_key'],
            ]);

            if ($claimed === 0) {
                return false;
            }

            $this->ensureBillable($customer, $date);

            UsageEvent::insert([
                'merchant_id' => $merchant->id,
                'customer_id' => $customer->id,
                'units' => $data['units'],
                'occurred_on' => $date,
            ]);

            return true;
        }, 3);
    }

    private function ensureBillable(Customer $customer, string $date): void
    {
        $subscribed = $customer->subscriptions()
            ->whereDate('started_on', '<=', $date)
            ->where(fn($q) => $q->whereNull('ended_on')->orWhereDate('ended_on', '>=', $date))
            ->sharedLock()
            ->first();

        $invoiced = Invoice::where('customer_id', $customer->id)
            ->whereDate('period_start', '<=', $date)
            ->whereDate('period_end', '>=', $date)
            ->exists();

        if (! $subscribed || $invoiced) {
            throw ValidationException::withMessages([
                'occurred_at' => $invoiced ? 'This period is already invoiced.' : 'No subscription on this date.',
            ]);
        }
    }
}
