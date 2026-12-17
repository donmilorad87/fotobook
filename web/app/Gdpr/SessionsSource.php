<?php

namespace App\Gdpr;

use BlazingSun\Gdpr\Contracts\DataSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Database sign-in sessions (IP address, browser) and password reset requests (GDPR export + erasure; config/gdpr.php).
 */
class SessionsSource implements DataSource
{
    public function key(): string
    {
        return 'sessions';
    }

    public function label(): string
    {
        return 'Sign-in sessions';
    }

    public function export(Model $user): iterable
    {
        return DB::table($this->table())->where('user_id', $user->getKey())->orderBy('last_activity')->get()
            ->map(fn (object $session) => [
                'ip_address' => $session->ip_address,
                'browser' => $session->user_agent,
                'last_activity' => date(DATE_ATOM, (int) $session->last_activity),
            ])->all();
    }

    public function erase(Model $user): void
    {
        DB::table($this->table())->where('user_id', $user->getKey())->delete();
        DB::table(config('auth.passwords.users.table', 'password_reset_tokens'))->where('email', $user->getAttribute('email'))->delete();
    }

    private function table(): string
    {
        return (string) config('session.table', 'sessions');
    }
}
