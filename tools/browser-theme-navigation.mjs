import { chromium, expect } from '@playwright/test';
import fs from 'node:fs/promises';

// Dedicated local QA server; never target the deployed site or normal app database.
const base = 'http://127.0.0.1:8766';
const credentials = JSON.parse(await fs.readFile('.runtime/browser-credentials.json', 'utf8'));
const browser = await chromium.launch({ channel: 'chrome', headless: true });
const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
const errors = [];
const checks = [];
page.on('pageerror', error => errors.push(error.message));

const assertTheme = async theme => {
    await expect(page.locator('html')).toHaveAttribute('data-theme', theme);
    await expect.poll(() => page.evaluate(() => localStorage.getItem('pickle-theme'))).toBe(theme);
    const button = page.locator('.theme-button');
    await expect(button.locator(`svg.lucide-${theme === 'dark' ? 'moon' : 'sun'}`)).toBeVisible();
    await expect(button.locator(`svg.lucide-${theme === 'dark' ? 'sun' : 'moon'}`)).not.toBeVisible();
    await expect(button).toHaveAttribute('aria-label', `Switch to ${theme === 'dark' ? 'light' : 'dark'} mode`);
};

const selectTheme = async theme => {
    if (await page.locator('html').getAttribute('data-theme') !== theme) {
        const saved = page.waitForResponse(response => response.request().method() === 'POST'
            && response.request().postData()?.includes('saveTheme'));
        await page.locator('.theme-button').click();
        expect((await saved).ok()).toBe(true);
    }
    // Also covers an existing server preference with no local storage yet.
    await page.evaluate(theme => localStorage.setItem('pickle-theme', theme), theme);
    await assertTheme(theme);
};

const navigate = async (action, path) => {
    await page.evaluate(() => {
        window.themeQaNavigated = false;
        document.addEventListener('livewire:navigated', () => { window.themeQaNavigated = true; }, { once: true });
    });
    await action();
    await page.waitForURL(`${base}${path}`);
    await page.waitForFunction(() => window.themeQaNavigated === true);
};

try {
    await page.goto(`${base}/login`);
    await page.getByLabel('Email address').fill(credentials.email);
    await page.getByLabel('Password', { exact: true }).fill(credentials.password);
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await page.waitForURL(`${base}/`);

    await fs.mkdir('.runtime/theme-navigation', { recursive: true });
    for (const width of [375, 390, 768, 1024, 1440, 1920]) {
        await page.setViewportSize({ width, height: 1000 });
        for (const theme of ['dark', 'light']) {
            await selectTheme(theme);
            const mobile = width < 1024;
            const navigation = page.locator(mobile ? '.bottom-nav' : '.sidebar');
            for (const [mobileLabel, desktopLabel, path] of [
                ['Open Play', 'Open Play', '/open-play'],
                ['Players', 'Players', '/players'],
                ['Rankings', 'Leaderboard', '/leaderboard'],
                ['Home', 'Dashboard', '/'],
            ]) {
                await navigate(() => navigation.getByRole('link', { name: mobile ? mobileLabel : desktopLabel, exact: true }).click(), path);
                await assertTheme(theme);
            }
            if (mobile) {
                await navigation.getByRole('button', { name: 'More', exact: true }).click();
                await navigate(() => page.getByRole('dialog', { name: 'More navigation' })
                    .getByRole('link', { name: 'Statistics', exact: true }).click(), '/statistics');
            } else {
                await navigate(() => navigation.getByRole('link', { name: 'Statistics', exact: true }).click(), '/statistics');
            }
            await assertTheme(theme);
            await navigate(() => page.goBack(), '/');
            await assertTheme(theme);
            await navigate(() => page.goForward(), '/statistics');
            await assertTheme(theme);
            await page.reload();
            await assertTheme(theme);
            await page.evaluate(() => localStorage.removeItem('pickle-theme'));
            await page.reload();
            await expect(page.locator('html')).toHaveAttribute('data-theme', theme);
            await page.evaluate(theme => localStorage.setItem('pickle-theme', theme), theme);
            await assertTheme(theme);
            await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
            await page.screenshot({ path: `.runtime/theme-navigation/${width}-${theme}.png`, fullPage: true });
            checks.push({ width, theme, navigation: mobile ? 'bottom + More' : 'sidebar', passed: true });
            console.log(`PASS ${width}px ${theme}: navigation, Back/Forward, refresh, server preference fallback.`);
        }
    }
    if (errors.length) throw new Error(errors.join('; '));
    await fs.writeFile('.runtime/theme-navigation/report.json', JSON.stringify({ checks, errors }, null, 2));
    console.log(`PASS: ${checks.length} width/theme combinations; no JavaScript errors.`);
} catch (error) {
    console.error('Browser diagnostics:', await page.evaluate(() => ({
        path: location.pathname,
        title: document.title,
        theme: document.documentElement.dataset.theme,
        bottomNavigation: document.querySelector('.bottom-nav')?.textContent,
    })), errors);
    await page.screenshot({ path: '.runtime/theme-navigation/failure.png', fullPage: true });
    throw error;
} finally {
    await browser.close();
}
