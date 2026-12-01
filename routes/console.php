<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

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
