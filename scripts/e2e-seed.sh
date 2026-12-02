#!/usr/bin/env bash
# Prepares the running Docker stack for the Playwright tests (tests/e2e): removes every @e2e.test account left by an
# earlier run and creates the two accounts the tests log in with (see tests/e2e/users.js). Safe to run repeatedly;
# it only ever touches accounts whose email ends in @e2e.test.
set -euo pipefail

docker compose exec -T app php artisan tinker --execute='
    use App\Models\{Transaction, User};
    use Illuminate\Support\Facades\Hash;

    User::where("email", "like", "%@e2e.test")->get()->each->delete();

    $account = fn (string $email, array $extra = []) => User::forceCreate([
        "name" => "E2E ".strstr($email, "@", true), "email" => $email,
        "password" => Hash::make("e2e-password"), "email_verified_at" => now(),
    ] + $extra);

    $account("photographer@e2e.test");
    $connected = $account("connected@e2e.test", ["google_access_token" => "e2e-not-a-real-token", "google_token_expires_at" => now()->addDay()]);
    Transaction::createPayment($connected, "monthly", 5400, "pi_e2e_seed");

    echo "E2E accounts ready: ", User::where("email", "like", "%@e2e.test")->count(), "\n";
'
