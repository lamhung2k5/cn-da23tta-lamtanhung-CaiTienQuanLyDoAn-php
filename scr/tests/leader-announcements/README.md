# Leader announcements RC1 verification

Run Node scripts from `E:/Docker-Web`. Disposable DB `qldt_leader_announcements_test` on `qldt-leader-announcements-db-test`; web loopback8090 with `APP_BASE_PATH=/`. Sessions belong only to this task and live under ignored `.recovery`.

- `prepare.php`: fresh isolated database/schema/migrations/fixtures, refuses overwrite. Never use against main DB.
- `prepare-sessions.php`: fixture role sessions, guarded CLI/host/name.
- `model.php`: validation, state parity, page20, CRUD, stale, rollback and private boundaries. Run as www-data; finally restores original notification rows.
- `state.php`: guarded private-ID/hash report and write-fault trigger.
- `http.mjs`: authorization, safe failures, CRUD, preview, public synchronization and native errors. Creates/deletes its own announcement; verifies unrelated tables/private hashes.
- `browser.mjs`: Edge CDP9244; 5 widths × 2 themes, Drawer/dirty/network/confirm/save/toggle/delete and public detail. Mutations stay in the disposable DB.
- `review.mjs`: scroll lock/restore, filters, form-end and full-page preview captures.
- `main.mjs`: real Docker8082 read-only states/forms/preview and related pages; never POST/save.
- `regression.mjs`: existing lecturer/student/public screens.

Use `tests/thesis-notices/lint.php` for app syntax checks and `read-hashes.php` for read-only 12-table main before/after hashes. Confirm task sessions ended and verify exact names/labels before deleting disposable containers. Screenshots contain synthetic fixtures.
