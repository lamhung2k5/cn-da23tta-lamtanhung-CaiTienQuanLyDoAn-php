# CP5.1 page-scoped application integration

Route: change_password.php, with existing signed-in/required-change guards. Documentation: TVU-Design-System-v1.0/docs/CHANGE-PASSWORD-RC1.md.

Only this legacy page is migrated to a Controller/ViewModel/View and a scoped minimal authentication wrapper. Existing account Model, authentication module, hashing/transaction, session/CSRF, logout and password-support/login sources remain unchanged. Required state comes from the validated session; mode only controls an allowed profile return context.

Numerical short/long character messages apply to ASCII only. UTF-8 validation remains8–72 bytes. Values are not persisted in tests, screenshots, fixtures, logs or reports.

unit.php uses a fake Model/function doubles:45 PASS. views.php uses isolated PHP View rendering:60 PASS. browser.mjs:980 PASS. Successful mutation with a real account, actual hashing/transaction integration and authenticated HTTP success are Not Tested. Do not infer a real password was changed from the hermetic success test.

No production configuration/database writes were used for UI evidence. Pending User Acceptance; not Stable.
