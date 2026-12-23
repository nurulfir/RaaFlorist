<?php

namespace App\Listeners;

use App\Models\Login;
use Illuminate\Auth\Events\Login as LoginEvent;

class RecordLogin
{
    public function handle(LoginEvent $event): void
    {
        Login::create([
            'user_id' => $event->user->id,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'login_at' => now(),
        ]);
    }
}
