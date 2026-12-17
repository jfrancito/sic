<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class Authaw
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Session::has('usuario')) {
            return $next($request);
        }

        return redirect()->to('/login');
    }
}