<?php

namespace App\Http\Controllers;
use App\Models\LoginHistory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class LogoutController extends Controller
{
    public function logout(Request $request)
    {
        $user = $request->user();

        $last = LoginHistory::where('user_id', $user->id)
            ->orderByDesc('login_at')
            ->first();

        if ($last && !$last->logout_at) {
            $last->update([
                'logout_at' => now(),
                'duration_seconds' => now()->diffInSeconds($last->login_at ?? now())
            ]);
        }

        auth()->logout();
        $request->session()->invalidate();
        return redirect('/');
    }

}
