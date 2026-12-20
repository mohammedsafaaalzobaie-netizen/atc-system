<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\AppPermissions;
use Illuminate\Console\Command;

/**
 * Gives a user the "Super Admin" role, which passes every permission check.
 * Needed once after installing, since only a Super Admin can manage roles.
 *
 *   php artisan app:make-super-admin you@example.com
 */
class MakeSuperAdmin extends Command
{
    protected $signature = 'app:make-super-admin {email : The email of an existing user}';

    protected $description = 'Give an existing user the Super Admin role';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No user with that email. Register the account first, then run this again.');

            return self::FAILURE;
        }

        AppPermissions::sync();
        $user->assignRole(AppPermissions::SUPER_ADMIN);

        $this->info("{$user->name} <{$user->email}> is now a Super Admin.");

        return self::SUCCESS;
    }
}
