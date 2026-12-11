import { chromium, expect } from '@playwright/test';
import fs from 'node:fs/promises';

// Explicitly isolated local QA server; never run against normal data or production.
const base = 'http://127.0.0.1:8766';
const credentials = JSON.parse(await fs.readFile('.runtime/browser-credentials.json', 'utf8'));
const output = '.runtime/player-archive';
await fs.mkdir(output, { recursive: true });
const browser = await chromium.launch({ channel: 'chrome', headless: true });
const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
const errors = [];
const nativeDialogs = [];
page.on('pageerror', error => errors.push(error.message));
page.on('dialog', async dialog => { nativeDialogs.push(dialog.type()); await dialog.dismiss(); });
const dialog = page.getByRole('dialog', { name: 'Archive player?', exact: true });
const cancel = dialog.getByRole('button', { name: 'Cancel', exact: true });
const submit = dialog.getByRole('button', { name: 'Archive player', exact: true });
const matrix = [];
const updateUrl = '**/livewire-*/update';
let name;
let card;
let releasePending = () => {};

try {
    await page.goto(`${base}/login`);
    await page.getByLabel('Email address').fill(credentials.email);
    await page.getByLabel('Password', { exact: true }).fill(credentials.password);
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await page.waitForURL(`${base}/`);
    await page.goto(`${base}/players`);
    // This creates one explicitly labelled QA-only player using the real registration flow.
    name = `QA archive dialog ${Date.now()} <Test> & ${'Long player name '.repeat(6)}`.slice(0, 145).trim();
    await page.getByRole('button', { name: 'Register player', exact: true }).click();
    const form = page.getByRole('dialog', { name: 'Register player', exact: true });
    await form.getByLabel('Full name', { exact: true }).fill(name);
    await form.getByRole('button', { name: 'Save player', exact: true }).click();
    await expect(form).not.toBeVisible();
    await page.getByRole('searchbox', { name: 'Find a player' }).fill(name);
    card = page.locator('.player-card').filter({ has: page.getByRole('heading', { name, exact: true }) });
    await expect(card).toBeVisible();
    const trigger = card.getByRole('button', { name: 'Archive', exact: true });

    for (const theme of ['dark', 'light']) {
        for (const width of [375, 390, 768, 1024, 1440, 1920]) {
            await page.setViewportSize({ width, height: 900 });
            await page.evaluate(theme => document.documentElement.dataset.theme = theme, theme);
            await trigger.click();
            await expect(dialog).toBeVisible();
            await expect(cancel).toBeFocused();
            await expect(dialog).toContainText(name);
            await expect(dialog).toContainText('Game history and statistics will be preserved.');
            expect(await dialog.evaluate(el => el.scrollWidth > el.clientWidth + 1)).toBe(false);
            const box = await dialog.boundingBox();
            expect(box.x).toBeGreaterThanOrEqual(15);
            expect(box.x + box.width).toBeLessThanOrEqual(width - 15);
            for (const button of await dialog.getByRole('button').all()) {
                expect(Math.round((await button.boundingBox()).height)).toBeGreaterThanOrEqual(44);
            }
            for (let tab = 0; tab < 5; tab++) {
                await page.keyboard.press('Tab');
                expect(await dialog.evaluate(el => el.contains(document.activeElement))).toBe(true);
            }
            await page.screenshot({ path: `${output}/${theme}-${width}.png` });
            await page.keyboard.press('Escape');
            await expect(dialog).not.toBeVisible();
            await expect(trigger).toBeFocused();
            await expect(card).toBeVisible();
            matrix.push({ theme, width, passed: true });
        }
    }

    await trigger.click();
    await expect(dialog).toBeVisible();
    await cancel.click();
    await expect(dialog).not.toBeVisible();
    await expect(trigger).toBeFocused();
    await trigger.click();
    await expect(dialog).toBeVisible();
    await dialog.getByRole('button', { name: 'Close archive dialog' }).click();
    await expect(dialog).not.toBeVisible();

    // Use actual Livewire navigation and then reopen the same selected player's dialog.
    await page.locator('.sidebar a[href="/statistics"]').click();
    await page.waitForURL(`${base}/statistics`);
    await page.locator('.sidebar a[href="/players"]').click();
    await page.waitForURL(`${base}/players`);
    await page.getByRole('searchbox', { name: 'Find a player' }).fill(name);
    await expect(card).toBeVisible();

    await page.emulateMedia({ reducedMotion: 'reduce' });
    await trigger.click();
    await expect(dialog).toBeVisible();
    expect(await dialog.evaluate(el => getComputedStyle(el).animationName)).toBe('none');
    await page.context().setOffline(true);
    await submit.click();
    await expect(dialog.getByRole('alert')).toContainText('offline');
    await expect(submit).toBeEnabled();
    await page.context().setOffline(false);
    await cancel.click();

    // Labelled HTTP failures exercise the real UI recovery without changing permissions/data.
    for (const status of [403, 500]) {
        await trigger.click();
        await expect(dialog).toBeVisible();
        await page.route(updateUrl, route => route.fulfill({ status, body: 'QA archive failure' }));
        await submit.click();
        await expect(dialog.getByRole('alert')).toContainText(status === 403 ? 'access has changed' : 'Could not confirm');
        await expect(submit).toBeEnabled();
        await expect(cancel).toBeEnabled();
        await page.unroute(updateUrl);
        await page.screenshot({ path: `${output}/error-${status}.png` });
        await cancel.click();
        await expect(dialog).not.toBeVisible();
    }

    await trigger.click();
    await expect(dialog).toBeVisible();
    await page.route(updateUrl, route => route.abort('failed'));
    await submit.click();
    await expect(dialog.getByRole('alert')).toContainText('Could not confirm');
    await expect(submit).toBeEnabled();
    await page.unroute(updateUrl);
    await cancel.click();
    console.log('Matrix, navigation, offline, and HTTP/network recovery checked.');

    await trigger.click();
    await expect(dialog).toBeVisible();
    let release;
    const gate = new Promise(resolve => { release = resolve; releasePending = resolve; });
    let confirmations = 0;
    await page.route(updateUrl, async route => {
        if (route.request().postData()?.includes('confirmArchive')) {
            confirmations++;
            await gate;
        }
        await route.continue();
    });
    await submit.click();
    console.log('Pending archive submitted.');
    await expect(dialog.getByRole('button', { name: 'Archiving…', exact: true })).toBeDisabled();
    await expect(cancel).toBeDisabled();
    await page.keyboard.press('Escape');
    await expect(dialog).toBeVisible();
    // Repeated form submits also pass through the pending guard.
    await dialog.locator('form').evaluate(form => {
        form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    });
    release();
    await expect(dialog).not.toBeVisible();
    await expect(card).not.toBeVisible();
    await expect(page.getByRole('searchbox', { name: 'Find a player' })).toBeFocused();
    expect(confirmations).toBe(1);
    await page.unroute(updateUrl);
    await page.getByRole('combobox', { name: 'Status', exact: true }).selectOption('archived');
    await expect(card).toBeVisible();
    await expect(card).toContainText('Archived');
    await page.reload();
    await page.getByRole('combobox', { name: 'Status', exact: true }).selectOption('archived');
    await page.getByRole('searchbox', { name: 'Find a player' }).fill(name);
    await expect(card).toBeVisible();
    expect(nativeDialogs).toEqual([]);
    expect(errors).toEqual([]);
    await fs.writeFile(`${output}/report.json`, JSON.stringify({ passed: true, matrix, confirmations, errors, nativeDialogs,
        checks: ['long escaped name', 'Cancel', 'Escape', 'close', 'focus trap/return', 'Livewire navigation away/back', 'reduced motion', 'offline', '403/500/network recovery', 'pending dismissal/duplicate guard', 'real archive persisted after reload'] }, null, 2));
    console.log('Archive browser passed: 12 viewport/theme combinations, keyboard/recovery/pending checks, real isolated archive.');
} catch (error) {
    releasePending();
    console.error(error);
    await page.screenshot({ path: `${output}/failure.png`, fullPage: true });
    console.error({ errors, nativeDialogs });
    throw error;
} finally { await browser.close(); }
