// The server owns the selected target, authorization, and archive rules.
window.playerArchiveDialog = ($wire) => ({
    open: $wire.$entangle('showArchive'),
    pending: false,
    error: '',
    trigger: null,
    stopIntercepting: null,
    init() {
        this.stopIntercepting = $wire.$intercept('confirmArchive', ({ onError }) => {
            // Keep HTTP rejections in this dialog rather than the framework error overlay.
            onError(({ preventDefault }) => preventDefault());
        });
    },
    sync(open) {
        const dialog = this.$el;
        if (open && !dialog.open) {
            if (!this.trigger?.isConnected) this.trigger = document.activeElement;
            this.error = '';
            dialog.showModal();
            this.$refs.cancel.focus();
        } else if (!open && dialog.open) {
            dialog.close();
            this.$nextTick(() => {
                const fallback = document.querySelector('.search-field input');
                (this.trigger?.isConnected ? this.trigger : fallback)?.focus();
            });
        }
    },
    trapFocus(event) {
        const controls = [...this.$el.querySelectorAll('button:not(:disabled)')];
        const first = controls[0];
        const last = controls.at(-1);
        if (!first || (event.shiftKey && document.activeElement === first) || (!event.shiftKey && document.activeElement === last)) {
            event.preventDefault();
            (event.shiftKey ? last : first)?.focus();
            if (!first) this.$el.focus();
        }
    },
    async confirm() {
        if (this.pending) return;
        if (!navigator.onLine) {
            this.error = 'You are offline. Reconnect before archiving this player.';
            return;
        }
        this.pending = true;
        this.$nextTick(() => this.$el.focus());
        this.error = '';
        try {
            await $wire.confirmArchive();
        } catch (error) {
            this.error = error?.status === 403
                ? 'Your access has changed. Reload the page to check your permissions.'
                : 'Could not confirm the archive. Reload to check the player’s status before trying again.';
        } finally {
            this.pending = false;
        }
    },
    destroy() { this.stopIntercepting?.(); },
});
