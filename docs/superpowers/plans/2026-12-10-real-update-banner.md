# Real update banner implementation plan

Spec: `docs/superpowers/specs/2026-12-10-real-update-banner-design.md`. Native execution in the existing user workspace.

- [x] Add failing release endpoint/file/authorization tests and a real browser test for absent/matching release, changed release, real reload, Later deadline, storage synchronization, offline/errors, and unsaved-input protection.
- [x] Emit `public/build/release.json` with a random 32-hex release ID on each Vite production build. Add a focused file reader and no-store authenticated release endpoint; embed the loaded release in authenticated layout metadata.
- [x] Add the shared persistent slim banner and a single update monitor: 60-second visible polling, 20-minute persisted snooze, fresh Update now check, pending-action/upload guard and visible edited-form confirmation. Support Livewire navigation, reconnect/focus and dark/light/reduced motion.
- [x] Verify two real builds produce different IDs; run isolated Artisan tests, build, browser timer/reload/recovery checks, and all six PRD widths in both themes. Obtain independent review, resolve findings, and document actual evidence/limits.
