import { chromium, expect } from '@playwright/test';
import fs from 'node:fs/promises';

// Read-only page checks on the dedicated isolated QA server.
const base = 'http://127.0.0.1:8766';
const output = '.runtime/main-focus';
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
    for (const theme of ['dark', 'light']) {
        for (const width of [375, 390, 768, 1024, 1440, 1920]) {
            await page.setViewportSize({ width, height: 900 });
            await page.evaluate(theme => localStorage.setItem('pickle-theme', theme), theme);
            await page.reload();
            await expect(page.locator('#page-loader')).toBeHidden();
            const main = page.locator('#main');
            await expect(main).toBeFocused();
            const style = await main.evaluate(el => {
                const css = getComputedStyle(el);
                return { outline: css.outlineStyle, outlineWidth: css.outlineWidth, color: css.outlineColor, focusVisible: el.matches(':focus-visible') };
            });
            await page.screenshot({ path: `${output}/${theme}-${width}.png` });
            console.log('Refresh focus:', { theme, width, ...style });
            expect(style.outline).toBe('none');

            // Keyboard controls keep their visible focus indicators.
            await page.keyboard.press('Tab');
            const themeButton = page.locator('.theme-button');
            await themeButton.focus();
            expect(await themeButton.evaluate(el => getComputedStyle(el).outlineStyle)).not.toBe('none');
            const skip = page.getByRole('link', { name: 'Skip to content', exact: true });
            await skip.focus();
            expect(await skip.evaluate(el => getComputedStyle(el).outlineStyle)).not.toBe('none');
            await skip.press('Enter');
            await expect(main).toBeFocused();
            expect(await main.evaluate(el => getComputedStyle(el).outlineStyle)).toBe('none');
            await page.keyboard.press('Tab');
            expect(await page.evaluate(() => document.activeElement.matches('a, button, input, select, textarea'))).toBe(true);
            matrix.push({ theme, width, passed: true });
        }
    }
    expect(errors).toEqual([]);
    await fs.writeFile(`${output}/report.json`, JSON.stringify({ passed: true, matrix, errors }, null, 2));
    console.log('Main focus browser passed: 12 refresh/theme/width cases; control rings and skip navigation preserved.');
} finally { await browser.close(); }
