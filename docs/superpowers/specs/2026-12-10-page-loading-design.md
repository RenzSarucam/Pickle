# Pickle Geng page loading design

Status: approved by the user on December 10, 2026: "sige approved ko". Dark and light theme support explicitly reaffirmed.

## Intent

Give staff clear, smooth feedback while Pickle Geng first loads or a page navigation takes longer on a weak connection. Keep the approved operational dashboard, navy/lime identity, persistent light theme, and existing business rules.

## Proposed experience

- First load: a full-screen Pickle Geng wordmark, tagline, and restrained animated loading indicator, visible without waiting for the main asset bundle.
- Navigation: show the same screen only after a short delay, so fast page changes do not flash an overlay. Background polling and ordinary button actions keep their existing local feedback.
- Ready: fade away promptly when the page is ready, without a forced minimum wait or invented progress percentage.
- Slow/offline: explain the connection state and offer Retry. During an interrupted navigation, also allow returning to the current page. Do not leave an indefinite blocking screen.
- Accessibility: readable text, status announcement, keyboard-accessible recovery controls, reduced-motion support, no horizontal overflow, and no hidden overlay intercepting input.
- Safety: use current server-rendered content and normal authorized navigation; do not queue writes, retry mutations, or change session timers.

## Approaches

Recommended: an initial branded screen plus a delayed navigation screen, with shared recovery behavior. This covers the requested first-load and weak-signal cases.

Alternative considered: a small loading bar for navigation. It obstructs less content but gives less visible first-load feedback. The user approved the recommended branded-screen approach.

## Implementation and verification scope

Use the shared Blade layout, a focused loading controller, and critical theme-aware CSS. Ensure startup feedback still works while Vite assets are delayed, does not stay stuck if an asset fails, survives Livewire page replacement, and clears on browser history restoration.

Verify real browser behavior with delayed assets/navigation, offline and recovery, failed requests, repeated navigation, keyboard access, reduced motion, and both themes at 375, 390, 768, 1024, 1440, and 1920 pixels. Run relevant existing Artisan checks and npm.cmd run build with tools/php applied; record actual evidence and any unavailable checks.
