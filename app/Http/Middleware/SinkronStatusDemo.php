<?php

namespace App\Http\Middleware;

use App\Support\StatusPeminjaman;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Rapikan status peminjaman sebelum halaman dibaca.
class SinkronStatusDemo
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            StatusPeminjaman::jalankanSimulatorBilaSchedulerMati();
            StatusPeminjaman::batalkanTidakHadir();
        }

        return $next($request);
    }
}
