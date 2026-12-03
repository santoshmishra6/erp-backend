<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class VerifyApiAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $userId = (int) $request->header('X-User-Id');
        $auth = trim($request->header('X-Auth-Token', ''));

        if ($userId <= 0 || $auth === '') {
            return response()->json([
                'success' => false,
                'message' => 'Authentication credentials are required.',
            ], 401);
        }

        $user = DB::table('mstr_emp')
            ->select('id', 'fullname', 'uname', 'utype')
            ->where('id', $userId)
            ->where('auth_key', $auth)
            ->where('status', '1')
            ->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Please login again.',
            ], 401);
        }

        $request->attributes->set('api_user', $user);

        return $next($request);
    }
}