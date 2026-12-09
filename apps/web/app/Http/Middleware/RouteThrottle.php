<?php

namespace App\Http\Middleware;

use Illuminate\Routing\Middleware\ThrottleRequests;

/**
 * Pengganti alias `throttle`: kuota dihitung per endpoint (metode + pola rute), bukan satu penghitung bersama
 * untuk semua rute. Bawaan Laravel memakai kunci yang sama (pengguna atau IP) untuk setiap `throttle:N,M`,
 * sehingga misalnya 70 simpan sesi (240/menit) ikut menghabiskan kuota bootstrap (60/menit).
 */
class RouteThrottle extends ThrottleRequests
{
    protected function resolveRequestSignature($request)
    {
        $route = $request->route();
        $where = $route ? implode('|', $route->methods()).' '.$route->uri() : $request->method().' '.$request->path();

        return sha1(parent::resolveRequestSignature($request).'|'.$where);
    }
}
