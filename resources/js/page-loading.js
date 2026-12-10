// Inlined by the shared layout so this can run before any external assets arrive.
(() => {
    if (window.picklePageLoading) return;

    let phase = 'startup';
    let destination = window.location.href;
    let previousFocus = null;
    let showTimer;
    let slowTimer;
    let hideTimer;
    let appReady = false;
    let livewireReady = false;
    let domReady = document.readyState !== 'loading';
    let assetsFailed = false;
    let navigationVersion = 0;
    const requests = new Map();
    const cancelledDestinations = new Set();
    const overlay = () => document.getElementById('page-loader');
    const content = () => document.getElementById('page-content');
    const canonical = value => new URL(value, window.location.href).href;
    // Stylesheets block subsequent parser scripts; this class paints the loader
    // as soon as its markup arrives, even before the body mount can execute.
    document.documentElement.classList.add('pg-initial-loading');

    function show() {
        const screen = overlay();
        if (!screen || phase === 'idle') return;
        // Native dialogs occupy the browser's top layer above every z-index.
        // Release the mobile navigation dialog before showing recovery controls.
        const moreMenu = document.getElementById('more-menu');
        if (phase === 'navigation' && moreMenu?.open) moreMenu.close();
        clearTimeout(hideTimer);
        if (screen.hidden || !screen.classList.contains('is-visible')) previousFocus = document.activeElement;
        screen.hidden = false;
        screen.inert = false;
        screen.removeAttribute('aria-hidden');
        screen.classList.add('is-visible');
        document.documentElement.classList.add('pg-loading-active');
        if (content()) {
            content().inert = true;
            content().setAttribute('aria-busy', 'true');
        }
        if (!screen.contains(document.activeElement)) screen.focus({ preventScroll: true });
    }

    function recover(message) {
        if (phase === 'idle') return;
        show();
        const screen = overlay();
        if (!screen) return;
        screen.querySelector('.pg-loader-message').textContent = message;
        screen.querySelector('.pg-loader-actions').hidden = false;
        screen.querySelector('[data-loader-cancel]').hidden = phase !== 'navigation';
    }

    function begin(url) {
        const nextDestination = canonical(url);
        if (phase === 'navigation' && destination !== nextDestination) cancelRequests();
        clearTimeout(showTimer);
        clearTimeout(slowTimer);
        phase = 'navigation';
        destination = nextDestination;
        cancelledDestinations.delete(destination);
        const screen = overlay();
        if (screen) {
            screen.querySelector('.pg-loader-message').textContent = 'Opening your page…';
            screen.querySelector('.pg-loader-actions').hidden = true;
        }
        showTimer = setTimeout(show, 250);
        slowTimer = setTimeout(() => recover('This is taking longer than usual. Check your connection, or try again.'), 8000);
        return ++navigationVersion;
    }

    function finish() {
        clearTimeout(showTimer);
        clearTimeout(slowTimer);
        clearTimeout(hideTimer);
        phase = 'idle';
        const screen = overlay();
        const ownedFocus = screen?.contains(document.activeElement);
        if (content()) {
            content().inert = false;
            content().removeAttribute('aria-busy');
        }
        document.documentElement.classList.remove('pg-loading-active');
        document.documentElement.classList.remove('pg-initial-loading');
        if (screen) {
            screen.classList.remove('is-visible');
            screen.inert = true;
            screen.setAttribute('aria-hidden', 'true');
            hideTimer = setTimeout(() => { screen.hidden = true; }, 200);
        }
        if (ownedFocus) {
            if (previousFocus?.isConnected && previousFocus !== document.body) previousFocus.focus({ preventScroll: true });
            else {
                const target = document.querySelector('[autofocus]') || document.getElementById('main');
                if (target) {
                    if (!target.hasAttribute('tabindex') && target.id === 'main') target.setAttribute('tabindex', '-1');
                    target.focus({ preventScroll: true });
                }
            }
        }
        previousFocus = null;
        requests.clear();
    }

    function ready() {
        if (phase !== 'startup') return;
        if (assetsFailed) return;
        const styles = document.querySelector('link[data-pickle-styles]');
        if (domReady && appReady && livewireReady && (!styles || styles.media === 'all')) finish();
    }

    function cancelRequests() {
        // Livewire retries an aborted prefetch with a regular page request.
        // Keep that fallback canceled until the user starts a fresh visit.
        cancelledDestinations.add(destination);
        for (const controller of requests.get(destination) || []) controller.abort();
        requests.delete(destination);
    }

    window.picklePageLoading = {
        mount() {
            if (phase !== 'startup') return;
            show();
            if (!navigator.onLine) recover('You appear to be offline. Reconnect, then retry.');
        },
    };
    slowTimer = setTimeout(() => recover('This is taking longer than usual. Check your connection, then retry.'), 8000);

    document.addEventListener('pickle:app-ready', () => { appReady = true; ready(); });
    document.addEventListener('pickle:styles-ready', ready);
    document.addEventListener('livewire:initialized', () => { livewireReady = true; ready(); });
    document.addEventListener('DOMContentLoaded', () => {
        domReady = true;
        if (content() && overlay()?.classList.contains('is-visible')) {
            content().inert = true;
            content().setAttribute('aria-busy', 'true');
        }
        ready();
    });
    document.addEventListener('livewire:navigate', event => {
        if (event.defaultPrevented) return;
        const url = event.detail.url;
        if (!navigator.onLine) {
            event.preventDefault();
            begin(url);
            recover('You appear to be offline. Reconnect, then retry.');
            return;
        }
        // Cached pages can finish in this same call stack. Begin synchronously
        // so their completion clears our timers instead of racing a microtask.
        const version = begin(url);
        queueMicrotask(() => {
            if (event.defaultPrevented && phase === 'navigation' && version === navigationVersion) finish();
        });
    });
    document.addEventListener('livewire:navigated', () => {
        if (phase === 'startup') ready();
        else finish();
    });
    document.addEventListener('livewire:init', () => {
        window.Livewire.hook('navigate.request', ({ uri, options }) => {
            const controller = new AbortController();
            const original = options.signal;
            if (original.aborted) controller.abort();
            else original.addEventListener('abort', () => controller.abort(), { once: true });
            options.signal = controller.signal;
            const url = canonical(uri);
            if (cancelledDestinations.has(url)) controller.abort();
            if (!requests.has(url)) requests.set(url, new Set());
            requests.get(url).add(controller);
        });
    });
    window.addEventListener('offline', () => recover('You appear to be offline. Reconnect, then retry.'));
    window.addEventListener('online', () => {
        if (phase !== 'idle' && !overlay()?.querySelector('.pg-loader-actions').hidden) {
            recover('Connection restored. Retry when you are ready.');
        }
    });
    window.addEventListener('pageshow', event => { if (event.persisted) finish(); });
    window.addEventListener('error', event => {
        const target = event.target;
        if (phase !== 'startup' || !(target instanceof Element)) return;
        if (target.matches('script[src], link[rel="stylesheet"]')) {
            assetsFailed = true;
            recover('Some page files could not load. Check your connection, then retry.');
        }
    }, true);
    document.addEventListener('click', event => {
        if (event.target.closest('[data-loader-retry]')) {
            cancelRequests();
            const url = new URL(destination);
            if (url.origin === window.location.origin) window.location.assign(url.href);
        } else if (event.target.closest('[data-loader-cancel]')) {
            cancelRequests();
            finish();
        }
    });
    document.addEventListener('keydown', event => {
        const screen = overlay();
        if ((!screen?.classList.contains('is-visible') && !document.documentElement.classList.contains('pg-initial-loading')) || event.key !== 'Tab') return;
        const buttons = [...screen.querySelectorAll('button')].filter(button => !button.hidden && !button.closest('[hidden]'));
        if (buttons.length === 0) { event.preventDefault(); screen.focus(); return; }
        const first = buttons[0];
        const last = buttons[buttons.length - 1];
        if (event.shiftKey && (document.activeElement === first || document.activeElement === screen)) {
            event.preventDefault(); last.focus();
        } else if (!event.shiftKey && (document.activeElement === last || document.activeElement === screen)) {
            event.preventDefault(); first.focus();
        }
    });
})();
