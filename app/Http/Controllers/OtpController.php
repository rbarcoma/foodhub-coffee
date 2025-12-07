<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Support\Facades\Password;

class OtpController extends Controller
{
    private function generateOTP($email)
    {
        $otp = rand(1000, 9999);

        DB::table('otps')->updateOrInsert(
            ['email' => $email],
            [
                'otp' => $otp,
                'expires_at' => now()->addMinutes(5),
                'created_at' => now(),
                'updated_at' => now()
            ]
        );

        return $otp;
    }

    public function sendOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return back()->withErrors(['email' => 'Email is not registered!'])->withInput();
        }

        $otp = $this->generateOTP($request->email);
        Mail::to($request->email)->send(new OtpMail($request->email, $otp));

        return redirect()->route('otp.verify', ['email' => $request->email]);
    }

    public function showVerifyForm(Request $request)
    {
        return view('auth.verify-otp', ['email' => $request->email]);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|min:4|max:4'
        ]);

        $record = DB::table('otps')->where('email', $request->email)->first();

        if (!$record) {
            return back()->withErrors(['otp' => 'OTP not found']);
        }

        if ($record->otp != $request->otp) {
            return back()->withErrors(['otp' => 'Incorrect OTP']);
        }

        if (now()->greaterThan($record->expires_at)) {
            return back()->withErrors(['otp' => 'OTP expired']);
        }

        // User must exist
        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return back()->withErrors(['otp' => 'Email not registered']);
        }

        // generate password reset token
        $token = Password::createToken($user);

        // Redirect to reset password page
        return redirect()->route('password.reset', [
            'token' => $token,
            'email' => $request->email
        ]);
    }
}
