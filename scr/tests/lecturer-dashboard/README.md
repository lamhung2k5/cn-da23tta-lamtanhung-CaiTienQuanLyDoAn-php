# Lecturer dashboard verification

Run from workspace root with the normal Compose stack running. Keep browser runs sequential (Edge CDP 9243).

1. Start disposable MariaDB `qldt-lecturer-db-test` on `qldt-local_default`, no host port, label `tvu.task=lecturer-dashboard`; allow empty root password only for this isolated DB.
2. `docker compose exec -T web php tests/lecturer-dashboard/prepare.php` creates only `qldt_lecturer_test` on that host and refuses existing DB. It loads schema/seed/migrations and synthetic mixed-mode, competing, full, rejected, foreign and leader-profile cases.
3. Start `qldt-lecturer-web-test`, label as above, existing app image/source volumes, port 8090; override LOCAL_DB_HOST=qldt-lecturer-db-test, LOCAL_DB_NAME=qldt_lecturer_test, LOCAL_DB_USER=root, LOCAL_DB_PASS empty, APP_BASE_PATH=/.
4. Run `prepare-sessions.php` as www-data inside the test web container and save stdout privately to `.recovery/lecturer-test-sessions.json`. Never print the session values.
5. Run `docker exec qldt-lecturer-web-test php tests/lecturer-dashboard/check.php`, then `browser.mjs` from this directory while cwd remains workspace root. These depend on the initial fixture state and do not commit business changes; temporary cap checks are rolled back.
6. Run `http.mjs`, then `native-post.mjs`. These intentionally consume specific pending fixture rows; rerunning requires a fresh disposable fixture. They exercise the original decision endpoint, not a replacement policy. The temporary unavailable-table case is restored in finally.
7. `final-review.mjs` records the post-decision blocked state, modal/spacing checks and final screenshots. Earlier browser screenshots remain as review history.

`protected-source.json` covers all existing root models/helpers and the decision endpoint, captured before migration. `protected-db.json` protects fixture accounts, profiles and settings. Counter consistency is checked after decisions. All mutating helpers refuse an unexpected host/database.

Real application review uses temporary read-only sessions from the existing session helpers; do not submit decision forms against port 8082. End those sessions through the original CSRF logout endpoint. Verify labels before removing only the two disposable containers/volumes. Do not remove main app containers or volumes.
