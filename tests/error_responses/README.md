# Error response regression checks

Run from the project root:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File tests/error_responses/run.ps1 -ReuseTestDatabase -Browser
```

The suite shares the isolated `qldt_account_ui_test` fixture with `tests/account_ui`. Omit `-ReuseTestDatabase` only for first creation; preparation refuses to overwrite an existing database. It does not use the configured production database.

There are 22 HTTP assertions and 12 browser assertions covering HTML form errors, safe form destinations, nonsecret drafts, JSON authorization/CSRF responses, fetch/XHR session expiry and confirmed autosave outcomes. Invalid menu tests verify that the configuration file remains unchanged.

Requires local MySQL, PHP at `E:/xampp/php/php.exe`, Node.js, and Edge for `-Browser`. The runner uses loopback ports 8094 and 9227, isolated PHP sessions, and ignored logs/screenshots under `storage/baseline/`. It restores environment variables and stops the server/browser it starts. The shared fixture credentials and expiration helper are test-only.
