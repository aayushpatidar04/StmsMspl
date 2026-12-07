<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdminCommand extends Command
{
    protected $signature = 'stms:create-admin {--name=} {--email=}';

    protected $description = 'Create the initial System Administrator account (password is prompted, never hard-coded).';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Administrator name', 'System Administrator');
        $email = $this->option('email') ?: $this->ask('Administrator email');
        $password = $this->secret('Password (min 8 chars, letters and numbers)');
        $confirm = $this->secret('Confirm password');

        $v = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirm],
            ['name' => 'required', 'email' => 'required|email|unique:users,email', 'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()]]
        );
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }
        User::create(['name' => $name, 'email' => $email, 'password' => $password, 'role' => 'system_admin', 'is_active' => true]);
        $this->info("Administrator {$email} created. Log in at ".url('/login'));

        return self::SUCCESS;
    }
}
