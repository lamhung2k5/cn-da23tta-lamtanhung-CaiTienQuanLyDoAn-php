# Landing MVC — isolated Docker checks

Run from `WebsiteQuanLyDoAn/`, with the existing `qldt-local-web` image available:

```powershell
docker compose -f tests/mvc/compose.yml up -d --wait
docker compose -f tests/mvc/compose.yml exec -T web composer dump-autoload --no-dev --no-interaction
docker compose -f tests/mvc/compose.yml exec -T web php tests/mvc/prepare.php
docker compose -f tests/mvc/compose.yml exec -T web php tests/mvc/model-checks.php
node tests/mvc/http-checks.mjs
node tests/mvc/browser-checks.mjs
node tests/mvc/unavailable-check.mjs
```

Check exit codes and stop on any failure. PHP checks require test mode and the exact synthetic database name; fixtures verify `SELECT DATABASE()` before writes. The Compose project uses a separate network, tmpfs database/storage, generated users from seed and loopback port 8098. It never mounts the application's database volume. The displayed password in Compose is for disposable test fixtures only.

Browser checks use installed Edge headless and the existing CDP adapter at `UI-design/playground/build/browser-cdp.mjs`. Start a dedicated profile under `storage/baseline/mvc-browser-profile`, with remote debugging on loopback port 9242, extensions disabled. Do not use a personal browser profile. Browser checks read live landing on 8082; all fixture mutations target only the 8098 test stack. Do not run another CDP test on the same target concurrently.

`http-checks` verifies authentication using synthetic accounts, keeps the final PHP session cookie after session regeneration, then sets the mandatory-password flag in the test DB. `browser-checks` changes only synthetic notification visibility to cover 0–10 news. `unavailable-check` stops and recreates the test database to test 503; run it last because tmpfs resets the fixture. Rerun prepare before subsequent model/HTTP checks.

Results and screenshots: `storage/baseline/mvc-landing/` (ignored by Git). New production assets come from `node tools/build-tvu-assets.mjs`; the manifest is private at `config/tvu-assets.json`. No fixture hook is included in the public JS bundle.

Cleanup only this test stack:

```powershell
docker compose -f tests/mvc/compose.yml down -v
```
