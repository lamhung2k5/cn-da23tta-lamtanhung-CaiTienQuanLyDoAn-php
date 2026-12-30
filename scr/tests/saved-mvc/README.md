# Saved topics MVC tests

Run from `E:/Docker-Web`. Docker Compose services must be running.

1. Start a disposable MariaDB container named `qldt-follow-unlimited-test`, image `mariadb:10.11`, network `qldt-local_default`, no host ports, label `tvu.task=saved-unlimited`, with an empty root password only for this isolated fixture.
2. `docker compose exec -T web php tests/saved-mvc/prepare.php` creates only `qldt_follow_test` on that named test host; refuses an existing database.
3. `node WebsiteQuanLyDoAn/tests/saved-mvc/concurrency.mjs` runs ten distinct and eight duplicate simultaneous saves using the actual model.
4. `docker compose exec -T web php tests/saved-mvc/check.php` validates ownership, hidden/deleted snapshots, filters, modes and protected backend source; renders escaped fixture HTML. Run after concurrency; do not rerun concurrency after the fixture hides/deletes topics.
5. Create a temporary read-only review session with `tests/student-mvc/prepare-session.php` as www-data, saving its JSON to `.recovery/student-mvc-session.json` without printing it. Browser scripts use Edge CDP 9243. Run `browser.mjs` then `drawer.mjs` from this directory with Node, keeping workspace root as cwd.
6. End the temporary review session using `.student-mvc-auth-finish.mjs`, and remove only the labeled disposable test container/volume.

`apply-migration.php` is a separate CLI-only utility targeting the configured application DB: backs up the old setting, runs migration 006, checks every other setting and saved row is unchanged. It is intentionally not part of the synthetic test runner. Backups are not overwritten on rerun.

JSON result files record the latest successful checks. The populated browser fixture uses srcdoc with production assets; no registration POST is sent. Historical source hashes in older suites are not rebased: this task intentionally changes only the saved-topic model among backend policy files, so `protected-source.json` excludes that authorized change.
