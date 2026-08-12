<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class CheckIfAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
public function handle(Request $request, Closure $next): Response
{
    $user = Auth::guard('student')->user();

    if ($user && $user->role === 'admin') {
        return $next($request);
    }

    return response()->json(['message' => 'لا صلاحية لك'], 403);
}
}