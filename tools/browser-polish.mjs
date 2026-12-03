import { chromium, expect } from '@playwright/test';
import fs from 'node:fs/promises';

// Local isolated fixtures only. No production credentials or URLs are accepted.
const base = 'http://127.0.0.1:8765';
const credentials = JSON.parse(await fs.readFile('.runtime/browser-credentials.json', 'utf8'));
await fs.mkdir('.runtime/polish-screenshots', { recursive: true });
const browser = await chromium.launch({ channel: 'chrome', headless: true });
const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
const errors = [];
page.on('pageerror', error => errors.push(error.message));
const checks = [];
try {
    await page.goto(`${base}/login`);
    await page.getByLabel('Email address').fill(credentials.email);
    await page.getByLabel('Password', { exact: true }).fill(credentials.password);
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await page.waitForURL(`${base}/`);
    for (const width of [375, 390, 768, 1024, 1440, 1920]) {
        await page.setViewportSize({ width, height: 1000 });
        for (const theme of ['dark', 'light']) {
            await page.evaluate(theme => { localStorage.setItem('pickle-theme', theme); }, theme);
            for (const route of ['/', '/players', '/sessions/create']) {
                const response = await page.goto(base + route);
                await page.locator('h1').waitFor();
                await page.evaluate(() => document.fonts.ready);
                await expect(page.locator('i[data-lucide]')).toHaveCount(0);
                const metrics = await page.evaluate(() => {
                    const alignedRows = selector => {
                        const rows = new Map();
                        for (const el of document.querySelectorAll(selector)) {
                            const r = el.getBoundingClientRect();
                            const key = Math.round(r.top);
                            rows.set(key, [...(rows.get(key) || []), r.height]);
                        }
                        return [...rows.values()].every(heights => Math.max(...heights) - Math.min(...heights) < 2);
                    };
                    const buttons = [...document.querySelectorAll('.button')].filter(b => b.querySelector('svg') && b.getBoundingClientRect().width);
                    return {
                        overflow: document.documentElement.scrollWidth > innerWidth + 1,
                        brokenImages: [...document.images].filter(i => !i.complete || !i.naturalWidth).length,
                        minIconGap: Math.min(...buttons.map(b => parseFloat(getComputedStyle(b).columnGap))),
                        alignedPlayers: alignedRows('.player-card'), alignedCourts: alignedRows('.court-card'),
                        avatarAboveNav: document.querySelector('.sidebar-account').getBoundingClientRect().top < document.querySelector('.sidebar nav').getBoundingClientRect().top,
                    };
                });
                if (response.status() !== 200 || metrics.overflow || metrics.brokenImages || metrics.minIconGap < 8 || !metrics.alignedPlayers || !metrics.alignedCourts || (width >= 1024 && !metrics.avatarAboveNav)) throw new Error(JSON.stringify({ route, width, theme, metrics }));
                const slug = route === '/' ? 'dashboard' : route.slice(1).replaceAll('/', '-');
                await page.screenshot({ path: `.runtime/polish-screenshots/${slug}-${width}-${theme}.png`, fullPage: true });
                checks.push({ route, width, theme, ...metrics });
            }
        }
    }
    await page.setViewportSize({ width: 1440, height: 1000 });
    await page.goto(base);
    await page.evaluate(() => window.polishNavigationMarker = 'retained');
    for (const label of ['Players', 'Statistics', 'Dashboard', 'Statistics']) {
        await page.locator('.sidebar nav').getByRole('link', { name: label, exact: true }).click();
        await page.waitForURL(base + ({ Players: '/players', Statistics: '/statistics', Dashboard: '/' }[label]));
        await expect(page.locator('h1')).toBeVisible();
        await expect(page.locator('i[data-lucide]')).toHaveCount(0);
        if (await page.evaluate(() => window.polishNavigationMarker) !== 'retained') throw new Error('Navigation performed a full document reload');
        if (label === 'Statistics') {
            await expect.poll(() => page.evaluate(() => [...document.querySelectorAll('canvas')].every(c => c.width > 0 && c.getContext('2d').getImageData(0, 0, c.width, c.height).data.some(v => v > 0)))).toBe(true);
        }
    }
    if (errors.length) throw new Error(errors.join('; '));
    await fs.writeFile('.runtime/polish-browser-report.json', JSON.stringify({ passed: true, pages: checks.length, checks, navigation: true, errors }, null, 2));
    console.log(JSON.stringify({ passed: true, pages: checks.length, navigation: true, browserErrors: 0 }));
} finally { await browser.close(); }
