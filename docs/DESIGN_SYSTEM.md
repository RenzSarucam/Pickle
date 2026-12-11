# Design system

Product: sports operations software. The interface prioritizes countdown, attendance counts, court teams, result submission, queue, and completed-game standings. No marketing hero, shader, glassmorphism, decorative animation, or fictional live metrics are required.

## Tokens

Dark: background #101722, sidebar #151E2B, surface #202B3A, lime #B9EF48, team blue #3276AA base with readable lighter text, primary text #F8FAFC, secondary text adjusted from #94A3B8 for readability, border #334155. Light: background #F5F7FA, white surfaces, #101722 text, darker muted text, #E2E8F0-family borders, dark green #487A09 for readable status text. Lime buttons use dark text. Podium gold/silver/bronze retain their identity; light-mode rank text darkens to meet readable contrast.

Inter is bundled locally. Scores/countdowns use tabular numerals. Semantic CSS variables live in resources/css/pickle.css; readability adjustments live in refinements.css. Tailwind remains available for utility and framework pagination styles. Lucide supplies consistent line icons with accessible labels on controls.

## Layout and behavior

Desktop has a sidebar, compact header, current-session band, statistics strip, two court columns, and shared queue/check-in rail. Mobile stacks countdown/counts/courts/queue/standings and exposes five bottom destinations plus a native More dialog. All navigation remains reachable. Tables hide secondary columns on phones; profile pages expose full statistics. Large scores, explicit statuses, and Team A/Team B labels supplement colors.

Native dialogs trap focus and restore it; wire:ignore.self preserves the native open state through Livewire polling and validation. Visible labels, errors, disabled submission states, confirmations, toast status regions, and keyboard focus rings support operation outdoors. Buttons target at least 44px. Reduced-motion preference disables transitions; no continuous decorative animation runs.

Theme preference persists per staff user and in local storage for first paint. Server end timestamps and clock offsets drive Alpine countdowns; browser refresh never resets a session.

Taste guidance is scoped to consistent alignment, hierarchy, original sports identity, and rendered visual review. UI/UX Pro Max's Data-Dense Dashboard guidance and accessibility priorities apply; its generated marketing layout/fonts/colors were discarded in favor of the explicit PRD.

Player-directory status badges use a scoped soft tint, subtle border and static status dot: Available green, Waiting/Assigned blue, Playing teal, Resting amber, and Archived/Inactive/Checked out muted gray. Text labels remain explicit; dark/light foregrounds must meet4.5:1 contrast against their badge background. This palette does not change session/result badge meanings.
