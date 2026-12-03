window.staffLogin = () => ({
    busy: false, status: 'idle', error: '', fieldErrors: {}, attempted: false, needsRefresh: false,
    async submit(form) {
        if (this.busy) return;
        this.busy = true;
        this.status = 'loading';
        this.error = '';
        this.fieldErrors = {};
        this.attempted = true;
        this.needsRefresh = false;
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 20000);
        try {
            const response = await fetch(form.action, {
                method: 'POST', body: new FormData(form), credentials: 'same-origin',
                headers: { Accept: 'application/json' }, signal: controller.signal,
            });
            // An already-authenticated tab may be redirected by guest middleware.
            const payload = response.headers.get('content-type')?.includes('application/json') ? await response.json() : {};
            const destination = response.redirected && response.ok ? response.url : payload.redirect;
            if (response.ok && typeof destination === 'string') {
                const url = new URL(destination, window.location.origin);
                this.status = 'success';
                window.location.assign(url.origin === window.location.origin ? url.href : '/');
                return;
            }
            if (response.status === 422 || response.status === 429) {
                for (const field of ['email', 'password']) {
                    const message = payload.errors?.[field]?.[0];
                    if (typeof message === 'string') this.fieldErrors[field] = message;
                }
                this.error = response.status === 429
                    ? 'Too many sign-in attempts. Wait a minute before trying again.'
                    : 'Please check your email and password.';
            } else if (response.status === 419) {
                this.error = 'Your sign-in page has expired. Refresh the page and try again.';
                this.needsRefresh = true;
            } else {
                this.error = 'Sign-in is temporarily unavailable. Please try again shortly.';
            }
        } catch (error) {
            this.error = error.name === 'AbortError'
                ? 'Sign-in is taking longer than expected. Please try again.'
                : 'Unable to connect. Check your internet connection and try again.';
        } finally {
            clearTimeout(timeout);
            if (this.status !== 'success') {
                this.busy = false;
                this.status = 'idle';
                this.$nextTick(() => this.$refs.error?.focus());
            }
        }
    },
});
