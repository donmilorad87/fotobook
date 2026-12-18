# Fotobook — Deployment Guide

**Production:** https://fotobook.blazingsun.space · Hostinger shared hosting · PHP 8.5 · MariaDB 11.8 · deployed by GitHub Actions over SSH.

The same hosting account also serves **blazingsun.space** (`public_html/`), **talkila** (`public_html/talkila/`) and **takovoberry** (`public_html/takovoberry/`). Fotobook's deploy only ever writes inside `public_html/fotobook/`; `scripts/deploy.sh` refuses any other target folder.

## 1. The pipeline

Workflow: `.github/workflows/ci-cd.yml`. **Tests run on every change. The site is deployed only when you push a release tag.**

| Event | Tests | Deploys |
|---|---|---|
| Pull request into `master` (opened, new commits, reopened, ready for review) | ✅ | ❌ |
| PR merged into `master`, or direct push to `master` | ✅ | ❌ |
| Release tag `vX.Y.Z` pushed | ✅ | ✅ only if every test **and** the release check pass |
| Manual run (Actions → CI/CD → Run workflow) on a branch | ✅ | ❌ |
| Manual run on a tag | ✅ | ✅ redeploys that release |

| Job | What it does |
|---|---|
| 🔍 Lint | `npm run lint` (ESLint, Stylelint, Pint; fails the build) and the tests of the release rules |
| 🧪 Tests | `composer install`, Vite build, PHPUnit (`web/tests`), then every migration up and down on MariaDB 11.8 |
| 📦 Release bundle (tags) | `scripts/build-release.sh`: git-tracked files of `web/`, production composer packages, the Vite build |
| 🏷️ Release check (tags) | `scripts/ci/check-release.sh`: tag is `v` + the version in the root `package.json`, higher than every earlier release, and the commit is already on `master` |
| 🚀 Deploy (tags) | `scripts/deploy.sh`: maintenance on → rsync changed files → migrate → caches → maintenance off → smoke test (`/up`, `/login`, and `.env` & co. are not public) |

If a deploy fails after maintenance mode was switched on, the site **stays in maintenance** (never half-deployed). Fix the cause and redeploy, or run `php artisan up` on the server.

## 2. GitHub settings

Repository → **Settings → Secrets and variables → Actions**.

| Name | Type | Value |
|---|---|---|
| `SSH_PRIVATE_KEY` | secret | contents of `~/.ssh/fotobook_deploy` (its public key is in `~/.ssh/authorized_keys` on the server) |
| `VITE_GOOGLE_API_KEY` | secret | Google API key compiled into the JavaScript (reads public Drive files in the browser) |
| `SSH_HOST` | variable | `46.202.158.29` |
| `SSH_PORT` | variable | `65002` |
| `SSH_USER` | variable | `u383076216` |
| `DEPLOY_PATH` | variable | `domains/blazingsun.space/public_html/fotobook` |

The deploy job runs in the `production` environment (Settings → Environments), where you can add required reviewers if you want to approve each deploy by hand.

## 3. The production `.env`

On the server: `domains/blazingsun.space/public_html/fotobook/.env` (permissions `600`). Deploys never upload, change or delete it. Template: `deploy/production.env.example`.

```bash
ssh -p 65002 -i ~/.ssh/fotobook_deploy u383076216@46.202.158.29
cd domains/blazingsun.space/public_html/fotobook
nano .env                       # edit
php artisan config:cache        # apply (only once the app is deployed)
```

**Payments are off in production** (`PRICING=false`): every account is free and unlimited, the pricing and checkout pages and the Stripe webhook answer 404, and no payment link is shown. Locally `PRICING=true` keeps the free-plan limits and Stripe (test mode). To charge in production later, set it to `true`, fill in the `STRIPE_*` values and run `php artisan config:cache`.

Never change `APP_KEY` after the first deploy. Same database engine as local Docker (MariaDB 11.8). Differences: sessions/cache/queue in the database instead of Redis, and RabbitMQ at CloudAMQP over TLS (`RABBITMQ_SSL=true`, port `5671`) instead of the local container.

`REDIS_ENABLED=false` and `RABBITMQ_ENABLED=false` are the production defaults: no picture cache, and images are uploaded to Google Drive inside the request, so CloudAMQP and the cron job in step 4 are only needed if you set `RABBITMQ_ENABLED=true`.

## 4. Cron job (hPanel → Advanced → Cron Jobs, every minute)

Shared hosting cannot keep a process running, so the upload worker is started every minute and stops itself after 55 seconds:

```
/usr/bin/php /home/u383076216/domains/blazingsun.space/public_html/fotobook/artisan rabbitmq:upload-worker --max-time=55 >> /dev/null 2>&1
```

Without it, image uploads from the desktop app time out. An upload that arrives in the few seconds between two runs waits for the next one.

**GDPR scheduler (always needed).** The GDPR package registers a daily `gdpr:retention` task (old consents, closed and unverified privacy requests, overdue digest to the admin). Add a second cron job, every minute:

```
/usr/bin/php /home/u383076216/domains/blazingsun.space/public_html/fotobook/artisan schedule:run >> /dev/null 2>&1
```

### GDPR package and policies

- **Package source.** `web/composer.json` installs `blazingsun/laravel-gdpr` (`^1.0`) from its public GitHub repository (`{"type": "vcs", "url": "https://github.com/donmilorad87/laravel-gdpr"}`), so local Docker builds, GitHub Actions and the release bundle all get it from `composer install`. A new package release: tag it in that repository, then `composer update blazingsun/laravel-gdpr` here.
- **Policies.** After the first deploy with the package run `php artisan db:seed --class=LegalSeeder --force` once (it only adds a document that has no version yet), replace the `[CONTROLLER …]` placeholders by publishing version 2 of each policy at `/adminportal/gdpr` → Policies, and fill in Contacts (controller, DPO, supervisory authority).

