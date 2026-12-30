# Leader Faculty RC1 verification

Scripts run from E:/Docker-Web. Disposable DB qldt_leader_faculty_test at qldt-leader-faculty-db-test; web loopback8090. PHP mutation/fault helpers guard CLI/host/name. Never prepare/restore/check against main DB. Private sessions stay under ignored .recovery.

- check.php: legacy list scope/order, public flags/account conditions, no account-field writes, readonly preview, stale/account state and two-connection locking-read test. Restores original user/profile snapshots, checks nine-table hashes. Run as www-data with writable model-results.json for correct audit ownership.
- original-card.php: protected original card for default DOM parity, CLI only; no baseline rebasing.
- http.mjs: admin gates, safe preview, public real sync/404, XSS, rollback/faults and fallback errors. finally restores fixture.
- browser.mjs: Edge CDP9244; six widths/two themes, form/card/dirty/retry/confirm/save. Writes only fixture; finally restore.
- preview.mjs: read-only card captures at desktop/mobile in both themes.
- native.mjs: old ?id link, inline form, POST preview/save/PRG; fixture restored.
- regression.mjs: existing student/lecturer/public screens.
- main.mjs: real Docker8082 readonly screens; never POST/save or publish real profiles.

See ../../bao_cao/mvc/leader-faculty.md. Verify main before/after hashes and end task sessions before removing only exact task-labelled containers.
