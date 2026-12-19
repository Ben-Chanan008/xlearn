<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'app:make-admin {email : The email of an existing account}';

    protected $description = 'Make an existing user an admin (admins can never sign up through the form)';

    public function handle(): int
    {
        $user = User::firstWhere('email', $this->argument('email'));

        if (! $user) {
            $this->error("No user with the email {$this->argument('email')}.");

            return self::FAILURE;
        }

        if ($user->isAdmin()) {
            $this->info("{$user->fullName()} is already an admin.");

            return self::SUCCESS;
        }

        if (! $this->confirm("Make {$user->fullName()} ({$user->role}) an admin?", true)) {
            $this->line('Nothing changed.');

            return self::SUCCESS;
        }

        // role isn't fillable, so it's set here on purpose
        $user->forceFill(['role' => 'admin'])->save();

        $this->info("{$user->fullName()} is now an admin.");

        return self::SUCCESS;
    }
}
