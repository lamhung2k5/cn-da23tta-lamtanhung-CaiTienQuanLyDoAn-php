# Account Import RC1 verification

Run from E:/Docker-Web. Disposable DB qldt_account_import_test on qldt-account-import-db-test, web loopback8090. All PHP mutation/fault helpers guard CLI/DB host/name. Never run prepare/state/check on main DB. Private sessions stay in ignored .recovery.

- make-fixtures.py generates synthetic CSV/XLSX, duplicate/role/rollback/size/row/XML cases. Files contain fake credentials usable only with fixture records; no real upload is retained.
- check.php: stage/DTO/expiry/owner/token/replay, create both profiles, duplicate/mixed invalid and late conflict rollback. Run as www-data to match audit ownership; model-results.json must be writable to that user.
- http.mjs: actual multipart CSV/XLSX parsing, guards, downloads, explicit confirm, replay, limits/XXE and second-row trigger failure/retry. finally restores fixture accounts.
- browser.mjs: Edge CDP9244, two roles/six widths/light-dark, native file input upload, review, Dialog/result/error/pages; finally restores fixture.
- native.mjs: no-JS multipart/POST/303/GET contract.
- regression.mjs: existing student/lecturer/public screens.
- main.mjs: real Docker8082 readonly UI and related leader routes. No upload or account creation on main.

Stage contains server hashes only; no credentials returned in HTML/JSON/error CSV or browser storage. Runtime DB session files remain protected by existing server session policy. See ../../bao_cao/mvc/account-import.md for remaining limits, hash work and legacy test adaptation. Main nine-table hashes and task-session cleanup checked before removing exact task-labelled containers.
