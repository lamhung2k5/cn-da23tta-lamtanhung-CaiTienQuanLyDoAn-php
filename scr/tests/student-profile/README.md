# Student profile MVC verification

Run from workspace root with the existing Docker Compose services up.

- `docker compose exec -T web php tests/student-profile/check.php`: validation, escaped view, no credentials in DTO, existing backend hashes and unchanged non-student entrypoint branches. `legacy-source.json` stores normalized original source hashes; the test removes only the new student guard before comparison.
- Browser review: create a temporary session with `tests/student-mvc/prepare-session.php` as www-data and save stdout privately to `.recovery/student-mvc-session.json`. Edge CDP uses port 9243. Run `node WebsiteQuanLyDoAn/tests/student-profile/browser.mjs`. It reads real pages, changes local theme/viewport and scrolls; no form is submitted against the application DB.
- Mutating HTTP tests require disposable containers `qldt-profile-db-test` (MariaDB, no host port) and `qldt-profile-web-test` (existing app image, source volumes, port 8090). Both must carry label `tvu.task=student-profile`. DB host/name are fixed to `qldt-profile-db-test` / `qldt_profile_test`, root password empty only in this isolated environment. The web container must override LOCAL_DB_* variables accordingly.
- `prepare.php` creates schema/seed/migrations on that named test host and refuses an existing DB. Run with the application CLI after DB readiness.
- Create the isolated review session by running `tests/student-mvc/prepare-session.php` as www-data inside the test web container; save stdout privately to `.recovery/profile-test-session.json`. Run `http.mjs` from this directory, keeping workspace root as cwd.
- HTTP tests select the same fixture account as the session helper. Hash checks protect other accounts and every non-editable field. The owning account's automatic updated_at is excluded alongside its allowed fields. A temporary trigger simulates failure of the second update to prove rollback of the first; the trigger is removed in finally.
- Finish the temporary real review session with `.student-mvc-auth-finish.mjs`. Remove only the two labeled test containers/volumes after checking their labels. No real user, registration or configuration is changed by these tests.
