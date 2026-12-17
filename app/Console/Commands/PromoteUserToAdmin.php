<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:promote-admin {email : Email address of the registered account to promote}')]
#[Description('Promote a registered account to the admin role.')]
class PromoteUserToAdmin extends Command
{
    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->error('No registered account was found for that email.');

            return self::FAILURE;
        }

        if ($user->isAdmin()) {
            $this->info('This account already has the admin role.');

            return self::SUCCESS;
        }

        $user->forceFill(['role' => 'admin'])->save();
        $this->info("{$user->email} can now manage the application.");

        return self::SUCCESS;
    }
}