## 5. Releasing

Start on an up-to-date `master` with all your changes merged:

```bash
git checkout master && git pull

npm version patch          # 1.0.0 → 1.0.1  bug fixes
npm version minor          # 1.0.1 → 1.1.0  new features
npm version major          # 1.1.0 → 2.0.0  big/breaking API changes the desktop app must follow
# npm version edits package.json, copies the number into desktop/pubspec.yaml (scripts/sync-app-version.mjs),
# commits both as "Release 1.1.0" and creates the tag v1.1.0

git push origin master --follow-tags     # pushes the bump commit AND the tag
```

The very first release is `npm version 1.0.0`. No `npm install` is needed for releasing: the `version` hook uses
only Node itself (the root `package.json`'s one dev dependency, Playwright, is for the E2E tests). `npm version` refuses to run with uncommitted changes — commit or stash them first.

This starts one working run, `🚀 Release v1.1.0` (tests, release check, bundle, deploy). The master run for the
version-bump commit (`Release 1.1.0`) shows up as skipped: the release run tests that same commit.
The deploy also writes the version into `ASSETS_VERSION` on the server, so browsers fetch fresh assets.

| Rule | Example of a rejected tag |
|---|---|
| The tag must look like `vX.Y.Z` | `v1.0`, `1.0.0`, `v1.0.0-beta` |
| It must equal the `package.json` version at that commit | `v1.1.0` while `package.json` still says `1.0.0` |
| `desktop/pubspec.yaml` must carry the same version | `package.json` bumped by hand, pubspec forgotten |
| It must be higher than every earlier release | `v1.0.4` after `v1.0.5` exists |
| Its commit must already be on `master` | a tag on a feature branch |

Other root commands: `npm test` (web unit and feature tests in the local container), `npm run test:desktop`
(Flutter tests), `npm run test:ci` (release-rule and `npm version` tests), `npm run test:e2e` (Playwright, see below).

### Desktop app downloads

Every release tag also builds the desktop app on GitHub's Linux, Windows and macOS machines and attaches three files
to the GitHub release: `fotobook-linux-x64.tar.gz`, `fotobook-windows-x64.zip`, `fotobook-macos.zip`. The site's
Download page links to `https://github.com/donmilorad87/fotobook/releases/latest/download/<file>`, so it always
serves the newest build without storing anything on the web server. The web deploy waits for these builds: the site is
updated only after all three apps were built and published, so a new site is never live without its apps. If one
system fails to build, the other two are still published but the site is not deployed; fix the build and release
the next version. The apps are not code-signed, so Windows and macOS
ask the user to confirm the first start (the Download page explains how).

### Tests that gate a deploy

Every job below must pass before the deploy job starts; a failed test means nothing is uploaded to the server.

| Job | What runs |
|---|---|
| 🧪 Tests | PHPUnit unit + feature tests, Vite build, all migrations on MariaDB 11.8 |
| 🎭 E2E | the whole Docker stack (`docker compose up`) with Playwright driving Chromium against it, desktop + mobile |
| 🖥️ Desktop | `flutter test` |
| 🔍 Lint | `npm run lint` (ESLint, Stylelint, Pint), release-rule and `npm version` tests |

Run the E2E tests locally against your running stack: `npm install` once, then `npm run test:e2e`. It first runs
`scripts/e2e-seed.sh`, which deletes and re-creates the `@e2e.test` accounts (it touches no other account).
The profile-popup test is skipped when `PRICING` is not `true` in `web/.env`.

### Test groups

Every test file belongs to at least one feature group in `tests/groups.json` (`auth`, `galleries`, `orders`,
`uploads`, `payments`, `admin`, `gdpr`, `downloads`, `tooling`), per kind: `php` (PHPUnit), `e2e` (Playwright),
`desktop` (Flutter), `unit` (node --test). `scripts/test-groups.mjs` runs them with the usual commands:

```bash
npm run test:groups -- --list            # groups, descriptions, file counts
npm run test:groups -- auth,payments     # those groups, every kind (PHPUnit in fotobook_app, Playwright, Flutter)
npm run test:groups -- all --kind=php    # one kind only
npm run test:groups -- --check           # fails if a test file is in no group or a pattern matches nothing (CI lint)
```

CI: a push or PR picks its groups with a flag: `[test: gdpr]` or `[test: auth,gdpr]` in the head commit message
(push) or the PR title (PR); `[test: all]` or no flag runs all, and an unknown name fails the run with the list of valid
names. Release tags always run `all`. A manual run (Actions → Run workflow) takes a **Test groups** value such as
`auth,gdpr` instead. The 🧭 Test groups job (`scripts/ci/pick-groups.mjs`) decides and shows the groups and why in the
run summary. Each test job runs only its selected files and skips its tests when there are none. New test file → add
it to a group, or the lint job fails.

## 6. Running the steps by hand

```bash
npm run test:ci                                         # release rules and the npm version hook
(cd web && php artisan test)                            # PHPUnit
VITE_GOOGLE_API_KEY=… scripts/build-release.sh release  # bundle (needs php 8.5, composer, node 22)
SSH_HOST=46.202.158.29 SSH_PORT=65002 SSH_USER=u383076216 SSH_KEY_FILE=~/.ssh/fotobook_deploy \
  DEPLOY_PATH=domains/blazingsun.space/public_html/fotobook scripts/deploy.sh
```

## 7. Rolling back

Redeploy the previous release: Actions → CI/CD → Run workflow → choose the older tag under "Use workflow from". Migrations are not rolled back automatically.

## 8. Logs

`storage/logs/laravel-YYYY-MM-DD.log` on the server; the Actions run summary shows what each deploy sent and deleted.
