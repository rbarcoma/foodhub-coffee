<?php

namespace App\Http\Controllers;
use App\Models\LoginHistory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    protected function authenticated(Request $request, $user)
    {
        LoginHistory::create([
            'user_id' => $user->id,
            'login_at' => now(),
            'ip' => $request->ip(),
            'user_agent' => substr($request->header('User-Agent'),0,1000),
        ]);
    }
}
