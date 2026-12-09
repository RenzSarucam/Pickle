# PHP upgrade — December 9, 2026

The user authorized upgrading the project, default Windows/XAMPP PHP, and deployment configuration for security. Laravel remains 12.75.0; all locked dependency versions/references remain unchanged.

## Verified local installation

- Official Windows x64 Thread Safe PHP 8.3.37 installed at `C:\xampp\php-8.3.37`.
- Download: https://downloads.php.net/~windows/releases/archives/php-8.3.37-Win32-vs16-x64.zip
- Published and executed SHA-256: `07984bdcfd4391888954c2e73b1cf2c0d403cfa5fd8cb32ad60ddcd854c6b7de`.
- `C:\xampp\php` is now a junction to that installation, so existing XAMPP Shell, php.ini shortcuts, and Composer entry points use 8.3.37. Composer's original launcher/phar were preserved in the new installation.
- Original PHP directory preserved intact as `C:\xampp\php-8.2.12-backup-20261209`. It is a rollback copy, not the active runtime.
- User PATH prepends the new directory. Project launchers select it explicitly through ignored `.runtime/php-runtime.json` and apply `tools/php` for PHP/Composer/child processes.
- Matching bundled DLLs are used, including GD, PDO MySQL/PostgreSQL/SQLite, ZIP, mbstring, curl, XML/DOM, fileinfo, and OpenSSL. Existing certificate paths/settings and browscap data were preserved. Duplicate GD/PDO PostgreSQL project ini entries were removed.
- `Apache_GTMS` was switched to the new PHP module and restarted with Windows administrator approval. Loaded module path and real HTTP `/up` response confirmed 8.3.37 and HTTP 200.
- The existing `Reverb_GTMS` service had a hardcoded old executable; its application path was backed up, changed, restarted with administrator approval, and its running worker verified against the new executable.
- Pickle's isolated QA server at 127.0.0.1:8766 was restarted under 8.3.37. No migrations, production seeding, or application-key changes were performed.

## Hosted runtime retained at the user's request

The configured public site, `https://pickle-geng-app.vercel.app/up`, returned HTTP 200 with `X-Powered-By: PHP/8.4.27`. That does not meet the November security release's 8.4.28 minimum. The official corresponding floors are [8.3.37](https://www.php.net/releases/8_3_37.php), [8.4.28](https://www.php.net/releases/8_4_28.php), and 8.5.13.

The project uses `vercel-php@0.8.0`, which bundles `@libphp/amazon-linux-2023-v84` with a `>=0.0.8` dependency. The registry's latest package is 0.0.9, published October 23, 2026; the maintainer's demo also reports 8.4.27. Available PHP 8.3/8.5 runtime demos did not provide the requested patch either. A redeployment using the same available runtime is not an upgrade to the required security patch.

The user subsequently chose to stay on Vercel's PHP 8.4.27 for now. Composer therefore requires `~8.3.37 || 8.4.27 || ~8.4.28 || ^8.5.13`: an explicit exception for that exact hosted patch, while older 8.4 patches remain rejected. The real platform check stays enabled; no fake platform version is configured. Local PHP remains 8.3.37 and `vercel-php@0.8.0` stays configured. A patched runtime artifact is still needed for the deferred hosted security upgrade. No deployment, hosting migration, remote write, or claim of a fully patched live site was made.

## Verification

Using PHP 8.3.37 with `PHP_INI_SCAN_DIR=tools/php`: full Artisan suite passed 98 tests / 602 assertions, with one deliberate PostgreSQL-only skip. Composer strict validation, installed/production platform checks, and install-from-lock passed. No dependency version/reference changed. After the user approved retaining Vercel 8.4.27, eight updated version-boundary checks confirmed that exact exception is accepted while 8.2.12, 8.3.36, 8.4.26, and 8.5.12 remain rejected. Strict Composer validation, production platform checks, install-from-lock, and Laravel boot/version passed again; no application behavior changed or full suite rerun was needed for this metadata-only exception.

Chrome photo-crop regression passed all 12 width/theme combinations, actual cropped JPEG upload/save/edit, invalid images, upload failure/retry, and close/reopen state on the upgraded isolated QA server. No normal player records were changed. MySQL concurrency was unavailable; PostgreSQL/Docker tests were not run. PHP runtime changes do not require rebuilding unchanged frontend assets; the preceding Vite build remains the current asset build.

Packagist timed out during normal lock-metadata refresh, and offline resolution lacked three cached packages. Since only the root PHP constraint changed, root `platform.php` and `content-hash` were refreshed using Composer's own JSON writer/hash implementation, with all package metadata compared before/after. Strict validation and install-from-lock then passed. No new vulnerability audit result is claimed.

## Backup and rollback

Private local backups and cutover results are under `.runtime/php-upgrade/backup` and `.runtime/php-upgrade/*-upgrade-result.json`. They include original Apache configuration, user PATH, project extension overrides, and the previous Reverb executable path. Cutover scripts had automatic service/config rollback on failure; both reported success.

Emergency rollback requires an administrator: stop Apache_GTMS and Reverb_GTMS; confirm `C:\xampp\php` is the junction to `C:\xampp\php-8.3.37`, then remove only that junction (never recursively delete its target); move the preserved `C:\xampp\php-8.2.12-backup-20261209` directory back to `C:\xampp\php`; restore backed-up Apache/Reverb/PATH and project ini settings; restart the services and verify HTTP/worker health. Revert only this upgrade's Composer constraint/hash changes if an emergency old-runtime test is required. Preserve unrelated pending source changes and all databases/uploads. The old version is not a security-compliant steady-state runtime.
