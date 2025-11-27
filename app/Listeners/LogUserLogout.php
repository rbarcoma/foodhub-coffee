<?php

namespace App\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use App\Models\LoginHistory;
use Illuminate\Auth\Events\Logout;

class LogUserLogout
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(Logout $event)
    {
        $history = LoginHistory::where('user_id', $event->user->id)
            ->whereNull('logout_at')
            ->latest('login_at')
            ->first();

        if ($history) {
            $history->update([
                'logout_at' => now(),
                'duration_seconds' => now()->diffInSeconds($history->login_at),
            ]);
        }
    }
}
