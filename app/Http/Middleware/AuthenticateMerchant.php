<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Merchant;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateMerchant
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) $request->header('X-Api-Key');
        dd(Merchant::where('api_key_hash', hash('sha256', $key))->first());
        $merchant = $key === '' ? null : Merchant::where('api_key_hash', hash('sha256', $key))->first();
        abort_if(! $merchant, 401, 'Invalid API key.');
        $request->attributes->set('merchant', $merchant);
        return $next($request);
    }
}
