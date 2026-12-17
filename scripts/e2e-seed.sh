#!/usr/bin/env bash
# Prepares the running Docker stack for the Playwright tests (tests/e2e): seeds the legal policies when missing,
# removes every @e2e.test account left by an earlier run and creates the two accounts the tests log in with (see
# tests/e2e/users.js). Safe to run repeatedly; the only accounts it touches are those whose email ends in @e2e.test.
set -euo pipefail

# The Terms/Privacy/Cookie policies (a fresh stack, as in CI, has none). Adds only a policy that has no version yet.
docker compose exec -T app php artisan db:seed --class=LegalSeeder --force

docker compose exec -T app php artisan tinker --execute='
    use App\Models\{Transaction, User};
    use BlazingSun\Gdpr\Facades\Gdpr;
    use BlazingSun\Gdpr\Models\Acceptance;
    use Illuminate\Support\Facades\Hash;

    // Payments outlive deleted accounts (GDPR: kept for accounting) and acceptances have no foreign key, so the
    // test ones are removed explicitly.
    $e2eIds = User::where("email", "like", "%@e2e.test")->pluck("id");
    Transaction::whereIn("user_id", $e2eIds)->delete();
    Acceptance::whereIn("user_id", $e2eIds)->delete();
    User::whereIn("id", $e2eIds)->get()->each->delete();

    // Accounts that accepted the current terms and privacy policy, so no re-acceptance dialog covers their pages.
    $account = function (string $email, array $extra = []): User {
        $user = User::forceCreate([
            "name" => "E2E ".strstr($email, "@", true), "email" => $email,
            "password" => Hash::make("e2e-password"), "email_verified_at" => now(),
        ] + $extra);
        Gdpr::recordAcceptance($user, request(), ["terms", "privacy"]);

        return $user;
    };

    $account("photographer@e2e.test");
    $connected = $account("connected@e2e.test", ["google_access_token" => "e2e-not-a-real-token", "google_token_expires_at" => now()->addDay()]);
    Transaction::createPayment($connected, "monthly", 5400, "pi_e2e_seed");

    echo "E2E accounts ready: ", User::where("email", "like", "%@e2e.test")->count(), "\n";
'
