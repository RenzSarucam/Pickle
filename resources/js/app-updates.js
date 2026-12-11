// A release notice never reloads on its own. The user owns the refresh.
(() => {
    function start() {
        if (window.pickleUpdateMonitor) return;
        const current = document.querySelector('meta[name="pickle-release"]')?.content;
        const endpoint = document.querySelector('meta[name="pickle-release-url"]')?.content;
        if (!/^[a-f0-9]{32}$/.test(current || '') || !endpoint || !document.getElementById('app-update-banner')) return;
        if (new URL(endpoint, location.href).origin !== location.origin) return;
        window.pickleUpdateMonitor = true;

        const REMINDER_MS = 20 * 60 * 1000;
        const key = `pickle-update-snooze:${current}`;
        const lifecycle = new AbortController();
        const fields = new Map();
        const uploads = new Set();
        const photoEditors = new Set();
        const screen = () => document.getElementById('app-update-banner');
        let latest = null;
        let memoryUntil = 0;
        let storageFallback = false;
        let reminder;
        let interval;
        let activeCheck;
        let checking = null;
        let pendingWrites = 0;
        let attempt = 0;
        let verifying = false;
        let reloading = false;
        let stopped = false;
        let message = '';
        const listen = (target, event, handler, options = {}) => target.addEventListener(event, handler, { ...options, signal: lifecycle.signal });

        function deadline() {
            if (storageFallback) return memoryUntil;
            try {
                const value = Number(localStorage.getItem(key));
                if (Number.isFinite(value) && value >= 0) memoryUntil = value;
            } catch (_) { storageFallback = true; }
            return memoryUntil;
        }

        function render() {
            const banner = screen();
            if (!banner || stopped) return;
            clearTimeout(reminder);
            const remaining = deadline() - Date.now();
            const available = latest && latest !== current;
            banner.hidden = !available || remaining > 0;
            banner.dataset.updating = String(reloading);
            const notice = banner.querySelector('[data-update-message]');
            const copy = message || 'A fresh version of Pickle Geng is ready.';
            if (notice.textContent !== copy) notice.textContent = copy;
            const button = banner.querySelector('[data-update-now]');
            button.disabled = verifying || reloading;
            button.querySelector('span').textContent = reloading ? 'Updating…' : verifying ? 'Checking…' : 'Update now';
            banner.querySelector('[data-update-later]').disabled = reloading;
            if (available && remaining > 0) reminder = setTimeout(render, Math.min(remaining, REMINDER_MS));
        }

        function check(force = false) {
            if (stopped || (!force && document.visibilityState === 'hidden') || !navigator.onLine) return Promise.resolve(false);
            if (checking) return checking;
            activeCheck = new AbortController();
            const timeout = setTimeout(() => activeCheck?.abort(), 8000);
            checking = (async () => {
                try {
                    const response = await fetch(endpoint, {
                        credentials: 'same-origin', cache: 'no-store',
                        headers: { Accept: 'application/json' }, signal: activeCheck.signal,
                    });
                    if (stopped) return false;
                    if (response.redirected || response.status === 401 || response.status === 403) {
                        latest = null;
                        render();
                        return false;
                    }
                    if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) return false;
                    const data = await response.json();
                    if (stopped || !/^[a-f0-9]{32}$/.test(data?.version || '')) return false;
                    latest = data.version;
                    message = '';
                    render();
                    return true;
                } catch (_) {
                    return false;
                } finally {
                    clearTimeout(timeout);
                    checking = null;
                    activeCheck = null;
                }
            })();
            return checking;
        }

        function value(field) {
            if (field.type === 'checkbox' || field.type === 'radio') return String(field.checked);
            if (field.type === 'file') return JSON.stringify([...field.files].map(file => [file.name, file.size, file.lastModified]));
            if (field.multiple && field.selectedOptions) return JSON.stringify([...field.selectedOptions].map(option => option.value));
            return field.value;
        }

        function visible(field) {
            return field.isConnected && field.getClientRects().length > 0 && !field.closest('[hidden], [inert]');
        }

        function snapshotFields() {
            for (const field of fields.keys()) if (!field.isConnected) fields.delete(field);
            document.querySelectorAll('form input, form select, form textarea').forEach(field => {
                if (visible(field) && !fields.has(field)) fields.set(field, value(field));
            });
        }

        function editedForm() {
            for (const [field, original] of fields) {
                if (visible(field) && field.closest('form') && value(field) !== original) return true;
            }
            return false;
        }

        function busy() {
            for (const editor of photoEditors) if (!editor.isConnected) photoEditors.delete(editor);
            if (!pendingWrites && !uploads.size && !photoEditors.size) return false;
            message = 'Please wait for your changes to finish saving or uploading, then update.';
            render();
            return true;
        }

        async function update() {
            if (verifying || reloading || busy()) return;
            const token = ++attempt;
            verifying = true;
            render();
            try {
                const reached = await check(true);
                if (token !== attempt || stopped) return;
                if (!reached) {
                    message = navigator.onLine ? 'Could not check the update. Please try again.' : 'You appear to be offline. Reconnect, then update.';
                    return;
                }
                if (latest === current || busy()) return;
                if (editedForm() && !window.confirm('You may have unsaved changes. Refresh and update anyway?')) return;
                reloading = true;
                render();
                window.location.reload();
            } finally {
                if (token === attempt) {
                    verifying = false;
                    render();
                }
            }
        }

        function later() {
            if (reloading) return;
            attempt++;
            verifying = false;
            memoryUntil = Date.now() + REMINDER_MS;
            try { localStorage.setItem(key, String(memoryUntil)); storageFallback = false; } catch (_) { storageFallback = true; }
            message = '';
            render();
        }

        let hooked = false;
        function hookRequests() {
            if (hooked || !window.Livewire?.interceptMessage) return;
            hooked = true;
            window.Livewire.interceptMessage(({ onSend, onFinish }) => {
                let counted = false;
                onSend(({ payload }) => {
                    if (stopped) return;
                    const calls = payload.calls || [];
                    if (Object.keys(payload.updates || {}).length || calls.some(call => !['$refresh', 'refreshSession'].includes(call.method))) {
                        counted = true;
                        pendingWrites++;
                    }
                });
                onFinish(() => {
                    if (counted) { counted = false; pendingWrites = Math.max(0, pendingWrites - 1); }
                });
            });
        }
        hookRequests();
        listen(document, 'livewire:init', hookRequests);
        listen(document, 'focusin', event => {
            const field = event.target;
            if (field.matches('input, select, textarea') && field.closest('form') && !fields.has(field)) fields.set(field, value(field));
        });
        listen(document, 'reset', event => queueMicrotask(() => {
            event.target.querySelectorAll('input, select, textarea').forEach(field => fields.set(field, value(field)));
        }));
        listen(document, 'click', event => {
            if (event.target.closest('#app-update-banner [data-update-now]')) update();
            else if (event.target.closest('#app-update-banner [data-update-later]')) later();
        });
        const uploadKey = event => `${event.detail?.id || ''}:${event.detail?.property || ''}`;
        listen(window, 'livewire-upload-start', event => uploads.add(uploadKey(event)));
        for (const event of ['livewire-upload-finish', 'livewire-upload-error', 'livewire-upload-cancel']) listen(window, event, event => uploads.delete(uploadKey(event)));
        listen(document, 'photo-state', event => {
            if (!(event.target instanceof Element)) return;
            if (event.detail?.pending) photoEditors.add(event.target);
            else photoEditors.delete(event.target);
        });
        listen(window, 'storage', event => {
            if (event.key !== key && event.key !== null) return;
            storageFallback = false;
            memoryUntil = 0;
            attempt++;
            verifying = false;
            render();
        });
        listen(window, 'focus', () => { render(); check(); });
        listen(window, 'online', () => check());
        listen(document, 'visibilitychange', () => {
            if (document.visibilityState === 'visible') { render(); check(); }
        });
        listen(document, 'livewire:navigated', () => {
            if (!screen()) {
                stopped = true;
                activeCheck?.abort();
                clearInterval(interval);
                clearTimeout(reminder);
                lifecycle.abort();
                delete window.pickleUpdateMonitor;
                return;
            }
            snapshotFields();
            render();
            check();
        });
        snapshotFields();
        render();
        interval = setInterval(() => check(), 60000);
        check();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
    else start();
})();
