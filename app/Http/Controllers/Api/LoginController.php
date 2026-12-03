<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{

    public function login(Request $request)
    {
        $request->validate([
            'usertype' => 'required|string',
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $key = 'login:' . Str::lower($request->input('username')) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json([
                'success' => false,
                'message' => 'Too many login attempts. Try again later.',
                'retry_after' => RateLimiter::availableIn($key),
            ], 429);
        }

        $user = DB::table('mstr_emp')
            ->select('id', 'fullname', 'uname', 'upass', 'utype', 'masterpass', 'addr')
            ->where('uname', $request->input('username'))
            ->where('utype', $request->input('usertype'))
            ->where('status', '1')
            ->first();

        if (!$user || (
            !hash_equals((string) $user->upass, md5($request->input('password'))) &&
            !hash_equals((string) $user->masterpass, md5($request->input('password')))
        )) {
            RateLimiter::hit($key, 60);

            return response()->json([
                'success' => false,
                'message' => 'Invalid Credential',
            ], 401);
        }

        RateLimiter::clear($key);

        // Generate a new authentication key
        $authKey = Str::random(64);

        // Update authentication key in database
        DB::table('mstr_emp')
            ->where('id', $user->id)
            ->update([
                'auth_key' => $authKey,
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'user' => [
                'id'       => $user->id,
                'fullname' => $user->fullname,
                'username' => $user->uname,
                'usertype' => $user->utype,
                'auth'     => $authKey,
                'location' => $user->addr
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $user_id = (int) $request->input('user_id');
        $auth    = trim($request->input('auth', ''));

        if ($user_id <= 0 || empty($auth)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid authentication credentials',
            ], 401);
        }

        $updated = DB::table('mstr_emp')
            ->where('id', $user_id)
            ->where('auth_key', $auth)
            ->update([
                'auth_key' => null,
            ]);

        if (!$updated) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid authentication credentials',
            ], 401);
        }

        return response()->json([
            'success' => true,
            'message' => 'Logout successful',
        ]);
    }
}
