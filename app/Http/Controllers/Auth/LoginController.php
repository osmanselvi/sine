<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    /**
     * Handle user login.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|string|email|max:255',
            'password' => 'required|string',
        ]);

        if (Auth::guard('web')->attempt($validated, true)) {
            $user = Auth::guard('web')->user();
            if ($request->hasSession()) {
                $request->session()->regenerate();
            }
            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'success' => true,
                'data' => $user,
                'token' => $token,
                'message' => 'Giriş başarılı.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'E-posta veya şifre hatalı.',
        ], 401);
    }
}
