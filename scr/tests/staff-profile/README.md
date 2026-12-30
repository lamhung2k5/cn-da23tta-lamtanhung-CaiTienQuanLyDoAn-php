# Staff profile RC1 verification

Run Node from `E:/Docker-Web`. Disposable DB `qldt_staff_profile_test` at `qldt-staff-profile-db-test`, web8090, `APP_BASE_PATH=/`. Private sessions remain under ignored `.recovery`. Never run mutation helpers or save tests against real DB8082.

- `prepare.php` / `prepare-sessions.php`: fixtures include teacher, leader with a separate teaching profile, leader without teaching profile and two accounts without role details.
- `parity.php`: canonical DOM comparison with protected original student templates, 8 page + 8 field variants. Original template files allow CLI only.
- `model.php`: own-account whitelist, validation, session/transaction rollback, stale, public/admin fields, missing rows and modes; finally restores account/teacher/leader rows. Run as www-data.
- `state.php`: guarded snapshot/restore, 12-table digest and fault trigger. Snapshots contain fixture data only.
- `http.mjs`: role/CSRF/method, own-ID, native/JSON writes, public sync, XSS, modes, missing rows and full restoration.
- `browser.mjs`: isolated Edge CDP9244, two staff roles × four widths × two themes, read/edit, C13/keyboard/retry/save/Header and related paths. Finally restores fixture.
- `review.mjs`: dialog/focus/scroll/discard context plus screenshots.
- `main.mjs`: real8082 read-only for three roles and related pages, never POST/save.
- `regression.mjs`: existing lecturer/student/public routes.

Before cleanup, verify real 12-table hashes, end task sessions, check exact container names/labels and remove only disposable containers. Close only this task's isolated headless browser profile.
