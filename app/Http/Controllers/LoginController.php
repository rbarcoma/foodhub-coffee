<?php

namespace App\Http\Controllers;

use App\Models\LoginHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Auth\AuthenticatesUsers;

class LoginController extends Controller
{
    use AuthenticatesUsers;  // 🔥 THIS IS THE KEY!

    protected function authenticated(Request $request, $user)
    {
        LoginHistory::create([
            'user_id' => $user->id,
            'login_at' => now(),
            'ip' => $request->ip(),
            'user_agent' => substr($request->header('User-Agent'), 0, 1000),
        ]);
    }

    // OPTIONAL: where to redirect after login
    protected $redirectTo = '/dashboard';
}
