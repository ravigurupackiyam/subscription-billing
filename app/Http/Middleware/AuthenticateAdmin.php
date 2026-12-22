<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('billing.admin_token');
        abort_if($expected === '' || ! hash_equals($expected, (string) $request->bearerToken()), 401, 'Invalid admin token.');
        return $next($request);
    }
}
