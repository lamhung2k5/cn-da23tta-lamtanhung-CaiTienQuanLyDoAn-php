# Lecturer Profile MVC — All topics filter

Route: `giang_vien_chi_tiet_v2.php?id=<public lecturer id>`. Existing `email` links remain supported when no id is supplied. Directory actions already use this route.

The Design System and production Profile now show **Tất cả đề tài**, **Cơ sở ngành**, **Chuyên ngành**, with counts over all approved topics, including full topics. All is selected by default; invalid category inputs normalize to All. Production uses GET, so filter state is shareable and works with a normal submit when JavaScript is disabled.

## MVC and reusable components

- `app/Controllers/LecturerProfileController.php`: GET-only route, public-profile lookup, legacy email compatibility, 404/503 responses, no-store cache.
- `app/ViewModels/LecturerProfileViewModel.php`: explicit public presentation fields, separate raw name/degree, correct source field mapping, maximum minus approved counter, counts and filtering.
- `app/Views/lecturers/profile.php`, `partials/overview.php`, `partials/topic-filter.php`: composition and escaped server rendering.
- Existing `lecturers/partials/identity`, `academic-item`, `contact-item` are reused. Existing `topics/partials/card`, `capacity`, `document`, Drawer controller and reading tabs are extended/reused. Catalog card output keeps its original lecturer metadata and capacity wording.
- `resources/tvu/lecturer-profile.js`: Navbar-aware sticky/fallback and existing Drawer integration. No fixtures, client-side data adapter or new framework.
- `tools/build-tvu-assets.mjs` adds Profile CSS/JS to the hashed manifest (27 assets). The public layout includes them only for Profile.

The custom Profile CSS comes from the approved Design System composition: two-column layout, conditional Overview groups and Sticky fallback are specific to Profile and do not replace Directory/GH3 styling.

## Data boundary

`GiangVienModel` and database schema/data are unchanged. `getPublicProfile`/`getDirectory` retain public/active/role predicates. Only after finding a public profile does the Controller call `getPublicTopics`, preserving approved-topic ordering and including full topics. Catalog queries remain unchanged. Pending registrations do not reserve capacity, and remaining availability does not imply registration eligibility.

No real contact values or internal records are copied into fixtures. Production contains no synthetic marker or demo note. CLI rendering tests use synthetic arrays in memory; browser tests inject their rendered HTML into an isolated browser document rather than publishing a fixture endpoint.

## Verification

- `tests/lecturer-profile-mvc/check.php`: read-only transaction checks public visibility, hidden/unknown ids, query parity, plus ViewModel/escape/missing-data tests and isolated PHP View samples.
- `tests/lecturer-profile-mvc/browser-check.mjs`: real Directory → Profile and server filters; synthetic PHP Views at 320–1920px, Light/Dark, full/minimal/long/empty/missing/error states, full-topic Drawer, keyboard/focus, sticky/fallback and scoped shared pages.
- Existing Directory and Topic backend suites are rerun. Exact results live alongside the test scripts.
- Design System Profile core/extended/Portal checks are rerun for the three-choice filter. Its historical protected-source baseline excludes exactly six files authorized by this migration: Core/View, public layout, Topic card/capacity, asset manifest and Profile entrypoint. Remaining protected source files, including Model and shared controllers, are still checked unchanged.

Limits: emulated viewports and desktop Edge, no physical device or screen reader test. Test results do not imply authorization to register for any topic.
