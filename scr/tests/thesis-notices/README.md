# Thesis notices RC1 verification

Run Node scripts from `E:/Docker-Web`. Disposable DB `qldt_thesis_notices_test` at `qldt-thesis-notices-db-test`; web `127.0.0.1:8090`, `APP_BASE_PATH=/`. Private task sessions stay in ignored `.recovery`. Never run prepare/model/state helpers against the main database.

- `prepare.php`: creates a new isolated schema, migrations and synthetic page/notice/25 milestones. Refuses overwrite.
- `prepare-sessions.php`: fixture role sessions; CLI/DB guards.
- `model.php`: validation, public gates, CRUD, stale and rollback. Restores its three-table snapshot in finally; checks nine other tables unchanged. Run as www-data for audit ownership.
- `http.mjs`: authorization, CSRF, methods, page10, form, CRUD, safe HTML/public output and native PRG. Creates/deletes its own milestone.
- `browser.mjs`: isolated Edge CDP9244; 4 widths, 2 themes, shared Drawer/C13/T9, dirty, network retry, saved preview and real fixture mutations. Captures form/public screenshots. Creates/deletes its own milestone.
- `native.mjs`: no-JS inline errors/preview and public-hidden policy; finally restores saved page configuration.
- `main.mjs`: Docker8082 read-only checks, never POST/save.
- `regression.mjs`: related student/lecturer/public screens.
- `read-hashes.php`: CLI read-only digest of 12 application tables for before/after comparison.
- `state.php`: guarded fixture-only fault trigger helper. `lint.php`: CLI PHP syntax check of app.

No tests use a public `preview` query to bypass publication. End task-created sessions, verify exact container names and task labels before cleanup.
