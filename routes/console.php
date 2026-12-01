<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

Artisan::command('user:create', function () {
    $name = text('Name', required: true);
    $email = text('Email', required: true, validate: fn ($v) => match (true) {
        ! filter_var($v, FILTER_VALIDATE_EMAIL) => 'Enter a valid email.',
        User::where('email', $v)->exists() => 'This email is already used.',
        default => null,
    });
    $pass = password('Password', required: true, validate: fn ($v) => strlen($v) < 8 ? 'At least 8 characters.' : null);
    $role = select('Role', ['staff', 'admin'], default: 'staff');

    User::create(['name' => $name, 'email' => $email, 'password' => $pass, 'role' => $role]);

    $this->info("User $email created.");
})->purpose('Create a staff or admin account');

/*
 * Shared hosting has no always-running worker, so cron runs
 * `php artisan schedule:run` every minute and this picks up queued
 * biodatas. --max-time keeps each run inside the one-minute window.
 */
Schedule::command('queue:work --stop-when-empty --tries=3 --timeout=170 --max-time=55')
    ->everyMinute()
    ->withoutOverlapping(5);

// Lets the deploy page show whether cron is running
Schedule::call(fn () => Cache::put('agent:cron_last_run', now(), now()->addDay()))->everyMinute();

Schedule::command('agent:prune')->dailyAt('03:00');
