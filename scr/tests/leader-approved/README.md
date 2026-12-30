# Leader approved regression

Run from workspace root with Docker and Edge CDP 9244. Fixtures and fault injection are guarded to the disposable `qldt_leader_approved_test` DB on `qldt-leader-approved-db-test`; never run prepare against the main DB. Session JSON stays under ignored `.recovery`, never commit it.

- `check.php`: model/view/SQL counts, accepted-only lists, missing dates, shared TM DOM parity and protected hashes.
- `browser.mjs`: responsive/themes, filtering/paging, Drawer tabs, empty states, scroll/header stability.
- `http.mjs`: roles, methods with valid CSRF, API errors, simulated read failure restored in finally, protected DB hashes.
- `regression.mjs`: existing lecturer/student/public screens and Drawer.
- `final-browser.mjs`: lazy failure/retry, keyboard focus and read-only main Docker smoke check.

Results JSON and screenshots accompany each test. Main and disposable task-created sessions are logged out after verification. Containers are not required for reviewing evidence. See ../../bao_cao/mvc/leader-approved.md.
