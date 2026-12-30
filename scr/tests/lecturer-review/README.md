# Lecturer review RC1 verification

Never run decision POSTs against the main application at8082 for UI verification.

1. Create `qldt-lr-db-test`, label `tvu.task=lecturer-review`, network `qldt-local_default`, existing image mariadb:10.11, no host DB port. Empty test root password is only for this isolated container.
2. `docker exec qldt-local-web-1 php tests/lecturer-review/prepare.php`: creates new `qldt_lr_test`, refuses overwrite, loads schema/seed/migrations and mixed pending fixture with37 actionable requests, duplicate/competing/full/unapproved/foreign/LD profile cases.
3. Start `qldt-lr-web-test`, same task label, loopback8090, source bind and existing vendor volume read-only, `LOCAL_DB_HOST=qldt-lr-db-test`, `LOCAL_DB_NAME=qldt_lr_test`, `LOCAL_DB_USER=root`, `LOCAL_DB_PASS=`, `APP_BASE_PATH=/`.
4. Run `prepare-sessions.php` as www-data; keep stdout privately in workspace `.recovery/lr-test-sessions.json`, never print or commit session values.
5. Run `check.php` inside test web **before mutation tests**. It assumes the original fixture count37.
6. Clean Edge CDP9244: from workspace root run `browser.mjs`, `http.mjs`, `native.mjs`, `error.mjs`, `regression.mjs` from this test directory sequentially. HTTP and native scripts deliberately consume known fixture requests. Do not rerun them on partially consumed fixture. Browser and error scripts must not run concurrently.
7. `state.php` verifies protected sources/accounts/settings and reports registration state/counter mismatches. Its fault commands refuse any other host/database: notification trigger is removed in finally; read-table rename restored in finally. They never alter main schema.
8. Main `main-read.mjs` uses private task-created sessions in `.recovery/lr-main-sessions.json`; GET only. Snapshot8 main tables before/after to prove no business writes. End only task-created sessions through original CSRF logout. Verify task label/name before removing only the two test containers and their anonymous DB volume.

Results are actual run evidence, not baselines to overwrite on failure. `protected-source.json` is captured before implementation; root workflow/models/helpers and old mutation endpoints must stay unchanged. Pending User Acceptance; not Stable.
