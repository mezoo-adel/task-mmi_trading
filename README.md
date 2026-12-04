# Rackline

A secure miner dashboard on the Laravel + Vue/Inertia starter. Hosted WorkOS AuthKit handles registration, login, and TOTP multi-factor auth; the app itself stores no passwords, MFA secrets, or TOTP verification logic. Authenticated owners manage an inventory of miners (name, IP, pool URL, worker name), change pool URLs with an audit trail, and upload a private re-encoded profile picture.

## Prerequisites

- PHP 8.4.1+ with `ext-gd` (avatar re-encoding) and `ext-fileinfo` (real MIME detection) enabled.
- Composer and Node 22+.
- A WorkOS account with an AuthKit application (owner steps below).

## Local setup

```bash
composer setup          # installs dependencies, copies .env, migrates, builds assets
```

For an existing checkout with dependencies already installed, run `php artisan migrate` to apply the `miners`, `miner_pool_changes`, and `users.avatar_path` migrations.

Then fill in the WorkOS credentials in `.env` (`WORKOS_CLIENT_ID`, `WORKOS_API_KEY`). `WORKOS_REDIRECT_URL` must equal `${APP_URL}/authenticate` — keep `APP_URL=http://localhost:8000` consistent; do not mix `127.0.0.1`, port `5173`, or a tunnel hostname with `localhost`.

```bash
composer dev            # serves the app with Vite HMR
```

## WorkOS configuration (owner steps)

Configure **Staging** for local testing and **Production** separately before deploying. Use each environment's own Client ID and API key, and configure Hosted UI, sign-up, and MFA in both.

Rackline uses the WorkOS Hosted UI so you can try sign-up, email/password, authenticator-app TOTP, and passkeys (including prompts for existing password users to create one) without app-specific authentication screens. The same integration lets you try Google sign-in (OAuth) when the provider is enabled and Enterprise SSO through the Staging Test Identity Provider. These are separate sign-in methods managed in WorkOS, not additional Laravel login endpoints.

1. **Redirects** (Staging AuthKit application settings):
    - Default redirect: `http://localhost:8000/authenticate`
    - Initiate login: `http://localhost:8000/login`
    - Sign-out: `http://localhost:8000`
    - App-driven registration uses `/register`; the dashboard's optional Sign-up URL is not required.
    - For Production, use the same paths on the deployed HTTPS origin and set `APP_URL` and `WORKOS_REDIRECT_URL` to match. Don't use `localhost`.
