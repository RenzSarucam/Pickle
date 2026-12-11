# Player archive confirmation refinement

Status: approved by the user on December 11, 2026.

The screenshot highlights the browser-native archive confirmation over the Players directory. Replace that confirmation with a compact, theme-aware application dialog that fits the approved operational navy/lime design. Keep this refinement focused on the archive interaction and its action control.

## Approaches

- Keep the browser confirmation: minimal change, but its appearance and generic OK label cannot match the application.
- Use the application's native HTML dialog pattern (recommended): consistent styling, keyboard focus containment, Escape cancellation, and focus restoration without a new dependency.
- Redesign the entire directory: broader visual change that is unnecessary for the popup highlighted in the screenshot.

## Proposed presentation

Show an archive icon, the heading `Archive player?`, and the selected player's name. Explain that their game history and statistics remain preserved. Use a small bordered information panel and a clearly separated footer with `Cancel` and `Archive player` controls. Use existing Inter typography, semantic theme colors, a restrained backdrop, and modest rounded corners.

On mobile, fit the dialog inside the viewport with comfortable padding and controls at least 44px high. Respect reduced motion. Set initial focus to Cancel, contain focus while open, support Escape before submission, and restore focus to the initiating control. Show pending feedback, prevent duplicate submission, and make server rejection readable without implying success.

## Constraints and verification

Retain fresh server authorization, active-attendance restrictions, and historical preservation through PlayerService. Selecting or canceling must not archive anyone. Do not change registration, attendance, search, pagination, or operational records. Preserve unrelated uncommitted release-banner work.

Verify confirmation/cancellation/error states and the existing archive authorization rules. Build with npm.cmd run build. Inspect the actual dialog at 375, 390, 768, 1024, 1440, and 1920 pixels in both themes, including keyboard focus, overflow, and reduced motion. Use isolated QA/test data only; record unavailable checks explicitly.
