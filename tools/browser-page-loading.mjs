import { chromium, expect } from '@playwright/test';
import fs from 'node:fs/promises';

// Only the existing, isolated QA server/database; no operational data is created.
const base = 'http://127.0.0.1:8766';
const browser = await chromium.launch({ channel: 'chrome', headless: true });
const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
const checks = [];
const errors = [];
const injectedAssetErrors = [];
let injectingAssetFailure = false;
page.on('pageerror', error => (injectingAssetFailure ? injectedAssetErrors : errors).push(error.message));
await fs.mkdir('.runtime/page-loading', { recursive: true });
try {
    let releaseAssets;
    const assetsHeld = new Promise(resolve => { releaseAssets = resolve; });
    await page.route('**/build/assets/*', async route => {
        await assetsHeld;
        await route.continue();
    });
    await page.goto(`${base}/login`, { waitUntil: 'commit' });
    await expect(page.locator('#page-loader')).toBeVisible();
    await expect(page.locator('#page-loader')).toContainText('Pickle Geng');
    await expect(page.getByRole('button', { name: 'Retry', exact: true })).toBeVisible({ timeout: 10000 });
    await page.screenshot({ path: '.runtime/page-loading/slow-start.png', animations: 'disabled' });
    releaseAssets();
    await page.waitForLoadState('load');
    await expect(page.locator('#page-loader')).toBeHidden();
    console.log('PASS: startup loader renders before Vite assets and clears when ready.');
    checks.push('startup before external assets');
    await page.unrouteAll();

    // A missing main bundle must provide recovery rather than unlock unusable UI.
    injectingAssetFailure = true;
    await page.route('**/build/assets/*.js', route => route.abort('failed'));
    await page.reload();
    await expect(page.getByRole('button', { name: 'Retry', exact: true })).toBeVisible();
    await expect(page.locator('.pg-loader-message')).toContainText('could not load');
    await page.getByRole('button', { name: 'Retry', exact: true }).focus();
    await page.keyboard.press('Tab');
    await expect(page.getByRole('button', { name: 'Retry', exact: true })).toBeFocused();
    await page.unrouteAll();
    await page.getByRole('button', { name: 'Retry', exact: true }).click();
    await expect(page.locator('#page-loader')).toBeHidden();
    injectingAssetFailure = false;
    checks.push('failed bundle, keyboard trap, retry recovery');

    await page.route('**/build/assets/*.css', route => route.abort('failed'));
    await page.reload();
    await expect(page.getByRole('button', { name: 'Retry', exact: true })).toBeVisible();
    await expect(page.locator('.pg-loader-message')).toContainText('could not load');
    await page.unrouteAll();
    await page.getByRole('button', { name: 'Retry', exact: true }).click();
    await expect(page.locator('#page-loader')).toBeHidden();
    checks.push('failed stylesheet and retry recovery');

    // Render the actual initial state at every required width and saved theme.
    for (const width of [375, 390, 768, 1024, 1440, 1920]) {
        for (const theme of ['dark', 'light']) {
            await page.setViewportSize({ width, height: 1000 });
            await page.evaluate(theme => localStorage.setItem('pickle-theme', theme), theme);
            let release;
            const held = new Promise(resolve => { release = resolve; });
            await page.route('**/build/assets/*.js', async route => { await held; await route.continue(); });
            await page.reload({ waitUntil: 'commit' });
            await expect(page.locator('#page-loader')).toBeVisible();
            await expect(page.locator('html')).toHaveAttribute('data-theme', theme);
            await expect(page.locator('#page-loader')).toHaveCSS('opacity', '1');
            await page.screenshot({ path: `.runtime/page-loading/start-${width}-${theme}.png`, animations: 'disabled' });
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
            if (width === 375 && theme === 'light') {
                await page.emulateMedia({ reducedMotion: 'reduce' });
                expect(await page.locator('.pg-loader-track').evaluate(el => getComputedStyle(el, '::after').animationName)).toBe('none');
                await page.emulateMedia({ reducedMotion: 'no-preference' });
            }
            release();
            await page.waitForLoadState('load');
            await expect(page.locator('#page-loader')).toBeHidden();
            await page.unrouteAll();
            checks.push(`${width}/${theme} startup and readiness`);
        }
    }

    const credentials = JSON.parse(await fs.readFile('.runtime/browser-credentials.json', 'utf8'));
    await page.getByLabel('Email address').fill(credentials.email);
    await page.getByLabel('Password', { exact: true }).fill(credentials.password);
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await page.waitForURL(base + '/');
    await expect(page.locator('#page-loader')).toBeHidden();
    await page.setViewportSize({ width: 1440, height: 1000 });

    // Canceled navigation must never block a usable current page.
    await page.evaluate(() => document.addEventListener('livewire:navigate', event => event.preventDefault(), { once: true }));
    await page.evaluate(() => window.Livewire.navigate('/players?canceled-loading-check'));
    await page.waitForTimeout(350);
    await expect(page.locator('#page-loader')).toBeHidden();
    expect(new URL(page.url()).pathname).toBe('/');
    checks.push('prevented navigation does not show loader');

    let releaseNavigation;
    const navigationHeld = new Promise(resolve => { releaseNavigation = resolve; });
    await page.route('**/players', async route => { await navigationHeld; await route.continue(); });
    await page.locator('.sidebar a[href="/players"]').click();
    await expect(page.locator('#page-loader')).toBeVisible();
    await expect(page.locator('#page-content')).toHaveAttribute('inert', '');
    await expect(page.locator('#page-content')).toHaveAttribute('aria-busy', 'true');
    expect(await page.locator('.pg-loader-message').evaluate(el => Boolean(el.closest('[aria-busy="true"]')))).toBe(false);
    for (const width of [375, 390, 768, 1024, 1440, 1920]) {
        for (const theme of ['dark', 'light']) {
            await page.setViewportSize({ width, height: 1000 });
            await page.evaluate(theme => document.documentElement.dataset.theme = theme, theme);
            await page.screenshot({ path: `.runtime/page-loading/navigation-${width}-${theme}.png`, animations: 'disabled' });
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
        }
    }
    await expect(page.getByRole('button', { name: 'Stay on this page' })).toBeVisible({ timeout: 10000 });
    await page.getByRole('button', { name: 'Stay on this page' }).click();
    await expect(page.locator('#page-loader')).toBeHidden();
    await expect(page.locator('#page-content')).not.toHaveAttribute('inert', '');
    releaseNavigation();
    await page.unrouteAll({ behavior: 'wait' });
    await page.waitForTimeout(500);
    expect(new URL(page.url()).pathname).toBe('/');
    checks.push('slow navigation, 12 theme/width states, cancel prevents late page swap');

    await page.setViewportSize({ width: 390, height: 844 });
    let releaseMobile;
    const mobileHeld = new Promise(resolve => { releaseMobile = resolve; });
    await page.route('**/waiting-queue', async route => { await mobileHeld; await route.continue(); });
    await page.getByRole('button', { name: 'More', exact: true }).click();
    await page.locator('#more-menu a[href="/waiting-queue"]').click();
    await expect(page.locator('#page-loader')).toBeVisible();
    await expect(page.locator('#more-menu')).not.toHaveAttribute('open', '');
    await expect(page.getByRole('button', { name: 'Stay on this page' })).toBeVisible({ timeout: 10000 });
    await page.getByRole('button', { name: 'Retry', exact: true }).focus();
    await expect(page.getByRole('button', { name: 'Retry', exact: true })).toBeFocused();
    await page.keyboard.press('Shift+Tab');
    await expect(page.getByRole('button', { name: 'Stay on this page' })).toBeFocused();
    await page.getByRole('button', { name: 'Stay on this page' }).click();
    await expect(page.getByRole('button', { name: 'More', exact: true })).toBeFocused();
    releaseMobile();
    await page.unrouteAll({ behavior: 'wait' });
    await page.setViewportSize({ width: 1440, height: 1000 });
    checks.push('mobile More dialog releases top layer; recovery traps and restores focus');

    let releaseSuperseded;
    const supersededHeld = new Promise(resolve => { releaseSuperseded = resolve; });
    await page.route('**/open-play', async route => { await supersededHeld; await route.continue(); });
    await page.evaluate(() => {
        window.Livewire.navigate('/open-play');
        window.Livewire.navigate('/statistics');
    });
    await page.waitForURL(base + '/statistics');
    releaseSuperseded();
    await page.unrouteAll({ behavior: 'wait' });
    await page.waitForTimeout(500);
    expect(new URL(page.url()).pathname).toBe('/statistics');
    await expect(page.locator('#page-loader')).toBeHidden();
    checks.push('superseded navigation cannot replace the latest destination');

    await page.context().setOffline(true);
    await page.locator('.sidebar a[href="/statistics"]').click();
    await expect(page.locator('.pg-loader-message')).toContainText('offline');
    await page.context().setOffline(false);
    await expect(page.locator('.pg-loader-message')).toContainText('Connection restored');
    await page.getByRole('button', { name: 'Retry', exact: true }).click();
    await page.waitForURL(base + '/statistics');
    await expect(page.locator('#page-loader')).toBeHidden();
    checks.push('offline navigation and explicit GET retry');

    // A request may fail while navigator.onLine remains true.
    await page.route('**/game-history', route => route.abort('failed'));
    await page.locator('.sidebar a[href="/game-history"]').click();
    await expect(page.getByRole('button', { name: 'Stay on this page' })).toBeVisible({ timeout: 10000 });
    await page.getByRole('button', { name: 'Stay on this page' }).click();
    await page.unrouteAll();
    await expect(page.locator('#page-loader')).toBeHidden();
    checks.push('failed navigation stays recoverable');

    await page.locator('.sidebar a[href="/players"]').click();
    await page.waitForURL(base + '/players');
    await expect(page.locator('#page-loader')).toBeHidden();
    await page.locator('.sidebar a[href="/leaderboard"]').click();
    await page.waitForURL(base + '/leaderboard');
    await page.goBack();
    await page.waitForURL(base + '/players');
    await expect(page.locator('#page-loader')).toBeHidden();
    await page.goForward();
    await page.waitForURL(base + '/leaderboard');
    await expect(page.locator('#page-loader')).toBeHidden();
    expect(await page.locator('#page-loader').count()).toBe(1);
    await expect(page.locator('head link[data-pickle-styles]')).toHaveCount(1);
    checks.push('repeated navigation, Back/Forward, single persisted overlay');

    const noJs = await browser.newContext({ javaScriptEnabled: false });
    const plainPage = await noJs.newPage();
    await plainPage.goto(base + '/login');
    await expect(plainPage.locator('#page-loader')).toBeHidden();
    await expect(plainPage.getByLabel('Email address')).toBeVisible();
    await noJs.close();
    checks.push('JavaScript-disabled page remains accessible');
    expect(errors).toEqual([]);
    await fs.writeFile('.runtime/page-loading/report.json', JSON.stringify({ checks, errors, injectedAssetErrors }, null, 2));
    console.log(`PASS: ${checks.length} loading/recovery checks; 24 theme/width screenshots; no unexpected page errors (${injectedAssetErrors.length} expected Alpine errors while the app bundle was deliberately blocked).`);
} finally {
    await browser.close();
}