2. **Authentication > Features > Multi-factor auth**: set to **Required**. Enable email/password and hosted signup so first-time users enroll an authenticator app.
3. For literal TOTP on every fresh sign-in, leave **passkeys and SSO disabled**: user-verified passkeys satisfy WorkOS MFA without TOTP, SSO is governed by the upstream provider, and AuthKit exposes no per-session TOTP-completion claim (see [WorkOS MFA](https://workos.com/docs/authkit/mfa) and [Passkeys](https://workos.com/docs/authkit/passkeys) docs).
4. Smoke check after configuring: a fresh sign-up and a subsequent clean sign-in must both demand a valid TOTP before an authenticated Laravel session is established. Also verify logout returns to the home page and a subsequent protected-page visit redirects to login.

**Troubleshooting a 403 after sign-up or sign-in:** Start and finish on the same app origin. If you start from an HTTPS tunnel but WorkOS redirects to `http://localhost:8000/authenticate`, the browser won't send the tunnel's Laravel session cookie to localhost, so Laravel can't match the callback `state`. Either start a fresh flow entirely on `http://localhost:8000`, or set `APP_URL`, `WORKOS_REDIRECT_URL`, and the WorkOS Staging redirect, initiate-login, and sign-out URLs to use the tunnel's HTTPS origin. Don't reuse an old callback URL. If the user already exists in WorkOS, start again from `/login` rather than creating another account.

## Security notes

- **Sessions**: `.env.example` ships `SESSION_ENCRYPT=true` so WorkOS access/refresh tokens stored server-side are encrypted at rest. When serving over HTTPS, set `SESSION_SECURE_COOKIE=true`.
- **Callback state**: `/authenticate` is handled by `App\Http\Requests\AuthKitAuthenticationRequest`, which requires string JSON state in both query and session, compares the embedded tokens with `hash_equals`, rejects absent/malformed/mismatched state with 403 before any code exchange, and consumes the state on a match. Vendor and SDK code are untouched.
- **Pool URLs** are validated by the shared `App\Rules\StratumPoolUrl` rule: `stratum+tcp://`/`stratum+ssl://` scheme, ASCII hostname/IPv4/bracketed IPv6, optional port `1..65535`, optional single trailing `/`, and no credentials, whitespace, paths, queries, or fragments. Laravel's generic `url` rule rejects the `stratum+tcp://` scheme (verified via `Validator::make(['u' => 'stratum+tcp://pool.example.com:3333'], ['u' => 'url'])->fails() === true`), which is why a dedicated rule exists. Validation is syntax-only — no DNS or socket access.
- **Rate limiting**: `PATCH /miners/{miner}/pool` and avatar upload are limited to 5 attempts/minute per account (`pool-update`, `avatar-upload` limiters). For multi-instance deployments use a shared cache store (e.g. Redis) for `CACHE_STORE`, and configure trusted proxies (`TrustProxies`) so `Request::ip()` reflects real clients only behind known proxies.
- **Avatars**: uploads are validated for real JPEG/PNG content, ≤ 2 MiB, 64–2000 px per side, then decoded and re-encoded to JPEG with GD (discarding metadata and any trailing non-image bytes) before being stored under a UUID name on the private `avatars` disk rooted outside `public/`. Files are served only through `GET /settings/profile/avatar` as `image/jpeg` with `nosniff` and `private, no-store`; the disk has no symlink or file-serving route. The WorkOS-hosted `avatar` column remains an independent fallback.
- **Ownership**: all miner reads and mutations are restricted by authenticated ownership (`$request->user()->miners()` for lookups and writes, an ownership `whereHas` for audit reads); a missing or foreign ID returns 404. Pool updates lock the row inside a transaction and write an audit row (actor, old/new URL, request IP, `created_at`) only on real changes. Audit rows are append-only with no edit/delete API and are removed with their miner when the account is deleted.

## Production deployment and backups

1. **Server:** On Ubuntu 26.04 LTS, install Nginx, PHP 8.5 CLI/FPM, and the Laravel extensions including GD and PDO MySQL. Run the app as an unprivileged service account against a private MySQL database with a least-privilege runtime user. Point Nginx at `public/` and pass only `public/index.php` to PHP-FPM. The runtime user can write to `storage/` and `bootstrap/cache/`, not the application code.
2. **Release:** Build assets in CI with `npm ci && npm run build`; deploy `public/build` with the release. Install locked PHP dependencies with `composer install --no-dev --optimize-autoloader`. Provision secrets outside Git, generate `APP_KEY` once, and set `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_ENCRYPT=true`, and `SESSION_SECURE_COOKIE=true`. Apply `php artisan migrate --force` with deployment credentials, then run `php artisan optimize`. Verify `/up` and the WorkOS Production sign-up, TOTP sign-in, and logout flows.
3. **Network:** Use Certbot with Let's Encrypt, redirect HTTP to HTTPS, and test automatic renewal. With UFW, deny inbound by default, expose only 80/443 publicly, and restrict key-based SSH to a management IP or VPN. Keep MySQL off the public internet.

**Backups:** Use a job on a separate backup host to pull a nightly MySQL dump (including miner audit history) and snapshot the private `storage/app/avatars` directory. Briefly pause writes while capturing the matching database and avatar snapshots. Encrypt each backup on the backup host with `age` using a public key; hold the private key and restore credentials offline. Give the backup job write-only access to upload under unique keys to a private, versioned S3 bucket in a separate account with [Object Lock in Compliance mode](https://docs.aws.amazon.com/AmazonS3/latest/userguide/object-lock.html) and 30-day retention. The web server has no bucket credentials or decryption key, so even root on that server cannot read or delete retained backups. Alert on missed backups and regularly restore into an isolated environment to verify the data and images.

## AI workflow

I used Devin in the IDE with **SWE-2.1 (Medium)** to draft the Part 2 code review. I used **Fusion (GPT-6.2 Sol High + SWE-2 High)** for the rest of the assignment: planning, implementation, testing, and documentation.

Fusion's initial avatar implementation used the user's `updated_at` timestamp in seconds to refresh the image URL. Reviewing the diff revealed that two uploads in the same second would leave the URL unchanged, so the browser could keep displaying the old image. The fix uses a hash of the new file's unique storage key. A [feature test](tests/Feature/Settings/AvatarTest.php) freezes time, uploads two images in the same second, and verifies that the URL changes without exposing either storage key.

## Testing

```bash
php artisan test tests/Feature   # feature suite (in-memory SQLite)
composer lint:check              # Pint
composer types:check             # Larastan/PHPStan
```

Tests never touch the app's real database or the WorkOS API; WorkOS-tenant verification (registration, TOTP, sign-in, logout) is the smoke checklist above for the tenant owner.
