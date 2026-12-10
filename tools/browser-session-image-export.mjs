import { chromium, expect } from '@playwright/test';
import fs from 'node:fs/promises';

// Existing isolated QA data only; never point this at production.
const base = 'http://127.0.0.1:8766';
const credentials = JSON.parse(await fs.readFile('.runtime/browser-credentials.json', 'utf8'));
const browser = await chromium.launch({ channel: 'chrome' });
const page = await browser.newPage({ acceptDownloads: true });
const errors = [];
page.on('pageerror', error => errors.push(error.message));
await page.addInitScript(() => {
    window.sessionImageText = [];
    const original = CanvasRenderingContext2D.prototype.fillText;
    CanvasRenderingContext2D.prototype.fillText = function (text, ...args) {
        window.sessionImageText.push(String(text));
        return original.call(this, text, ...args);
    };
});
await fs.mkdir('.runtime/session-image-export', { recursive: true });
const dialog = page.getByRole('dialog', { name: 'Rankings image preview', exact: true });
try {
    await page.goto(base + '/login');
    await page.getByLabel('Email address').fill(credentials.email);
    await page.getByLabel('Password', { exact: true }).fill(credentials.password);
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await page.waitForURL(base + '/');
    await page.goto(base + '/session-history');
    await expect(page.locator('#page-loader')).toBeHidden();
    const paths = await page.locator('a[href^="/session-history/"]').evaluateAll(links => [...new Set(links.map(link => new URL(link.href).pathname))]);
    let sessionPath;
    let snapshot;
    for (const path of paths) {
        const id = path.split('/').at(-1);
        const response = await page.request.get(`${base}/reports/sessions/${id}/image`);
        expect(response.ok()).toBe(true);
        const candidate = await response.json();
        if (candidate.players.length > 3) { sessionPath = path; snapshot = candidate; break; }
    }
    if (!sessionPath) throw new Error('Existing QA session with completed standings required; no data was created.');
    await page.goto(base + sessionPath);
    await expect(page.locator('#page-loader')).toBeHidden();
    const sessionName = await page.locator('h1').innerText();
    expect(snapshot.period).toContain(sessionName);
    const open = async () => {
        await page.getByRole('button', { name: 'Export PNG', exact: true }).click();
        await expect(dialog).toBeVisible();
        await expect(dialog.locator('img').first()).toHaveJSProperty('naturalWidth', 1200);
        await expect(dialog).toContainText(sessionName);
    };
    await open();
    const drawn = await page.evaluate(() => window.sessionImageText);
    expect(drawn).toContain('SESSION STANDINGS');
    expect(drawn).toContain(`${snapshot.players[0].win_points} win points · ${snapshot.players[0].loss_points} loss points`);
    const normalized = drawn.join('').replace(/\s/g, '');
    for (const player of snapshot.players) expect(normalized).toContain(player.name.replace(/\s/g, ''));
    const downloaded = page.waitForEvent('download');
    await dialog.getByRole('button', { name: 'Download PNG', exact: true }).first().click();
    const download = await downloaded;
    expect(download.suggestedFilename()).toBe(snapshot.filename + '.png');
    await download.saveAs('.runtime/session-image-export/actual.png');
    const png = await fs.readFile('.runtime/session-image-export/actual.png');
    expect([...png.subarray(0, 8)]).toEqual([137, 80, 78, 71, 13, 10, 26, 10]);
    await page.keyboard.press('Escape');
    await expect(page.getByRole('button', { name: 'Export PNG', exact: true })).toBeFocused();
    let combinations = 0;
    for (const width of [375, 390, 768, 1024, 1440, 1920]) {
        await page.setViewportSize({ width, height: 1000 });
        for (const theme of ['dark', 'light']) {
            await page.evaluate(theme => document.documentElement.dataset.theme = theme, theme);
            await page.locator('.page-heading').screenshot({ path: `.runtime/session-image-export/controls-${width}-${theme}.png` });
            await open();
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
            expect(await dialog.evaluate(el => el.scrollWidth <= el.clientWidth + 1)).toBe(true);
            await page.screenshot({ path: `.runtime/session-image-export/preview-${width}-${theme}.png` });
            await page.keyboard.press('Escape');
            combinations++;
        }
    }
    const endpoint = `${base}/reports/sessions/${sessionPath.split('/').at(-1)}/image`;
    await page.route(endpoint, route => route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ ...snapshot, players: [] }) }));
    await page.getByRole('button', { name: 'Export PNG', exact: true }).click();
    await expect(page.locator('.rankings-export > .error')).toContainText('No completed games');
    await page.unroute(endpoint);
    await open();
    await page.route(endpoint, route => route.request().method() === 'HEAD'
        ? route.fulfill({ status: 403, body: '' }) : route.continue());
    await dialog.getByRole('button', { name: 'Download PNG', exact: true }).first().click();
    await expect(dialog.locator('.error')).toContainText('Your access has changed');
    await page.unroute(endpoint);
    expect(errors).toEqual([]);
    await fs.writeFile('.runtime/session-image-export/report.json', JSON.stringify({ sessionPath, players: snapshot.players.length, combinations, errors }, null, 2));
    console.log(`PASS: real session PNG (${snapshot.players.length} players), session metadata/name, crown poster, fresh download denial, empty-state recovery, Escape/focus, ${combinations} width/theme combinations; no JavaScript errors.`);
} catch (error) {
    console.error('Session PNG check failed:', error.message.split('\n').slice(0, 6).join('\n'));
    process.exitCode = 1;
} finally {
    await browser.close();
}
