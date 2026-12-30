# Leader Export RC1 verification

Run from E:/Docker-Web. Disposable DB must be qldt_leader_export_test at qldt-leader-export-db-test; web loopback8090. Fixture setup refuses overwrite. PHP mutation/failure helpers guard DB name/host and CLI. Never run prepare/state/check on main DB. Sessions stay in ignored .recovery.

- check.php: model/filter/page/full export identity and order, two modes/systems, grouping same-name lecturers by ID, escaping/text and plan metadata, role/hash checks.
- http.mjs: authorization/GET-only, real attachment response, exact print/download identity, empty/missing plan, read fault restored in finally. state.php restores complete original plan value/timestamp.
- browser.mjs: isolated Edge CDP9244, six widths and two themes, filters/page/modes, print media, readonly empty state. Screenshots are synthetic only. CDP PDF generation may be unavailable; the script records that limitation, never substitutes it with a claimed PDF pass.
- regression.mjs: existing student/lecturer/public screens and Drawer.
- main.mjs: Docker8082 readonly screen/related leader routes. Does not download real data into evidence.

See ../../bao_cao/mvc/leader-export.md for status, legacy Excel format and print limitations. Check nine-table main hashes and end task-created sessions before removing exact task-labelled test containers.
