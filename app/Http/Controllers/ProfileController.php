<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use App\Models\LoginHistory;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class ProfileController extends Controller
{

    public function index(Request $request)
    {
        $user = $request->user();

        $loginHistories = LoginHistory::where('user_id', $user->id)
            ->orderByDesc('login_at')
            ->paginate(15);

        $activeSession = LoginHistory::where('user_id', $user->id)
            ->whereNull('logout_at')
            ->orderByDesc('login_at')
            ->first();

        $activeDuration = null;
        if ($activeSession) {
            $activeDuration = Carbon::parse($activeSession->login_at)
                ->diff(Carbon::now())
                ->format('%H:%I:%S');
        }

        // ------- ATTENDANCE SUMMARY CALCULATIONS ------- //

        $allLogs = LoginHistory::where('user_id', $user->id)->get();

        // Convert duration_seconds into hours per entry
        $weeklyHours = 0;
        $weeklyDays = 0;

        $monthlyHours = 0;
        $monthlyDays = 0;

        $yearlyHours = 0;
        $yearlyDays = 0;

        foreach ($allLogs as $log) {
            $duration = $log->duration_seconds ?? 0;
            $hours = $duration / 3600; // convert seconds to hours

            if ($log->login_at) {
                // Weekly summary
                if ($log->login_at->isCurrentWeek()) {
                    $weeklyHours += $hours;
                    $weeklyDays++;
                }

                // Monthly summary
                if ($log->login_at->isCurrentMonth()) {
                    $monthlyHours += $hours;
                    $monthlyDays++;
                }

                // Yearly summary
                if ($log->login_at->isCurrentYear()) {
                    $yearlyHours += $hours;
                    $yearlyDays++;
                }
            }
        }

        return view('profile.profile-index', compact(
            'user',
            'loginHistories',
            'activeSession',
            'activeDuration',
            'weeklyHours',
            'weeklyDays',
            'monthlyHours',
            'monthlyDays',
            'yearlyHours',
            'yearlyDays'
        ));
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'contact' => 'nullable|digits:11',
            'email' => ['required','email', Rule::unique('users')->ignore($user->id)],
            'hire_date' => 'nullable|date',
            'avatar' => 'nullable|image|max:2048'
        ]);


        // handle avatar
        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars', 'public');
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $user->avatar = $path;
        }

        // fill fields explicitly
        $user->name = $data['name'];
        $user->contact = $data['contact'] ?? $user->contact;
        $user->email = $data['email'];
        $user->hire_date = $data['hire_date'] ?? null;

        $user->save();

        return redirect()->route('profile.index')->with('success', 'Profile updated successfully!.');
    }


    public function updatePassword(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'current_password' => ['required'],
            'password' => [
                'required',
                'string',
                'min:8',
                'regex:/[a-z]/',
                'regex:/[A-Z]/',
                'regex:/[0-9]/',
                'regex:/[@$!%*#?&]/', 
                'confirmed'
            ],
        ], [
            'password.regex' => 'Password must contain at least 1 uppercase, 1 lowercase, 1 number, and 1 special character.'
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            return redirect()->back()->withErrors(['current_password' => 'Incorrect current password.']);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return redirect()->route('profile.index')->with('success', 'Password changed successfully.');
    }


    // Optional JSON endpoint for ajax datatable
    public function loginHistory(Request $request)
    {
        $user = $request->user();
        $histories = LoginHistory::where('user_id', $user->id)
            ->orderByDesc('login_at')
            ->get()
            ->map(function ($h) {
                return [
                    'login_at' => $h->login_at ? $h->login_at->format('Y-m-d H:i:s') : null,
                    'logout_at' => $h->logout_at ? $h->logout_at->format('Y-m-d H:i:s') : null,
                    'duration' => $h->duration_seconds ? gmdate('H:i:s', $h->duration_seconds) : null,
                ];
            });

        return response()->json($histories);
    }
}
