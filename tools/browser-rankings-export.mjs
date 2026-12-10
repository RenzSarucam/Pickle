import { chromium, expect } from '@playwright/test';
import fs from 'node:fs/promises';

// Existing isolated QA server/database only. No production URL or credentials accepted.
const base = 'http://127.0.0.1:8766';
const credentials = JSON.parse(await fs.readFile('.runtime/browser-credentials.json', 'utf8'));
await fs.mkdir('.runtime/rankings-export', { recursive: true });
const browser = await chromium.launch({ channel: 'chrome', headless: true });
const page = await browser.newPage({ viewport: { width: 390, height: 844 }, acceptDownloads: true });
const errors = [];
page.on('pageerror', error => errors.push(error.message));
await page.addInitScript(() => {
    window.rankingDrawnText = [];
    window.rankingDrawnRows = [];
    const rowCanvases = new WeakMap();
    const fill = CanvasRenderingContext2D.prototype.fillText;
    CanvasRenderingContext2D.prototype.fillText = function (text, ...args) {
        window.rankingDrawnText.push(String(text));
        if (args[0] === 98 && /^\d+$/.test(String(text))) {
            if (!rowCanvases.has(this.canvas)) {
                const rows = [];
                rowCanvases.set(this.canvas, rows);
                window.rankingDrawnRows.push(rows);
            }
            rowCanvases.get(this.canvas).push(Number(text));
        }
        return fill.call(this, text, ...args);
    };
});
const dialog = page.getByRole('dialog', { name: 'Rankings image preview', exact: true });
const openPreview = async () => {
    await page.getByRole('button', { name: 'Export PNG', exact: true }).click();
    await expect(dialog).toBeVisible({ timeout: 15000 });
    await expect(dialog.locator('img').first()).toHaveJSProperty('naturalWidth', 1200);
};

