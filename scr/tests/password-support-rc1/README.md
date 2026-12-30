# Password Support RC1 application integration

See TVU-Design-System-v1.0/docs/PASSWORD-SUPPORT-RC1.md for complete source/reuse/content and validation details.

Route/Controller are unchanged. Reading Area uses SC4 built from the shared Lecturer Contact Item, official three-step support content and neutral Shield note. Configuration values remain unchanged; the existing redundant huong_dan line is intentionally not rendered. Invalid URI formats remain escaped plain text. Canonical CSS is imported through the31-asset manifest.

CLI check.php is guarded by PHP_SAPI and reads synthetic.json only for isolated tests. It does not write database configuration. Missing/long browser cases are rendered as PHP Views and injected into an isolated browser document, rather than enabling fixtures in production.

Results:47 PHP checks passed; shared browser runner in TVU-Design-System-v1.0/tests/password-support/check.mjs --app passed664 checks. Authentication service60 and Directory147 regression checks passed. No physical-device or screen-reader audit, no authentication policy changes.

Implemented / Integrated / Tested — Pending User Acceptance; not Stable.
