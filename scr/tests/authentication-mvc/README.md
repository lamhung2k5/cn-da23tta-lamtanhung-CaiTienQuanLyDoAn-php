# Authentication MVC — Login RC2 and editorial password support

Implemented in WebsiteQuanLyDoAn using the existing URLs:

- `auth/login.php`
- `auth/ho_tro_mat_khau.php`

## Behavior

Login uses the reviewed D1.2 / AC27+ / PH2 design and the existing Public Shell. No role/context badges or alternate colors. Email is escaped when retained; password is never repopulated. There is exactly one CSRF hidden field. Standard POST remains functional without JavaScript. Production JavaScript adds validation, keyboard password visibility, loading/duplicate guard and pageshow reset for browser back navigation; it does not simulate responses or call a new login API.

Password support uses the editorial detail Title Band, Breadcrumb, 880px reading container, Green/Lime accent and bottom return navigation. The contact/instruction source remains PasswordSupport::settings(). Missing contacts are omitted; source line breaks and escaped text are preserved. There is no invented date, reset form, OTP or email sending. Login/support links preserve scalar role/context query parameters; both URL entrypoints are retained.

## MVC / reuse

- `app/Controllers/AuthenticationController.php`: GET/POST Login, GET-only support, flash feedback, safe system errors and existing redirects.
- `app/Services/AuthenticationService.php`: extracted original authentication sequence, delegating to unchanged authenticateSchoolAccount/createSecureSession helpers. CSRF and malformed input stop before authentication. Role mismatch stops before session creation. Original Dashboard routes, forced change-password precedence and supported academic context remain.
- `app/ViewModels/AuthenticationViewModel.php`: public presentation fields and context-aware internal URLs. No password is passed to Views.
- `app/Views/auth/login.php`: approved Card with real escaped fields and server feedback. `app/Views/auth/support.php`: editorial reading composition.
- `resources/tvu/authentication.js` and `password-support.css`: production-only enhancement and small semantic reading layout. No prototype adapter.
- Shared layout/allowlist extended with page flags; Header active-state logic excludes Login/support from Home. Other page flags retain their behavior.
- `tools/build-tvu-assets.mjs`: 31 hashed assets. Login reuses Design System auth-controls.css/authentication.css and only the approved authEye renderer from the component source. The icon and production runtime are encapsulated together; no synthetic fixtures are bundled.

## Security / compatibility

Existing helpers/security.php, helpers/functions.php, helpers/PasswordSupport.php, models/NguoiDungModel.php, role entrypoints, forced-password-change page and disabled legacy recovery endpoint remain byte-identical in the protected-source baseline.

The global initializeSecurity CSRF guard is unchanged: invalid HTML POST redirects back to Login with a flash Danger message; JSON clients retain their original security response. The service also retains its own CSRF check. There is no frontend lockout timer or altered 15-minute throttle. No Remember Me, account registration, SSO or two-factor flow is added.

## Verification

- Service: 60 checks, PASS. Hermetic CLI test doubles verify role/context/session/CSRF/redirect paths without using real accounts or invoking production throttles.
- Views/source boundary: 91 checks, PASS. Escaping, singleton CSRF field, missing data, synthetic server feedback and read-only support-settings lookup; original security helpers/model protected by hashes.
- Browser/HTTP: 325 checks, PASS. 320/390/768/1024/1280/1366/1440/1920px Light/Dark, low viewport, all PHP feedback/missing/long support cases, first invalid focus, keyboard visibility, real Login → Support → Login with context, normal initial-submit behavior/repeated-submit guard in an isolated View, BFCache reset and shared-page scoping. Real HTTP POST tests stop at CSRF/missing-password validation before authentication.
- Regression: existing Topic backend69 checks and Directory backend147 checks, PASS.

JSON results and browser screenshots are in this directory; open index.html for evidence.

Limits: successful authentication is verified through hermetic service doubles, not a real account login. No database writes or production credential/throttle changes were used for tests. Desktop Edge viewport emulation only; no physical mobile/virtual-keyboard or screen-reader audit. The change-password UI remains for a later task.
