# Authenticated workspace sidebar checks

Run commands from workspace root with Docker Compose up. These checks use real existing accounts in temporary review sessions and only GET pages; they do not change passwords, registrations or settings.

- `docker compose exec -T web php tests/workspace-sidebar/check.php`: role route mapping, component rendering, guest/mandatory-password exclusions, unchanged backend hashes.
- Run `tests/workspace-sidebar/prepare-sessions.php` as www-data and save stdout privately to `.recovery/workspace-review-sessions.json`. Do not print session values. This creates only temporary session files for existing eligible users.
- Edge must expose CDP on port 9243. Run `node WebsiteQuanLyDoAn/tests/workspace-sidebar/browser.mjs` then `interactions.mjs` sequentially. These inspect real shared screens and open/cancel UI overlays without submitting mutations.
- Log out each temporary session using the original CSRF-protected logout endpoint after review. Do not remove users or application sessions belonging to the user.

The public layout keeps natural document scrolling. Native student pages retain their shell scroller. Both use the same sidebar component/controller. Legacy lecturer/leadership pages retain their original sidebar and are not migrated by this task.
