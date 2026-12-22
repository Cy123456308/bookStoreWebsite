<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AdminTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $authHeader = $request->header('Authorization', '');

        if (!preg_match('/^Bearer\s+(.+)$/i', $authHeader, $m)) {
            return response()->json(['error' => 'unauthorized'], 401);
        }

        $token = $m[1];

        $exists = DB::table('admin_tokens')
            ->where('token', $token)
            ->exists();

        if (!$exists) {
            return response()->json(['error' => 'unauthorized'], 401);
        }

        return $next($request);
    }
}
