<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('pos:setup-admin', function () {
    $user = \App\Models\User::where('role', 'superadmin')->where('email', 'superadmin@pos.test')->firstOrFail();
    $email = $this->ask('Administrator email');
    $password = $this->secret('New password (at least 12 characters)');
    validator(compact('email', 'password'), [
        'email' => ['required', 'email', 'unique:users,email'],
        'password' => ['required', 'string', 'min:12', 'max:72'],
    ])->validate();
    $user->update(compact('email', 'password'));
    $this->info('Administrator configured.');
})->purpose('Configure the initial administrator once');
