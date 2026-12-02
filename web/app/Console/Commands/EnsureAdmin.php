<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;

class EnsureAdmin extends Command
{
    protected $signature = 'admin:ensure';

    protected $description = 'Create or update the /adminportal account from ADMIN_USERNAME and ADMIN_PASSWORD';

    public function handle(): int
    {
        $username = config('admin.username');
        $password = config('admin.password');

        if (! is_string($username) || $username === '' || ! is_string($password) || $password === '') {
            $this->warn('ADMIN_USERNAME / ADMIN_PASSWORD are not set; no admin account was created.');

            return Command::SUCCESS;
        }

        Admin::updateOrCreate(['username' => $username], ['password' => $password]);
        $this->info("Admin account \"{$username}\" is ready.");

        return Command::SUCCESS;
    }
}
