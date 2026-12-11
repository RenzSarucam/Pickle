import { chromium, expect } from '@playwright/test';
import fs from 'node:fs/promises';

// Read-only on isolated QA. Status samples live in a separate blank test document.
const base = 'http://127.0.0.1:8766';
const output = '.runtime/player-status';
await fs.mkdir(output, { recursive: true });
const credentials = JSON.parse(await fs.readFile('.runtime/browser-credentials.json', 'utf8'));
const browser = await chromium.launch({ channel: 'chrome', headless: true });
const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
const errors = [];
page.on('pageerror', error => errors.push(error.message));
const matrix = [];
try {
    await page.goto(`${base}/login`);
    await page.getByLabel('Email address').fill(credentials.email);
    await page.getByLabel('Password', { exact: true }).fill(credentials.password);
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await page.waitForURL(`${base}/`);
    await page.goto(`${base}/players`);
    await expect(page.locator('#qa-status-preview')).toHaveCount(0);
    await expect(page.getByText('QA status previews (browser only)', { exact: true })).toHaveCount(0);
    const available = page.locator('.player-card .badge').filter({ hasText: /^Available$/ }).first();
    await expect(available).toBeVisible();
    await expect(available).toHaveClass(/\bavailable\b/);
    await expect(available).toHaveClass(/\bplayer-status\b/);
    await page.getByRole('combobox', { name: 'Status', exact: true }).selectOption('archived');
    const archived = page.locator('.player-card .badge').filter({ hasText: /^Archived$/ }).first();
    await expect(archived).toBeVisible();
    await expect(archived).toHaveClass(/\barchived\b/);
    await page.getByRole('combobox', { name: 'Status', exact: true }).selectOption('active');
    await expect(available).toBeVisible();
    const preview = await browser.newPage();
    const stylesheet = await page.locator('link[data-pickle-styles]').getAttribute('href');
    await preview.setContent('<!doctype html><html><head></head><body></body></html>');
    await preview.addStyleTag({ url: new URL(stylesheet, base).href });
    await preview.evaluate(() => {
        const preview = document.createElement('section');
        preview.id = 'qa-status-preview';
        preview.className = 'player-card';
        preview.setAttribute('aria-label', 'Browser-only status previews; no attendance records created');
        preview.style.cssText = 'margin-bottom:24px;display:flex;flex-direction:row;gap:12px;flex-wrap:wrap;align-items:center';
        const label = document.createElement('p');
        label.textContent = 'QA status previews (browser only)';
        label.style.cssText = 'width:100%;color:var(--muted);font-size:12px';
        preview.append(label);
        for (const [status, text] of [['available','Available'],['waiting','Waiting'],['assigned','Assigned'],['playing','Playing'],['resting','Resting'],['checked_out','Checked out'],['archived','Archived']]) {
            const badge = document.createElement('span');
            badge.className = `badge player-status ${status}`;
            badge.textContent = text;
            badge.dataset.qaStatus = status;
            preview.append(badge);
        }
        document.body.append(preview);
    });
    for (const theme of ['dark', 'light']) {
        for (const width of [375, 390, 768, 1024, 1440, 1920]) {
            await page.setViewportSize({ width, height: 900 });
            await page.evaluate(theme => document.documentElement.dataset.theme = theme, theme);
            await preview.setViewportSize({ width, height: 900 });
            await preview.evaluate(theme => document.documentElement.dataset.theme = theme, theme);
            const states = await preview.locator('[data-qa-status]').evaluateAll(elements => {
                const canvas = document.createElement('canvas');
                canvas.width = canvas.height = 1;
                const context = canvas.getContext('2d');
                const rgb = color => { context.clearRect(0,0,1,1); context.fillStyle = color; context.fillRect(0,0,1,1); return [...context.getImageData(0,0,1,1).data]; };
                const luminance = values => values.slice(0,3).map(x => { x /= 255; return x <= .04045 ? x / 12.92 : ((x + .055) / 1.055) ** 2.4; }).reduce((sum,x,i) => sum + x * [.2126,.7152,.0722][i], 0);
                return elements.map(el => {
                    const css = getComputedStyle(el);
                    const fg = rgb(css.color); const bg = rgb(css.backgroundColor);
                    const a = luminance(fg), b = luminance(bg);
                    return { status: el.dataset.qaStatus, fg, bg, contrast: (Math.max(a,b)+.05)/(Math.min(a,b)+.05), dot: getComputedStyle(el, '::before').content, overflow: el.scrollWidth > el.clientWidth + 1 };
                });
            });
            for (const state of states) {
                expect(state.contrast, `${theme}/${state.status} text contrast`).toBeGreaterThanOrEqual(4.5);
                expect(state.bg[3]).toBe(255);
                expect(state.dot).not.toBe('none');
                expect(state.overflow).toBe(false);
            }
            const ready = states.find(state => state.status === 'available');
            expect(ready.fg[1]).toBeGreaterThan(ready.fg[0]);
            expect(ready.fg[1]).toBeGreaterThan(ready.fg[2]);
            expect(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth + 1)).toBe(false);
            await page.screenshot({ path: `${output}/${theme}-${width}.png` });
            await preview.locator('#qa-status-preview').screenshot({ path: `${output}/palette-${theme}-${width}.png` });
            await page.locator('.players-grid .player-card').first().screenshot({ path: `${output}/actual-card-${theme}-${width}.png` });
            matrix.push({ theme, width, states });
        }
    }
    await page.emulateMedia({ reducedMotion: 'reduce' });
    expect(await available.evaluate(el => getComputedStyle(el).animationName)).toBe('none');
    await preview.close();
    await page.reload();
    await expect(page.locator('#page-loader')).toBeHidden();
    await expect(page.locator('#qa-status-preview')).toHaveCount(0);
    await expect(page.getByText('QA status previews (browser only)', { exact: true })).toHaveCount(0);
    await page.screenshot({ path: `${output}/clean-players-after-refresh.png` });
    expect(errors).toEqual([]);
    await fs.writeFile(`${output}/report.json`, JSON.stringify({ passed: true, matrix, errors }, null, 2));
    console.log('Player status browser passed: 12 width/theme cases, >=4.5 contrast in separate test document; real Players page has no QA panel before/after refresh.');
} finally { await browser.close(); }
