# Menu links RC1 verification

Node scripts run from `E:/Docker-Web`. Disposable DB `qldt_menu_links_test` at `qldt-menu-links-db-test`; web8090 with `APP_BASE_PATH=/`. Mount a private **config directory** at `/var/www/html/config`, not a single JSON file. Never save through the real8082 server in tests.

The private config copy has marker `.menu-links-fixture` with content `qldt-menu-links-test`. Refresh its `tvu-assets.json` after builds. Private session files stay under ignored `.recovery`.

- `prepare.php` / `prepare-sessions.php`: fresh isolated DB and fixture role sessions.
- `state.php`: requires test DB and marker; init synthetic URLs/backup, restore, read/write faults and DB hash report.
- `model.php`: uses unique `/tmp` directory; URL/confirmation/atomic failure/defaults/corrupt/stale tests and finally cleanup. Run as www-data so permission fault is meaningful.
- `write-child.php`: guarded `/tmp` writer for simultaneous-process test; one wins and one returns409.
- `http.mjs`: role/CSRF, validation, fault errors, stale, server confirmation, public/role synchronization and native fallback; finally restores test config.
- `browser.mjs`: isolated Edge CDP9244, five widths/two themes, Mở thử stub (no external navigation), undo/clear C13, retry/save/role navigation; finally restores test config.
- `review.mjs`: keyboard/focus/scroll review and screenshots.
- `main.mjs`: real8082 read-only form/related screens. Never POST/save.
- `regression.mjs`: lecturer/student/public screens.

`integrity-results.json` records before/after real DB and config equality. End task-created sessions, verify exact container names/labels, then remove only the disposable test containers and close the isolated headless browser.
