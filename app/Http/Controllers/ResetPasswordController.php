<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\ResetsPasswords;

class ResetPasswordController extends Controller
{
    use ResetsPasswords;

    protected $redirectTo = '/login';

    protected function sendResetResponse($response)
    {
        auth()->logout();

        return redirect()->route('login')
            ->with('status', trans($response));
    }
}
