> Current three-role suite: `tests/staff-notifications/README.md`. The check.php command delegates there. Remaining instructions below describe the original student-only rollout and historical fixtures.

# Personal notification MVC verification

Run from workspace root with application Docker Compose services up.

- `docker compose exec -T web php tests/personal-notifications/check.php`: normalization, internal destinations, escaping, shared editorial component and pagination, source boundaries. `legacy-source.json` hashes the original entrypoint with normalized newlines; the check removes only the student dispatch guard.
- Mutating tests use disposable MariaDB `qldt-notice-db-test` and application `qldt-notice-web-test`, both labeled `tvu.task=personal-notifications`, on network `qldt-local_default`. The DB has no host port; only this isolated DB uses empty root password. Web test port is 8090; source volumes come from the app container. Override LOCAL_DB_HOST=qldt-notice-db-test, LOCAL_DB_NAME=qldt_notice_test, LOCAL_DB_USER=root, LOCAL_DB_PASS empty, APP_BASE_PATH=/.
- `prepare.php` creates schema/seed/migrations only on the named isolated host, refuses existing DB and inserts synthetic notifications: 25 for fixture student 2 (20 unread), 3 for another student and 1 public notice. The existing session helper selects student 2 because this seed account has a registration.
- Run `tests/student-mvc/prepare-session.php` as www-data inside the isolated web container and save stdout privately to `.recovery/notice-test-session.json`. Also prepare a separate read-only real review session into `.recovery/student-mvc-session.json`; never print session values.
- `node WebsiteQuanLyDoAn/tests/personal-notifications/http.mjs` tests real endpoints only on 8090. It resets only the fixture actor's read flags, checks foreign/public/content and business hashes, and temporarily renames the notification table inside the isolated DB to verify the safe 503 fallback. The table is restored in finally.
- Edge CDP 9243 is required. Before `browser.mjs`, run the isolated `database-check.php reset` in the test web container. Browser checks both 8082 (read-only) and 8090; it cancels C13 without mutations. `confirm-post.mjs` resets the fixture and confirms C13 with a real POST only against 8090. Run all browser scripts sequentially.
- End the temporary real review session with `.student-mvc-auth-finish.mjs`. Verify both test container labels before removing only those containers/volumes. No real notification is marked read by these checks.

The root ThongBaoModel and notification-generation policy are unchanged. Personal inbox queries intentionally use recipient ownership rather than public announcement date/status rules, matching the previous private inbox behavior.
