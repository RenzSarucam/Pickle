import { chromium, expect } from '@playwright/test';
import fs from 'node:fs/promises';

// Dedicated existing QA server/database; never point this at production.
const base = 'http://127.0.0.1:8766';
const credentials = JSON.parse(await fs.readFile('.runtime/browser-credentials.json', 'utf8'));
const browser = await chromium.launch({ channel: 'chrome', headless: true });
const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
const errors = [];
page.on('pageerror', error => errors.push(error.message));
await fs.mkdir('.runtime/login-screenshots', { recursive: true });
const checks = [];
async function fill(email = credentials.email, password = credentials.password) {
    await page.getByLabel('Email address', { exact: true }).fill(email);
    await page.getByLabel('Password', { exact: true }).fill(password);
}
try {
    await page.goto(`${base}/login`);
    await fill(`signin-check-${Date.now()}@example.test`, 'incorrect-test-password');
    const idleButton = await page.locator('.login-submit').boundingBox();
    const idleFooter = await page.locator('.login-note').last().boundingBox();
    let posts = 0;
    let releaseFirst;
    const firstHeld = new Promise(resolve => { releaseFirst = resolve; });
    await page.route('**/login', async route => {
        if (route.request().method() !== 'POST') return route.continue();
        posts++;
        await firstHeld;
        await route.continue();
    });
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await expect(page.getByRole('button', { name: 'Signing in…', exact: true })).toBeDisabled();
    await expect(page.locator('.signin-spinner')).toBeVisible();
    expect(await page.locator('.signin-spinner').evaluate(el => getComputedStyle(el, '::before').animationName)).not.toBe('none');
    const loadingButton = await page.locator('.login-submit').boundingBox();
    const loadingFooter = await page.locator('.login-note').last().boundingBox();
    const loadingContent = await page.locator('.signin-button-content').boundingBox();
    expect(Math.abs((loadingContent.x + loadingContent.width / 2) - (loadingButton.x + loadingButton.width / 2))).toBeLessThan(1);
    for (const dimension of ['x', 'y', 'width', 'height']) {
        expect(Math.abs(idleButton[dimension] - loadingButton[dimension])).toBeLessThan(1);
    }
    expect(Math.abs(idleFooter.y - loadingFooter.y)).toBeLessThan(1);
    expect(await page.locator('.signin-status').evaluate(el => Boolean(el.closest('[aria-busy="true"]')))).toBe(false);
    await page.locator('form').evaluate(form => form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true })));
    await page.screenshot({ path: '.runtime/login-screenshots/loading-mobile.png' });
    for (const width of [375, 390, 768, 1024, 1440, 1920]) {
        await page.setViewportSize({ width, height: 1000 });
        for (const theme of ['dark', 'light']) {
            await page.evaluate(theme => { document.documentElement.dataset.theme = theme; }, theme);
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
            await page.locator('.login-panel').screenshot({ path: `.runtime/login-screenshots/signing-${width}-${theme}.png`, animations: 'disabled' });
        }
    }
    releaseFirst();
    await expect(page.locator('.signin-error')).toContainText('Please check your email and password.');
    await expect(page.locator('#signin-email-error')).toContainText('credentials are invalid');
    await expect(page.locator('.signin-error')).toBeFocused();
    await expect(page.getByRole('button', { name: 'Sign in', exact: true })).toBeEnabled();
    expect(posts).toBe(1);
    await page.screenshot({ path: '.runtime/login-screenshots/invalid-mobile.png' });
    checks.push('loading animation', 'stable button/footer geometry', 'announceable status', '12 loading width/theme captures', 'duplicate-submit protection', 'real invalid credentials', 'error focus', 'retry enabled');
    await page.unroute('**/login');

    for (const [status, text] of [[419, 'Your sign-in page has expired'], [429, 'Too many sign-in attempts'], [500, 'Sign-in is temporarily unavailable']]) {
        await page.route('**/login', route => route.request().method() === 'POST'
            ? route.fulfill({ status, contentType: 'application/json', body: JSON.stringify({ message: 'Simulated error' }) }) : route.continue());
        await page.getByRole('button', { name: 'Sign in', exact: true }).click();
        await expect(page.locator('.signin-error')).toContainText(text);
        await expect(page.getByRole('button', { name: 'Sign in', exact: true })).toBeEnabled();
        if (status === 419) await expect(page.getByRole('button', { name: 'Refresh sign-in page', exact: true })).toBeVisible();
        await page.unroute('**/login');
        checks.push(`HTTP ${status} feedback`);
    }
    await page.route('**/login', route => route.request().method() === 'POST' ? route.abort('internetdisconnected') : route.continue());
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await expect(page.locator('.signin-error')).toContainText('Unable to connect');
    await expect(page.getByRole('button', { name: 'Sign in', exact: true })).toBeEnabled();
    await page.unroute('**/login');
    checks.push('network failure and retry');

    await page.clock.install();
    let pendingRoute;
    await page.route('**/login', route => {
        if (route.request().method() === 'POST') pendingRoute = route;
        else return route.continue();
    });
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await expect.poll(() => Boolean(pendingRoute)).toBe(true);
    await page.clock.fastForward(21000);
    await expect(page.locator('.signin-error')).toContainText('taking longer than expected');
    await expect(page.getByRole('button', { name: 'Sign in', exact: true })).toBeEnabled();
    await pendingRoute.abort().catch(() => {});
    await page.unroute('**/login');
    await page.clock.resume();
    checks.push('timeout and retry');

    for (const width of [375, 390, 768, 1024, 1440, 1920]) {
        await page.setViewportSize({ width, height: 1000 });
        for (const theme of ['dark', 'light']) {
            await page.evaluate(theme => { document.documentElement.dataset.theme = theme; }, theme);
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
            await expect(page.locator('.signin-error')).toBeVisible();
        }
    }
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.route('**/login', async route => {
        if (route.request().method() !== 'POST') return route.continue();
        await new Promise(resolve => setTimeout(resolve, 600));
        await route.continue();
    });
    await fill();
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await expect(page.locator('.signin-spinner')).toBeVisible();
    expect(await page.locator('.signin-spinner').evaluate(el => getComputedStyle(el).animationName)).toBe('none');
    expect(await page.locator('.signin-spinner').evaluate(el => getComputedStyle(el, '::before').animationName)).toBe('none');
    expect(await page.locator('.signin-ball').evaluate(el => getComputedStyle(el).animationName)).toBe('none');
    expect(await page.locator('.signin-button-sheen').evaluate(el => getComputedStyle(el).animationName)).toBe('none');
    await page.waitForURL(`${base}/`);
    await expect(page.getByRole('heading', { name: 'Session overview', exact: true })).toBeVisible();
    checks.push('six widths and both themes', 'reduced motion', 'successful sign-in after failures');
    await page.getByRole('button', { name: 'Open account menu', exact: true }).click();
    await page.getByRole('button', { name: 'Log out', exact: true }).click();
    await page.waitForURL(`${base}/login`);

    const native = await browser.newPage({ javaScriptEnabled: false });
    await native.goto(`${base}/login`);
    await native.getByLabel('Email address', { exact: true }).fill(credentials.email);
    await native.getByLabel('Password', { exact: true }).fill(credentials.password);
    await native.getByRole('button', { name: 'Sign in', exact: true }).click();
    await native.waitForURL(`${base}/`);
    checks.push('native form works without JavaScript');
    await native.close();
    if (errors.length) throw new Error(errors.join('; '));
    await fs.writeFile('.runtime/login-browser-report.json', JSON.stringify({ passed: true, checks, browserErrors: errors }, null, 2));
    console.log(JSON.stringify({ passed: true, checks: checks.length, browserErrors: 0 }));
} finally { await browser.close(); }
