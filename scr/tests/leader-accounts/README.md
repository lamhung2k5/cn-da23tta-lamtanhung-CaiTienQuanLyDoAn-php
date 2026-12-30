# Leader Accounts RC1 verification

Run scripts from E:/Docker-Web. Disposable DB qldt_leader_accounts_test at qldt-leader-accounts-db-test, web loopback8090. Fixture/fault PHP guards CLI/DB host/name. Never prepare/restore/check against main DB. Private sessions stay in ignored .recovery.

- check.php: model/DTOs, role-specific identities, creation/profile/unique/hash, state/reset/stale/self-lock and protected nine-table hashes. Run as www-data so audit ownership matches Apache; precreate model-results.json writable to that user if needed.
- browser.mjs: Edge CDP9244; six widths/two themes, role fields, password geometry/eye, dirty/retry and actual create/lock/unlock/reset on fake user. Finally restores fixture accounts.
- http.mjs: roles/CSRF/methods, profile transaction failure, legacy routes, sessions invalidated by lock/reset, forced password change, HTML fallback no secret reflection and read failure. Finally restores fixture.
- state.php: snapshot-based restore of accounts/profiles, scoped fault injection and fixture-only session for http-account@example.test. New fixture users are deleted before restoring originals. Session version files remain DB-namespaced and new fixture users no longer exist after restore.
- regression.mjs: existing student/lecturer/public screens/Drawer.
- main.mjs: Docker8082 readonly; only opens and cancels forms, never submits real passwords or account changes.

JSON/screenshots contain synthetic evidence only. No password in drafts or browser storage. Main nine-table hashes checked before/after. End task sessions and remove only task-labelled test containers after verification. See ../../bao_cao/mvc/leader-accounts.md.
