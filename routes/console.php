<?php

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('users:make-admin {email}', function (string $email) {
    $user = User::where('email', $email)->first();

    if (! $user) {
        $this->error("No user found with email [{$email}].");

        return Command::FAILURE;
    }

    $user->update(['role' => 'admin']);
    $this->info("{$user->email} is now an admin.");

    return Command::SUCCESS;
})->purpose('Promote an existing user to admin');
