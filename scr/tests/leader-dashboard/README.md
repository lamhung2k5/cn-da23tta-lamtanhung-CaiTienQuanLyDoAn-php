# Leader dashboard RC1 verification

All mutation tests are isolated at8090, never point them to8082.

1. Create `qldt-leader-db-test`, label `tvu.task=leader-dashboard`, existing mariadb:10.11 image, network `qldt-local_default`, no host DB port. Empty root password only belongs to this test container.
2. `docker exec qldt-local-web-1 php tests/leader-dashboard/prepare.php` creates NEW `qldt_leader_test`, refuses overwrite and loads schema/seed/migrations + synthetic mixed topic fixture. It snapshots accounts/profiles/settings/registrations after setup.
3. Start `qldt-leader-web-test`, same task label, loopback8090, source bind + existing vendor volume read-only, DB host/name as above, root test user/empty password, APP_BASE_PATH=/.
4. Execute prepare-sessions.php as www-data; save privately at workspace `.recovery/leader-test-sessions.json`. Never print/commit sessions. If they expire, refresh only task-created sessions and record cleanup separately.
5. Run `check.php` BEFORE mutations. It assumes initial preview IDs41/39/37 and40/38/36.
6. Clean Edge CDP9244: run browser.mjs, http.mjs, native.mjs, error.mjs, regression.mjs, edges.mjs sequentially from workspace root with paths under WebsiteQuanLyDoAn/tests/leader-dashboard. HTTP/native consume known fixture IDs; rerunning requires fresh fixture. Error tests change only guarded test DB and restore in finally. Do not run with browser requests in parallel.
7. `shared-regression.php` compares GV stat-card DOM against original-stat-cards.php captured before extraction, checks actual empty data in a rolled-back transaction and protected hashes. It can run after mutations. `state.php` verifies protected tables/source and reports topic/history/notification state. It never allows a different host/database.
8. `main-read.mjs` is GET-only8082 using temporary main sessions in `.recovery/leader-main-sessions.json`; read-hashes.php captures nine main table hashes including history. End only task-created sessions via original CSRF logout. Verify task label/name before removing the two test containers/anonymous DB volume. Main containers/vendor volume stay running.

Source snapshots are not updated to hide failures. No new dependency/schema or production fixture runtime. Pending User Acceptance, not Stable.
