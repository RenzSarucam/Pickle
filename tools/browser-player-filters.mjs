import { chromium, expect } from '@playwright/test';
import fs from 'node:fs/promises';

// Dedicated isolated QA server, read-only filter operations.
const base = 'http://127.0.0.1:8766';
const output = '.runtime/player-filters';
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
    const skill = page.getByRole('combobox', { name: 'Skill level', exact: true });
    const status = page.getByRole('combobox', { name: 'Status', exact: true });
    expect(await skill.evaluate(el => getComputedStyle(el).appearance)).toBe('base-select');
    for (const theme of ['dark', 'light']) {
        for (const width of [375, 390, 768, 1024, 1440, 1920]) {
            await page.setViewportSize({ width, height: 900 });
            await page.evaluate(theme => document.documentElement.dataset.theme = theme, theme);
            for (const [name, select] of [['skill', skill], ['status', status]]) {
                await select.click();
                expect(await select.evaluate(el => el.matches(':open'))).toBe(true);
                const styles = await select.evaluate(el => {
                    const css = getComputedStyle(el, '::picker(select)');
                    return { radius: css.borderTopLeftRadius, border: css.borderTopWidth };
                });
                expect(parseFloat(styles.radius)).toBeGreaterThanOrEqual(10);
                const boxes = [];
                for (const option of await select.locator('option').all()) {
                    const box = await option.boundingBox();
                    expect(box).not.toBeNull();
                    expect(Math.round(box.height)).toBeGreaterThanOrEqual(44);
                    expect(box.x).toBeGreaterThanOrEqual(0);
                    expect(box.x + box.width).toBeLessThanOrEqual(width + 1);
                    boxes.push(box);
                }
                await page.screenshot({ path: `${output}/${theme}-${width}-${name}.png` });
                const x = Math.max(0, Math.floor(Math.min(...boxes.map(box => box.x)) - 7));
                const y = Math.max(0, Math.floor(Math.min(...boxes.map(box => box.y)) - 7));
                const right = Math.min(width, Math.ceil(Math.max(...boxes.map(box => box.x + box.width)) + 7));
                const bottom = Math.min(900, Math.ceil(Math.max(...boxes.map(box => box.y + box.height)) + 7));
                await page.screenshot({ path: `${output}/menu-${theme}-${width}-${name}.png`, clip: { x, y, width: right - x, height: bottom - y } });
                await page.keyboard.press('Escape');
                expect(await select.evaluate(el => el.matches(':open'))).toBe(false);
                await expect(select).toBeFocused();
            }
            expect(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth + 1)).toBe(false);
            matrix.push({ theme, width, passed: true });
        }
    }

    // Actual pointer selection still reaches Livewire and keeps the selected label.
    await status.click();
    await status.locator('option[value="archived"]').click();
    await expect(status).toHaveValue('archived');
    await expect(page.locator('.player-card').first()).toContainText('Archived');
    await status.click();
    await status.locator('option[value="active"]').click();
    await expect(status).toHaveValue('active');
    await expect(page.locator('.player-card').first()).not.toContainText('Archived');
    await skill.click();
    await page.keyboard.press('End');
    await page.keyboard.press('Enter');
    await expect(skill).toHaveValue('5');
    await expect(page.locator('.player-card').first()).toBeVisible();
    await skill.selectOption('');

    // Outside click dismisses, and the two pickers never stay open together.
    await skill.click();
    await page.getByRole('heading', { name: 'Your geng', exact: true }).click();
    expect(await skill.evaluate(el => el.matches(':open'))).toBe(false);
    await skill.click();
    await status.click();
    expect(await skill.evaluate(el => el.matches(':open'))).toBe(false);
    await page.keyboard.press('Escape');

    await page.setViewportSize({ width: 390, height: 500 });
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await status.click();
    await expect(status.locator('option[value="all"]')).toBeVisible();
    await page.keyboard.press('Escape');
    await page.emulateMedia({ forcedColors: 'active' });
    // Existing high-contrast styles may intentionally retain the OS-native picker.
    await skill.focus();
    await page.keyboard.press('Home');
    await page.keyboard.press('ArrowDown');
    await expect(skill).toHaveValue('1');
    await page.keyboard.press('Escape');
    await page.emulateMedia({ forcedColors: 'none' });
    expect(errors).toEqual([]);
    await fs.writeFile(`${output}/report.json`, JSON.stringify({ passed: true, matrix, errors,
        checks: ['44px options', 'rounded picker', 'viewport bounds', 'Escape and focus', 'pointer/keyboard Livewire filters', 'outside click', 'single open picker', 'short viewport', 'reduced motion', 'forced colors'] }, null, 2));
    console.log('Player filters browser passed: 12 width/theme cases, both open pickers, native pointer/keyboard selection and accessibility checks.');
} finally { await browser.close(); }
