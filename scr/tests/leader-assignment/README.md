# Leader Assignment RC1 regression

Run scripts from E:/Docker-Web. Docker test DB must be qldt_leader_assignment_test on qldt-leader-assignment-db-test, web loopback8090. prepare.php refuses overwrite. Sessions are private under ignored .recovery; never commit values. Tests performing writes and failure injection check host/name guards, use synthetic fixtures and restore state in finally. Never run prepare/state/check against main DB.

- check.php: model, scope parity, filters/page, transactions, stale revisions, rollback and protected nine-table hashes.
- browser.mjs: six viewports/light-dark, Dialog keyboard, retry, assign/change/clear on fixture and shared Drawer. Requires isolated Edge CDP9244.
- http.mjs: HTTP roles, methods, CSRF, legacy endpoints and injected read/write failures.
- regression.mjs: lecturer/student/public shared Drawer screens.
- main.mjs: real Docker8082 read-only smoke; opens/cancels Dialog only, never saves.

Evidence JSON and screenshots are in this directory. Main before/after business hashes and task-session cleanup are checked before removal of disposable containers. See ../../bao_cao/mvc/leader-assignment.md for scope and limitations.
