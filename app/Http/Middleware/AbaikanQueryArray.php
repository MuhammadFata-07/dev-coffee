<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Semua filter dan pencarian di aplikasi ini berupa teks. Nilai array di alamat
 * (mis. ?q[]=x) dibuang supaya tidak memicu error 500.
 */
class AbaikanQueryArray
{
    public function handle(Request $request, Closure $next): Response
    {
        foreach ($request->query->all() as $kunci => $nilai) {
            if (is_array($nilai)) {
                $request->query->remove($kunci);
            }
        }

        return $next($request);
    }
}
