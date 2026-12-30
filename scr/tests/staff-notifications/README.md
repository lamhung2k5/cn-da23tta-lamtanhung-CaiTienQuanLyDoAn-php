# Shared notifications verification

Run Node scripts from E:/Docker-Web. Disposable DB `qldt_staff_notifications_test` at `qldt-staff-notifications-db-test`, web8090 with `APP_BASE_PATH=/`. Sessions are task-created and private under ignored `.recovery`. Never mark real8082 notifications read.

- `prepare.php` / `prepare-sessions.php`: fresh fixture DB; 25 notices for each of three owners, a public notice and an empty leader inbox. Leader has a separate teaching profile for context tests.
- `check.php`: unchanged destination/security/view rules plus role/context assertions and the preserved root notification-generation hash.
- `parity.php` / `original-student.php`: 8 canonical DOM comparisons. Original template is CLI-only.
- `model.php`: owner-scope/read/idempotence/page tests; finally restores all original read flags.
- `state.php`: test DB guards; reset flags, report full hashes/flags, temporary read/write faults. Never run on main.
- `http.mjs`: role/CSRF, GET no mutation, foreign/public IDs, safe redirects, empty/mode, fault rollback and 12-table restoration.
- `browser.mjs`: Edge CDP9244, three roles × four widths × two themes × two tabs, real fixture POST/confirm, bell, shared modes. Finally resets fixture flags.
- `main.mjs`: real8082 read-only for three roles; confirmation is only canceled.
- `review.mjs`: scroll lock/restore/context and screenshots. `regression.mjs`: related screens.

Before cleanup compare real 12-table hashes, end task-created sessions, verify exact container names/task labels and remove only disposable containers. Close only the isolated task browser.
