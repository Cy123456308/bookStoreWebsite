<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = DB::table('admin_users')
            ->where('username', $request->input('username'))
            ->first();

        if (!$user || !Hash::check($request->input('password'), $user->password_hash)) {
            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        $token = Str::random(64);

        DB::table('admin_tokens')->insert([
            'token' => $token,
            'admin_user_id' => $user->id,
            'created_at' => now(),
        ]);

        return response()->json(['token' => $token]);
    }

    public function logout(Request $request): JsonResponse
    {
        $authHeader = $request->header('Authorization', '');
        if (preg_match('/^Bearer\s+(.+)$/i', $authHeader, $m)) {
            DB::table('admin_tokens')->where('token', $m[1])->delete();
        }
        return response()->json(['ok' => true]);
    }
}
