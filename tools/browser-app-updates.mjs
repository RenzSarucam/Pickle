import { chromium, expect } from '@playwright/test';
import fs from 'node:fs/promises';

// Existing isolated QA only. Deployment changes are intercepted test responses,
// never edits to the real build artifact or a production release.
const base = 'http://127.0.0.1:8766';
const credentials = JSON.parse(await fs.readFile('.runtime/browser-credentials.json', 'utf8'));
const browser = await chromium.launch({ channel: 'chrome' });
const context = await browser.newContext();
const page = await context.newPage();
await page.clock.install();
const errors = [];
await page.addInitScript(() => {
    window.qaUpdateRequests = [];
    document.addEventListener('livewire:init', () => {
        Livewire.interceptMessage(({ onSend, onFinish }) => {
            const entry = { calls: [], sends: 0, finished: false };
            onSend(({ payload }) => {
                entry.calls = payload.calls.map(call => call.method);
                if (!entry.sends++) window.qaUpdateRequests.push(entry);
            });
            onFinish(() => { entry.finished = true; });
        });
    });
});
page.on('pageerror', error => errors.push(error.message));
await fs.mkdir('.runtime/app-updates', { recursive: true });
try {
    await page.goto(base + '/login');
    await page.getByLabel('Email address').fill(credentials.email);
    await page.getByLabel('Password', { exact: true }).fill(credentials.password);
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await page.waitForURL(base + '/');
    await page.goto(base + '/settings');
    await expect(page.locator('#page-loader')).toBeHidden();
    const initial = await page.locator('meta[name="pickle-release"]').getAttribute('content');
    expect(initial).toMatch(/^[a-f0-9]{32}$/);
    let serverVersion = initial;
    let htmlVersion = initial;
    let responseMode = 'valid';
    await page.waitForTimeout(200);
    await context.route('**/app/release', route => route.fulfill({ status: responseMode === 'error' ? 503 : 200,
        contentType: 'application/json', body: responseMode === 'malformed' ? 'broken json' : JSON.stringify({ version: serverVersion }) }));
    await context.route('**/settings', async route => {
        const response = await route.fetch();
        let body = (await response.text()).replace(/(<meta name="pickle-release" content=")[^"]*(")/, `$1${htmlVersion}$2`);
        if (htmlVersion !== initial && !route.request().headers()['x-livewire-navigate']) {
            body = body.replace('</main>', '<p id="qa-new-feature">QA simulated newly deployed feature</p></main>');
        }
        await route.fulfill({ response, body });
    });
    const check = async tab => {
        const response = tab.waitForResponse(item => item.url().endsWith('/app/release'));
        await tab.bringToFront();
        await tab.evaluate(() => window.dispatchEvent(new Event('focus')));
        await (await response).finished();
        await tab.waitForTimeout(100);
    };
    const matching = page.waitForResponse(response => response.url().endsWith('/app/release'));
    await page.evaluate(() => window.dispatchEvent(new Event('focus')));
    await (await matching).finished();
    await page.waitForTimeout(100);
    await expect(page.locator('#app-update-banner')).toBeHidden();
    responseMode = 'malformed';
    await check(page);
    await expect(page.locator('#app-update-banner')).toBeHidden();
    responseMode = 'error';
    await check(page);
    await expect(page.locator('#app-update-banner')).toBeHidden();
    responseMode = 'valid';

    const other = await context.newPage();
    await other.goto(base + '/settings');
    await expect(other.locator('#page-loader')).toBeHidden();
    await other.waitForTimeout(200);
    serverVersion = initial === 'b'.repeat(32) ? 'c'.repeat(32) : 'b'.repeat(32);
    await check(other);
    await expect(other.locator('#app-update-banner')).toBeVisible();
    await check(page);
    await expect(page.locator('#app-update-banner')).toBeVisible();
    await page.getByRole('button', { name: 'Later', exact: true }).click();
    await expect(page.locator('#app-update-banner')).toBeHidden();
    await expect(other.locator('#app-update-banner')).toBeHidden();
    const remaining = await page.evaluate(version => Number(localStorage.getItem(`pickle-update-snooze:${version}`)) - Date.now(), initial);
    expect(remaining).toBeGreaterThan(1199000);
    expect(remaining).toBeLessThanOrEqual(1200000);
    await other.close();
    await page.locator('.sidebar a[href="/players"]').click();
    await page.waitForURL(base + '/players');
    await expect(page.locator('#page-loader')).toBeHidden();
    await page.locator('.sidebar a[href="/settings"]').click();
    await page.waitForURL(base + '/settings');
    await expect(page.locator('#page-loader')).toBeHidden();
    await expect(page.locator('#app-update-banner')).toHaveCount(1);
    await expect(page.locator('#app-update-banner')).toBeHidden();
    await page.evaluate(() => { window.qaOldDocument = true; });
    await page.clock.fastForward(19 * 60 * 1000);
    await expect(page.locator('#app-update-banner')).toBeHidden();
    await page.clock.fastForward(61000);
    await expect(page.locator('#app-update-banner')).toBeVisible();
    expect(await page.evaluate(() => window.qaOldDocument)).toBe(true);
    await page.getByRole('button', { name: 'Later', exact: true }).click();
    await page.clock.fastForward(19 * 60 * 1000);
    await expect(page.locator('#app-update-banner')).toBeHidden();
    await page.clock.fastForward(61000);
    await expect(page.locator('#app-update-banner')).toBeVisible();
    console.log('PASS: real release detection, invalid/error responses, cross-tab Later, Livewire persistence, two 20-minute reminders, no automatic reload.');

    let combinations = 0;
    for (const width of (process.argv.includes('--skip-matrix') ? [] : [375, 390, 768, 1024, 1440, 1920])) {
        await page.setViewportSize({ width, height: 1000 });
        for (const theme of ['dark', 'light']) {
            await page.evaluate(theme => document.documentElement.dataset.theme = theme, theme);
            const banner = page.locator('#app-update-banner');
            await expect(banner).toBeVisible();
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
            for (const button of await banner.locator('button').all()) expect(Math.round((await button.boundingBox()).height)).toBeGreaterThanOrEqual(44);
            await banner.screenshot({ path: `.runtime/app-updates/${width}-${theme}.png` });
            combinations++;
        }
    }
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await expect(page.locator('#app-update-banner')).toHaveCSS('animation-name', 'none');
    await page.setViewportSize({ width: 1440, height: 1000 });
    await check(page);
    let releaseVerification;
    let verifyingRequest = false;
    const verificationHeld = new Promise(resolve => { releaseVerification = resolve; });
    await page.route('**/app/release', async route => {
        verifyingRequest = true;
        await verificationHeld;
        await route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ version: serverVersion }) });
    });
    await page.getByRole('button', { name: 'Update now', exact: true }).click();
    await expect.poll(() => verifyingRequest).toBe(true);
    await page.getByRole('button', { name: 'Later', exact: true }).click();
    releaseVerification();
    await page.unrouteAll({ behavior: 'wait' });
    await page.waitForTimeout(100);
    expect(await page.evaluate(() => window.qaOldDocument)).toBe(true);
    await expect(page.locator('#app-update-banner')).toBeHidden();
    await page.clock.fastForward(20 * 60 * 1000 + 1000);
    await expect(page.locator('#app-update-banner')).toBeVisible();
    await context.setOffline(true);
    await page.getByRole('button', { name: 'Update now', exact: true }).click();
    await expect(page.locator('[data-update-message]')).toContainText('offline');
    expect(await page.evaluate(() => window.qaOldDocument)).toBe(true);
    await context.setOffline(false);
    await page.waitForTimeout(200);
    await check(page);

    await page.evaluate(() => window.dispatchEvent(new CustomEvent('livewire-upload-start', { detail: { id: 'qa', property: 'photo' } })));
    await page.getByRole('button', { name: 'Update now', exact: true }).click();
    await expect(page.locator('[data-update-message]')).toContainText('finish saving or uploading');
    await page.evaluate(() => window.dispatchEvent(new CustomEvent('livewire-upload-finish', { detail: { id: 'qa', property: 'photo' } })));
    await page.evaluate(() => {
        const editor = document.createElement('fieldset');
        editor.id = 'qa-photo-pending';
        document.getElementById('main').append(editor);
        editor.dispatchEvent(new CustomEvent('photo-state', { bubbles: true, detail: { pending: true } }));
    });
    await page.getByRole('button', { name: 'Update now', exact: true }).click();
    await expect(page.locator('[data-update-message]')).toContainText('finish saving or uploading');
    await page.evaluate(() => document.getElementById('qa-photo-pending').remove());

    let releaseWrite;
    const writeHeld = new Promise(resolve => { releaseWrite = resolve; });
    let heldPost = false;
    await page.route('**/livewire-*/update', async route => { heldPost = true; await writeHeld; await route.continue(); });
    const themeBefore = await page.locator('.topbar .theme-button').evaluate(el => Alpine.$data(el).theme);
    await page.locator('.topbar .theme-button').click();
    await expect.poll(() => heldPost).toBe(true);
    await page.getByRole('button', { name: 'Update now', exact: true }).click();
    await expect(page.locator('[data-update-message]')).toContainText('finish saving or uploading');
    releaseWrite();
    await page.unrouteAll({ behavior: 'wait' });
    await page.waitForTimeout(200);
    // Keep the deployment fixtures, which live at context scope.
    if (await page.locator('html').getAttribute('data-theme') !== themeBefore) {
        const restored = page.waitForResponse(response => response.request().method() === 'POST');
        await page.locator('.topbar .theme-button').click();
        await restored;
        await page.waitForTimeout(100);
    }
    await expect.poll(() => page.evaluate(() => window.qaUpdateRequests.every(request => request.finished))).toBe(true);
    await page.evaluate(() => document.getElementById('main').insertAdjacentHTML('afterbegin', '<form id="qa-draft"><label>QA unsaved field<input value="Original"></label></form>'));
    await page.getByLabel('QA unsaved field').fill('Edited draft');
    let confirmations = 0;
    page.once('dialog', dialog => { confirmations++; dialog.dismiss(); });
    await page.getByRole('button', { name: 'Update now', exact: true }).click();
    await expect.poll(() => confirmations).toBe(1);
    await expect(page.getByLabel('QA unsaved field')).toHaveValue('Edited draft');
    expect(await page.evaluate(() => window.qaOldDocument)).toBe(true);
    htmlVersion = serverVersion;
    const refreshed = page.waitForNavigation({ waitUntil: 'domcontentloaded' });
    page.once('dialog', dialog => { confirmations++; dialog.accept(); });
    await page.getByRole('button', { name: 'Update now', exact: true }).click();
    await refreshed;
    await expect(page.locator('#page-loader')).toBeHidden();
    await expect(page.locator('#qa-new-feature')).toBeVisible();
    expect(await page.evaluate(() => window.qaOldDocument)).toBeUndefined();
    await expect(page.locator('#app-update-banner')).toBeHidden();
    expect(await page.locator('meta[name="pickle-release"]').getAttribute('content')).toBe(serverVersion);
    await page.waitForTimeout(200);
    serverVersion = serverVersion === 'd'.repeat(32) ? 'e'.repeat(32) : 'd'.repeat(32);
    await check(page);
    await expect(page.locator('#app-update-banner')).toBeVisible();
    await page.evaluate(() => {
        window.qaOriginalSetItem = Storage.prototype.setItem;
        Storage.prototype.setItem = function (key, value) {
            if (key.startsWith('pickle-update-snooze:')) throw new DOMException('QA storage quota fixture', 'QuotaExceededError');
            return window.qaOriginalSetItem.call(this, key, value);
        };
    });
    await page.getByRole('button', { name: 'Later', exact: true }).click();
    await expect(page.locator('#app-update-banner')).toBeHidden();
    await page.clock.fastForward(19 * 60 * 1000);
    await expect(page.locator('#app-update-banner')).toBeHidden();
    await page.clock.fastForward(61000);
    await expect(page.locator('#app-update-banner')).toBeVisible();
    await page.evaluate(() => { Storage.prototype.setItem = window.qaOriginalSetItem; });
    expect(errors).toEqual([]);
    await fs.writeFile('.runtime/app-updates/report.json', JSON.stringify({ realReload: true, reminderMinutes: 20, themeWidthCombinations: combinations, errors }, null, 2));
    console.log(`PASS: ${combinations} width/theme layouts, reduced motion, offline protection, pending write/upload guard, unsaved cancel/confirm, real full reload to the new release/feature, storage-quota reminder fallback; no JavaScript errors.`);
} catch (error) {
    console.error('Update check failed:', error.message.split('\n').slice(0, 7).join('\n'));
    console.error('Safe diagnostics:', await page.evaluate(() => ({ path: location.pathname,
        message: document.querySelector('[data-update-message]')?.textContent,
        bannerHidden: document.getElementById('app-update-banner')?.hidden,
        oldDocument: Boolean(window.qaOldDocument),
        requests: window.qaUpdateRequests,
    })).catch(() => ({})), errors);
    process.exitCode = 1;
} finally {
    await browser.close();
}
