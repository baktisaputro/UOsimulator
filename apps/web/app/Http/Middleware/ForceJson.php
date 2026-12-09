<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** API v1 selalu JSON: galat validasi jadi 422 JSON, bukan pengalihan halaman. */
class ForceJson
{
    public function handle(Request $request, Closure $next)
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
