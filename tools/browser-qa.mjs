import { chromium } from '@playwright/test';
import fs from 'node:fs/promises';
const root = new URL('../', import.meta.url);
const credentials = JSON.parse(await fs.readFile(new URL('.runtime/browser-credentials.json', root), 'utf8'));
const out = new URL('.runtime/screenshots/', root);
await fs.mkdir(out, { recursive: true });
const browser = await chromium.launch({ channel: 'chrome', headless: true });
const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
const errors = [];
page.on('pageerror', error => errors.push(error.message));
page.on('console', message => { if (message.type() === 'error') errors.push(message.text()); });
const report = [];
try {
    await page.goto('http://127.0.0.1:8765/login');
    await page.getByLabel('Email address').fill(credentials.email);
    await page.getByLabel('Password', { exact: true }).fill(credentials.password);
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await page.waitForURL('http://127.0.0.1:8765/');
    await page.waitForFunction(() => document.querySelector('.countdown')?.textContent.includes(':'));
    for (const width of [375, 390, 768, 1024, 1440, 1920]) {
        await page.setViewportSize({ width, height: 1000 });
        for (const theme of ['dark', 'light']) {
            await page.evaluate(theme => { document.documentElement.dataset.theme = theme; localStorage.setItem('pickle-theme', theme); }, theme);
            for (const route of ['/', '/players', '/leaderboard', '/statistics', '/players/1', '/game-history', '/session-history', '/session-history/3', '/settings', '/sessions/create', '/waiting-queue']) {
                const response = await page.goto(`http://127.0.0.1:8765${route}`);
                await page.locator('h1').waitFor();
                await page.evaluate(() => document.fonts.ready);
                const metrics = await page.evaluate(() => ({ overflow: document.documentElement.scrollWidth > innerWidth + 1, brokenImages: [...document.images].filter(i => !i.complete || !i.naturalWidth).length, title: document.title, icons: document.querySelectorAll('svg.lucide').length, charts: document.querySelectorAll('canvas').length }));
                if (metrics.overflow || response.status() !== 200 || metrics.brokenImages) throw new Error(`${route} ${width} ${theme}: ${JSON.stringify(metrics)} HTTP ${response.status()}`);
                const slug = route === '/' ? 'dashboard' : route.replaceAll('/', '-').slice(1);
                await page.screenshot({ path: new URL(`${slug}-${theme}-${width}.png`, out).pathname.replace(/^\/([A-Z]:)/, '$1'), fullPage: true });
                report.push({ route, theme, width, ...metrics });
            }
        }
    }
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('http://127.0.0.1:8765/players');
    await page.getByRole('button', { name: 'Register player', exact: true }).click();
    await page.getByRole('dialog', { name: 'Register player', exact: true }).waitFor({ state: 'visible' });
    await page.screenshot({ path: new URL('register-dialog-mobile.png', out).pathname.replace(/^\/([A-Z]:)/, '$1'), fullPage: true });
    await page.keyboard.press('Escape');
    await page.getByRole('button', { name: 'More', exact: true }).click();
    await page.getByRole('dialog', { name: 'More navigation', exact: true }).waitFor({ state: 'visible' });
    await page.screenshot({ path: new URL('mobile-more.png', out).pathname.replace(/^\/([A-Z]:)/, '$1'), fullPage: true });
    await page.keyboard.press('Escape');
    if (errors.length) throw new Error(`Browser errors: ${[...new Set(errors)].join('; ')}`);
    await fs.writeFile(new URL('.runtime/browser-report.json', root), JSON.stringify({ passed: true, pages: report.length, report, errors }, null, 2));
    console.log(JSON.stringify({ passed: true, pages: report.length, browserErrors: 0, screenshots: '.runtime/screenshots' }));
} catch (error) {
    await fs.writeFile(new URL('.runtime/browser-report.json', root), JSON.stringify({ passed: false, report, errors, failure: error.message }, null, 2));
    console.error(error.message); process.exitCode = 1;
} finally { await browser.close(); }