try {
    await page.goto(`${base}/login`);
    await page.getByLabel('Email address').fill(credentials.email);
    await page.getByLabel('Password', { exact: true }).fill(credentials.password);
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await page.waitForURL(`${base}/`);
    await page.goto(`${base}/leaderboard`);
    await expect(page.getByRole('button', { name: 'Export PNG', exact: true })).toBeVisible();
    const snapshot = await (await page.request.get(`${base}/reports/leaderboard/image`)).json();
    expect(snapshot.players.length).toBeGreaterThanOrEqual(20);
    await openPreview();
    const drawn = await page.evaluate(() => window.rankingDrawnText);
    for (const player of snapshot.players) expect(drawn).toContain(player.name);
    const downloadEvent = page.waitForEvent('download');
    await dialog.getByRole('button', { name: 'Download PNG', exact: true }).first().click();
    const download = await downloadEvent;
    expect(download.suggestedFilename()).toMatch(/\.png$/);
    await download.saveAs('.runtime/rankings-export/actual.png');
    const bytes = await fs.readFile('.runtime/rankings-export/actual.png');
    expect([...bytes.subarray(0, 8)]).toEqual([137, 80, 78, 71, 13, 10, 26, 10]);
    await page.keyboard.press('Escape');
    await expect(dialog).not.toBeVisible();
    await expect(page.getByRole('button', { name: 'Export PNG', exact: true })).toBeFocused();
    console.log(`PASS actual PNG: ${snapshot.players.length} players, real stats, download, Escape/focus.`);

    for (const width of (process.argv.includes('--skip-matrix') ? [] : [375, 390, 768, 1024, 1440, 1920])) {
        await page.setViewportSize({ width, height: 1000 });
        for (const theme of ['dark', 'light']) {
            if (await page.locator('html').getAttribute('data-theme') !== theme) {
                const saved = page.waitForResponse(r => r.request().postData()?.includes('saveTheme'));
                await page.locator('.theme-button').click();
                expect((await saved).ok()).toBe(true);
            }
            await openPreview();
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
            expect(await dialog.evaluate(el => el.scrollWidth <= el.clientWidth + 1)).toBe(true);
            await page.screenshot({ path: `.runtime/rankings-export/${width}-${theme}.png` });
            await page.keyboard.press('Escape');
            await page.screenshot({ path: `.runtime/rankings-export/controls-${width}-${theme}.png` });
            console.log(`PASS ${width}px ${theme}: export controls and image preview.`);
        }
    }

    await page.getByRole('combobox', { name: /Period/ }).selectOption('custom');
    await page.getByLabel('From', { exact: true }).fill('2020-01-01');
    await page.getByLabel('Through', { exact: true }).fill('2020-01-02');
    const exportControl = page.getByRole('button', { name: 'Export PNG', exact: true });
    await expect(exportControl).toHaveAttribute('data-url', /period=custom.*from=2020-01-01.*to=2020-01-02/);
    await exportControl.click();
    await expect(page.getByRole('alert').filter({ hasText: 'No completed games' })).toBeVisible();
    await expect(dialog).not.toBeVisible();
    await expect(exportControl).toBeEnabled();
    const allTimeUpdated = page.waitForResponse(response => response.request().method() === 'POST'
        && response.request().postData()?.includes('"all_time"'));
    await page.getByRole('combobox', { name: /Period/ }).selectOption('all_time');
    expect((await allTimeUpdated).ok()).toBe(true);
    await expect(exportControl).toHaveAttribute('data-url', /period=all_time/);
    console.log('PASS selected custom-date filter reaches the image export and handles empty results.');

    // Layout/error cases use labelled browser fixtures, without inserting database records.
    let fixture = { ...snapshot, period: 'QA layout fixture', players: snapshot.players.slice(0, 20) };
    let denyDownload = false;
    await page.route('**/reports/leaderboard/image*', route => {
        if (route.request().method() === 'HEAD') {
            return route.fulfill({ status: denyDownload ? 403 : 200, contentType: 'application/json', body: '' });
        }
        return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(fixture) });
    });
    await openPreview();
    const twentyDownload = page.waitForEvent('download');
    await dialog.getByRole('button', { name: 'Download PNG', exact: true }).click();
    await (await twentyDownload).saveAs('.runtime/rankings-export/twenty.png');
    denyDownload = true;
    await dialog.getByRole('button', { name: 'Download PNG', exact: true }).click();
    await expect(dialog.getByRole('alert')).toContainText('access');
    await page.keyboard.press('Escape');
    denyDownload = false;

    for (const count of [1, 2, 3, 26, 27, 40, 150]) {
        fixture = { ...snapshot, period: 'QA layout fixture', players: Array.from({ length: count }, (_, i) => ({
            ...snapshot.players[i % snapshot.players.length], rank: i + 1,
            name: `QA player ${i + 1}`, scoring_tied: false,
        })) };
        if (count === 150) fixture.players[0].name = 'María 🏓 ' + 'Long surname '.repeat(10);
        await page.evaluate(() => { window.rankingDrawnText = []; window.rankingDrawnRows = []; });
        await openPreview();
        const text = await page.evaluate(() => window.rankingDrawnText);
        for (const player of fixture.players.slice(count === 150 ? 1 : 0)) expect(text).toContain(player.name);
        const drawnRows = await page.evaluate(() => window.rankingDrawnRows);
        expect(drawnRows.flat()).toEqual(Array.from({ length: Math.max(0, count - 3) }, (_, i) => i + 4));
        for (const rows of drawnRows) expect(rows.length).toBeLessThanOrEqual(23);
        if (count === 26) expect(drawnRows.map(rows => rows.length)).toEqual([23]);
        if (count === 27) expect(drawnRows.map(rows => rows.length)).toEqual([23, 1]);
        if (count === 40) expect(drawnRows.map(rows => [rows[0], rows.at(-1)])).toEqual([[4, 26], [27, 40]]);
        for (const image of await dialog.locator('img').all()) {
            await expect(image).toHaveJSProperty('naturalWidth', 1200);
            expect(await image.evaluate(el => el.naturalHeight)).toBeLessThanOrEqual(3600);
        }
        if (count === 150) expect(await dialog.locator('img').count()).toBeGreaterThan(1);
        await page.keyboard.press('Escape');
        console.log(`PASS layout fixture: ${count} players, no missing ranks or oversized images.`);
    }
    fixture = { ...snapshot, players: [] };
    await page.getByRole('button', { name: 'Export PNG', exact: true }).click();
    await expect(page.getByRole('alert').filter({ hasText: 'No completed games' })).toBeVisible();
    await expect(dialog).not.toBeVisible();
    await page.unroute('**/reports/leaderboard/image*');
    await page.route('**/reports/leaderboard/image*', route => route.abort('failed'));
    await page.getByRole('button', { name: 'Export PNG', exact: true }).click();
    await expect(page.getByRole('alert').filter({ hasText: 'try again' })).toBeVisible();
    await expect(page.getByRole('button', { name: 'Export PNG', exact: true })).toBeEnabled();
    expect(errors).toEqual([]);
    console.log('PASS empty results, denied download, and recoverable network error; no JavaScript errors.');
} catch (error) {
    console.error('Export diagnostics:', await page.locator('.rankings-export').evaluate(el => {
        const state = Alpine.$data(el);
        return { busy: state.busy, disposed: state.disposed, error: state.error, images: state.images.length,
            previewExists: Boolean(state.$refs.preview), previewOpen: state.$refs.preview?.open };
    }), errors);
    await page.screenshot({ path: '.runtime/rankings-export/failure.png' });
    throw error;
} finally {
    await browser.close();
}
