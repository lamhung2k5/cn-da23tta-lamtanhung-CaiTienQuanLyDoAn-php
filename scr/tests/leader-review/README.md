# Leader review RC1 verification

Use only the disposable DB/web for mutations, never8082.

1. Create `qldt-leader-review-db-test`, label `tvu.task=leader-review`, image mariadb:10.11, network qldt-local_default, no host DB port, empty password only for test DB.
2. Execute `prepare.php` inside main web CLI to create NEW `qldt_leader_review_test`; refuses overwrite; schema/seed/migrations + synthetic pending30–61 and original fixture. Protected accounts/profiles/settings/registrations snapshot after setup.
3. Start `qldt-leader-review-web-test`, same label, loopback8090, source bind/vendor read-only, LOCAL_DB_HOST=qldt-leader-review-db-test, LOCAL_DB_NAME=qldt_leader_review_test, root test user/empty password, APP_BASE_PATH=/.
4. Run prepare-sessions.php as www-data, save privately at workspace `.recovery/leader-review-sessions.json`. No session values in logs/commits.
5. Run check.php before mutations; browser.mjs then http.mjs then native.mjs from workspace root with full test paths. HTTP/native deliberately consume fixture IDs; re-running needs new fixture.
6. Run error.mjs, regression.mjs, edges.mjs sequentially in clean Edge CDP9244. Fault cases only alter guarded test DB and restore in finally; never run table rename tests while browser operations are active.
7. shared-regression.php can run after decisions; state.php verifies protected policy/account/settings/registration data and reports history/notification outcomes. Do not update snapshots to hide failures.
8. Main GET-only review uses private temporary sessions in `.recovery/leader-review-main-sessions.json`; compare nine main table hashes before/after. End task sessions via original CSRF logout. Verify task labels/names before removing only two test containers/anonymous DB volume.

No new dependency/schema, no fixtures in runtime. Implemented / Tested — Pending User Acceptance.
