# Player photo upload and crop

Scope: improve the existing player registration/edit photo field requested by the user. Preserve the approved operational dashboard, optional photos, current authorization, generated storage filenames, and server image validation.

Implementation choices: use the existing Alpine/Livewire stack with a local canvas crop, rather than adding an image service or dependency. Display a round preview and a square crop editor in the existing form; support pointer drag, keyboard arrows, zoom, cancel, undo, and upload retry. Produce a 512 × 512 JPEG. Block saving during crop/upload. Existing persisted photos remain visible when editing. Closing/reopening clears unsaved crop state. The focused photo module owns geometry and browser state; PlayerManager still owns validation/storage through its existing save operation.

- [x] Establish failing crop geometry tests, then implement bounded square crop math.
- [x] Add a presentational Blade picker and theme-token styles, integrate with the existing player form.
- [x] Preserve upload limits and existing service authorization; expose the existing photo URL for editing.
- [x] Exercise real browser crop/upload/save/edit behavior and recoverable upload failures on an isolated QA database.
- [x] Check all six PRD widths in both themes and inspect actual screenshot captures.
- [x] Run Artisan tests with tools/php, production Vite build, formatting, and diff checks; record evidence in EXECUTION_LEDGER.

Browser checks exposed two lifecycle issues: canvas focus needed to wait for the display frame, and deferred Livewire dialog updates could preserve pending crop state on close/reopen. Fixed and retained regression coverage. The shared native dialog now derives its accessible name from its heading, so Register/Edit labels follow Livewire updates despite wire:ignore.self.
