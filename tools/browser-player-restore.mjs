import { chromium, expect } from '@playwright/test';
import fs from 'node:fs/promises';

// Dedicated isolated QA server/database only; never production or normal local data.
const base = 'http://127.0.0.1:8766';
const credentials = JSON.parse(await fs.readFile('.runtime/browser-credentials.json', 'utf8'));
const output = '.runtime/player-restore';
await fs.mkdir(output, { recursive: true });
const browser = await chromium.launch({ channel: 'chrome', headless: true });
const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
const errors = [];
page.on('pageerror', error => errors.push(error.message));
let releasePending = () => {};
const matrix = [];

try {
    await page.goto(`${base}/login`);
    await page.getByLabel('Email address').fill(credentials.email);
    await page.getByLabel('Password', { exact: true }).fill(credentials.password);
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await page.waitForURL(`${base}/`);
    await page.goto(`${base}/players`);
    const name = `QA restore ${Date.now()} <Test> & Geng`;
    const nickname = 'QA preserved nickname';
    const notes = 'QA restore must keep this note.';
    await page.getByRole('button', { name: 'Register player', exact: true }).click();
    const form = page.getByRole('dialog', { name: 'Register player', exact: true });
    await form.getByLabel('Full name', { exact: true }).fill(name);
    await form.getByLabel('Nickname', { exact: false }).fill(nickname);
    await form.getByLabel('Notes', { exact: false }).fill(notes);
    await form.getByRole('button', { name: '4 star: Advanced', exact: true }).click();
    await form.getByRole('button', { name: 'Save player', exact: true }).click();
    await expect(form).not.toBeVisible();
    const search = page.getByRole('searchbox', { name: 'Find a player' });
    const status = page.getByRole('combobox', { name: 'Status', exact: true });
    await search.fill(name);
    const card = page.locator('.player-card').filter({ has: page.getByRole('heading', { name, exact: true }) });
    await expect(card).toBeVisible();
    const originalKey = await card.getAttribute('wire:key');
    const restore = card.getByRole('button', { name: `Restore ${name}`, exact: true });
    async function archive() {
        await card.getByRole('button', { name: 'Archive', exact: true }).click();
        const dialog = page.getByRole('dialog', { name: 'Archive player?', exact: true });
        await expect(dialog).toBeVisible();
        await dialog.getByRole('button', { name: 'Archive player', exact: true }).click();
        await expect(dialog).not.toBeVisible();
        await expect(card).not.toBeVisible();
        await status.selectOption('archived');
        await expect(restore).toBeVisible();
    }
    await archive();

    for (const theme of ['dark', 'light']) {
        for (const width of [375, 390, 768, 1024, 1440, 1920]) {
            await page.setViewportSize({ width, height: 900 });
            await page.evaluate(theme => document.documentElement.dataset.theme = theme, theme);
            await expect(restore).toBeVisible();
            await expect(card).toContainText('Archived');
            await expect(card.locator('svg.lucide-rotate-ccw')).toBeVisible();
            const bounds = await restore.boundingBox();
            expect(Math.round(bounds.height)).toBeGreaterThanOrEqual(44);
            expect(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth + 1)).toBe(false);
            await card.getByRole('button', { name: 'Edit', exact: true }).focus();
            await page.keyboard.press('Tab');
            await expect(restore).toBeFocused();
            expect(await restore.evaluate(el => getComputedStyle(el).outlineStyle)).not.toBe('none');
            await page.screenshot({ path: `${output}/${theme}-${width}.png` });
            await card.screenshot({ path: `${output}/card-${theme}-${width}.png` });
            await restore.press('Enter');
            await expect(card).not.toBeVisible();
            await expect(status).toBeFocused();
            await status.selectOption('active');
            await expect(card).toBeVisible();
            expect(await card.getAttribute('wire:key')).toBe(originalKey);
            await expect(card).toContainText(nickname);
            await expect(card).toContainText('Available');
            await expect(restore).toHaveCount(0);
            matrix.push({ theme, width, passed: true });
            await archive();
        }
    }

    // Pending response: native disabled state blocks repeated clicks.
    const gate = new Promise(resolve => { releasePending = resolve; });
    let restores = 0;
    const url = '**/livewire-*/update';
    await page.route(url, async route => {
        if (route.request().postData()?.includes('"method":"restore"')) {
            restores++;
            await gate;
        }
        await route.continue();
    });
    await restore.click();
    await expect(restore).toBeDisabled();
    await expect(restore).toContainText('Restoring');
    await page.screenshot({ path: `${output}/pending.png` });
    await restore.evaluate(el => { el.click(); el.click(); });
    releasePending();
    await expect(card).not.toBeVisible();
    expect(restores).toBe(1);
    await page.unroute(url);

    // Verify All updates the card in place and saved details still belong to the same id.
    await status.selectOption('active');
    await expect(card).toBeVisible();
    await archive();
    await status.selectOption('all');
    await expect(restore).toBeVisible();
    await restore.click();
    await expect(card).toContainText('Available');
    await expect(restore).toHaveCount(0);
    await expect(status).toBeFocused();
    await card.getByRole('button', { name: 'Edit', exact: true }).click();
    const edit = page.getByRole('dialog', { name: 'Edit player', exact: true });
    await expect(edit.getByLabel('Full name', { exact: true })).toHaveValue(name);
    await expect(edit.getByLabel('Nickname', { exact: false })).toHaveValue(nickname);
    await expect(edit.getByLabel('Notes', { exact: false })).toHaveValue(notes);
    await expect(edit.getByRole('button', { name: '4 star: Advanced', exact: true })).toHaveAttribute('aria-pressed', 'true');
    await edit.getByRole('button', { name: 'Close dialog', exact: true }).click();
    await page.reload();
    await search.fill(name);
    await expect(card).toBeVisible();
    expect(await card.getAttribute('wire:key')).toBe(originalKey);
    await page.locator('.sidebar a[href="/statistics"]').click();
    await page.waitForURL(`${base}/statistics`);
    await page.locator('.sidebar a[href="/players"]').click();
    await page.waitForURL(`${base}/players`);
    await search.fill(name);
    await expect(card).toBeVisible();
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await archive();

    // Failed transport must re-enable the action without reporting a successful restore.
    await page.evaluate(() => { window.qaRestoredEvents = 0; window.addEventListener('player-restored', () => window.qaRestoredEvents++); });
    await page.route(url, route => route.request().postData()?.includes('"method":"restore"') ? route.abort('failed') : route.continue());
    const failed = page.waitForEvent('requestfailed', request => request.postData()?.includes('"method":"restore"'));
    await restore.click();
    await failed;
    await expect(restore).toBeEnabled();
    await expect(card).toContainText('Archived');
    expect(await page.evaluate(() => window.qaRestoredEvents)).toBe(0);
    await page.unroute(url);
    await restore.click();
    await expect(card).not.toBeVisible();
    await status.selectOption('active');
    await expect(card).toBeVisible();
    expect(errors).toEqual([]);
    await fs.writeFile(`${output}/report.json`, JSON.stringify({ passed: true, matrix, errors, restores,
        checks: ['real archive/restore', 'same player id', 'stars/name/nickname/notes preserved', 'Archived/Active/All', '44px focus indicators', 'keyboard focus after removal', 'pending duplicate prevention', 'reload', 'Livewire navigation', 'reduced motion', 'network failure/retry'] }, null, 2));
    console.log('Restore browser passed: 12 viewport/theme combinations; real restore, focus, pending, filters, persistence, network retry.');
} catch (error) {
    releasePending();
    console.error(error);
    await page.screenshot({ path: `${output}/failure.png`, fullPage: true });
    console.error({ errors });
    throw error;
} finally { await browser.close(); }
