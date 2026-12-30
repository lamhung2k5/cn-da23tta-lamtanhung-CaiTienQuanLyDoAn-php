# Lecturer students RC1 verification

Run only on the disposable fixture. The page itself is read-only.

1. Create `qldt-ls-db-test`, label `tvu.task=lecturer-students`, network `qldt-local_default`, image `mariadb:10.11`, no host port. Use empty root password only for this isolated test DB.
2. `docker exec qldt-local-web-1 php tests/lecturer-students/prepare.php` creates new `qldt_ls_test` and refuses overwrite. Load schema/seed/migrations then roster fixture. It snapshots all eight business tables after setup.
3. Start `qldt-ls-web-test`, same task label, image `qldt-local-web`, source bind and vendor volume read-only, loopback8090, `LOCAL_DB_HOST=qldt-ls-db-test`, `LOCAL_DB_NAME=qldt_ls_test`, `LOCAL_DB_USER=root`, `LOCAL_DB_PASS=`, `APP_BASE_PATH=/`.
4. Execute `prepare-sessions.php` as www-data; keep stdout privately at workspace `.recovery/ls-test-sessions.json`, never print or commit sessions.
5. Run `check.php` inside the test web. It only reads and compares policy/data hashes, so it can run again after all tests.
6. From workspace root, use clean Edge CDP9244 and run `node WebsiteQuanLyDoAn/tests/lecturer-students/browser.mjs`, `http.mjs`, `error.mjs`, `regression.mjs` sequentially. Error test temporarily renames only the guarded test DB table and restores it in finally. Do not run it concurrently with browser tests.
7. Run `check.php` again to confirm unchanged source and all eight fixture tables. End only task-created temporary sessions through original CSRF logout; verify label/name before removing only the two disposable containers and their anonymous test volume.

`main-read.mjs` is a separate GET-only review on8082 using private temporary sessions from `.recovery/ls-main-sessions.json`. Do not point fixture scripts at the main DB or run business POSTs to8082. Main before/after hashes verify account/profile/settings/topic/registration/notification data stay unchanged.
