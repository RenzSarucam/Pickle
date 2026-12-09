import { chromium, expect } from '@playwright/test';
import fs from 'node:fs/promises';

// Only the dedicated local QA server/database; never point this at production.
const base = 'http://127.0.0.1:8766';
const credentials = JSON.parse(await fs.readFile('.runtime/browser-credentials.json', 'utf8'));
const output = '.runtime/player-photo';
await fs.mkdir(output, { recursive: true });
const browser = await chromium.launch({ channel: 'chrome', headless: true });
const page = await browser.newPage({ viewport: { width: 390, height: 1000 } });
const errors = [];
page.on('pageerror', error => { errors.push(error.message); console.error(error.message); });
const form = page.getByRole('dialog', { name: 'Register player', exact: true });
const input = form.getByLabel('Choose profile picture', { exact: true });
const crop = form.getByRole('region', { name: 'Crop profile picture' });
const save = form.getByRole('button', { name: 'Save player', exact: true });

try {
    await page.goto(`${base}/login`);
    await page.getByLabel('Email address').fill(credentials.email);
    await page.getByLabel('Password', { exact: true }).fill(credentials.password);
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await page.waitForURL(`${base}/`);
    await page.goto(`${base}/players`);
    await page.getByRole('button', { name: 'Register player', exact: true }).click();
    await expect(form).toBeVisible();
    const buffer = Buffer.from(await page.evaluate(() => {
        const canvas = document.createElement('canvas');
        canvas.width = 800; canvas.height = 400;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#3276aa'; ctx.fillRect(0, 0, 400, 400);
        ctx.fillStyle = '#b9ef48'; ctx.fillRect(400, 0, 400, 400);
        return canvas.toDataURL('image/png').split(',')[1];
    }), 'base64');
    const file = { name: 'crop-test.png', mimeType: 'image/png', buffer };
    await input.setInputFiles({ name: 'bad.txt', mimeType: 'text/plain', buffer: Buffer.from('not an image') });
    await expect(form.getByRole('alert')).toContainText('Choose a JPEG');
    await input.setInputFiles({ name: 'broken.png', mimeType: 'image/png', buffer: Buffer.from('invalid image bytes') });
    await expect(form.getByRole('alert')).toContainText('could not be opened');
    await expect(save).toBeEnabled();

    const matrix = [];
    for (const theme of ['dark', 'light']) {
        for (const width of [375, 390, 768, 1024, 1440, 1920]) {
            await page.setViewportSize({ width, height: 1000 });
            await page.evaluate(theme => document.documentElement.dataset.theme = theme, theme);
            await expect(form.getByRole('button', { name: 'Choose photo', exact: true })).toBeVisible();
            await form.screenshot({ path: `${output}/${theme}-${width}-picker.png` });
            await input.setInputFiles(file);
            await expect(crop).toBeVisible();
            await expect(save).toBeDisabled();
            await expect(crop.locator('canvas')).toBeFocused();
            await crop.getByRole('slider', { name: 'Zoom' }).fill('2');
            const canvas = crop.locator('canvas');
            const before = await canvas.evaluate(el => el.toDataURL());
            await canvas.press('ArrowLeft');
            expect(await canvas.evaluate(el => el.toDataURL())).not.toBe(before);
            const box = await canvas.boundingBox();
            await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
            await page.mouse.down();
            await page.mouse.move(box.x + box.width * 0.75, box.y + box.height / 2, { steps: 5 });
            await page.mouse.up();
            const overflow = await form.evaluate(el => el.scrollWidth > el.clientWidth + 1);
            expect(overflow).toBe(false);
            await form.screenshot({ path: `${output}/${theme}-${width}-crop.png` });
            await crop.getByRole('button', { name: 'Cancel crop', exact: true }).click();
            await expect(save).toBeEnabled();
            matrix.push({ theme, width, passed: true });
        }
    }
    await input.setInputFiles(file);
    await expect(crop).toBeVisible();
    await crop.locator('canvas').press('Escape');
    await expect(crop).not.toBeVisible();
    await expect(form).toBeVisible();
    await input.setInputFiles(file);
    await expect(crop).toBeVisible();
    await form.getByRole('button', { name: 'Close dialog' }).click();
    await expect(form).not.toBeVisible();
    await page.getByRole('button', { name: 'Register player', exact: true }).click();
    await expect(save).toBeEnabled();
    await expect(crop).not.toBeVisible();
    await input.setInputFiles(file);
    await expect(crop).toBeVisible();
    const uploadRoute = /\/upload-file(?:\?|$)/;
    await page.route(uploadRoute, route => route.fulfill({ status: 500, body: 'QA upload failure' }));
    await crop.getByRole('button', { name: 'Use photo', exact: true }).click();
    await expect(form.locator('.photo-error').filter({ hasText: 'Photo upload failed' })).toBeVisible();
    await page.unroute(uploadRoute);
    await crop.getByRole('button', { name: 'Use photo', exact: true }).click();
    await expect(crop).not.toBeVisible({ timeout: 20000 });
    const preview = form.getByAltText('Player photo preview');
    await expect(preview).toBeVisible();
    const dimensions = await preview.evaluate(async img => { await img.decode(); return [img.naturalWidth, img.naturalHeight]; });
    expect(dimensions).toEqual([512, 512]);
    await expect(save).toBeEnabled();
    await form.getByRole('button', { name: 'Undo photo', exact: true }).click();
    await expect(preview).not.toBeVisible();
    await input.setInputFiles(file);
    await expect(crop).toBeVisible();
    await crop.getByRole('button', { name: 'Use photo', exact: true }).click();
    await expect(crop).not.toBeVisible({ timeout: 20000 });
    const name = `QA photo crop ${Date.now()}`;
    await form.getByLabel('Full name', { exact: true }).fill(name);
    await save.click();
    await expect(form).not.toBeVisible();
    await page.getByRole('searchbox', { name: 'Find a player' }).fill(name);
    const card = page.locator('.player-card').filter({ has: page.getByRole('heading', { name, exact: true }) });
    await expect(card).toBeVisible();
    await card.getByRole('button', { name: 'Edit', exact: true }).click();
    const edit = page.getByRole('dialog', { name: 'Edit player', exact: true });
    const savedPreview = edit.getByAltText('Player photo preview');
    await expect(savedPreview).toBeVisible();
    expect(await savedPreview.evaluate(async img => { await img.decode(); return [img.naturalWidth, img.naturalHeight]; })).toEqual([512, 512]);
    await edit.getByRole('button', { name: 'Close dialog' }).click();
    await page.getByRole('button', { name: 'Register player', exact: true }).click();
    await expect(form.getByAltText('Player photo preview')).not.toBeVisible();
    await expect(save).toBeEnabled();
    expect(errors).toEqual([]);
    await fs.writeFile(`${output}/report.json`, JSON.stringify({ passed: true, matrix, checks: ['invalid type', 'corrupt content', 'keyboard pan', 'pointer drag', 'zoom', 'cancel', 'Escape', '512px upload', 'undo', 'save and edit persisted crop', 'new form reset'], errors }, null, 2));
    console.log('Photo browser checks passed: 12 viewport/theme combinations; validation, crop, upload, save, edit, reset.');
} catch (error) {
    await page.screenshot({ path: `${output}/failure.png`, fullPage: true });
    console.error(await page.evaluate(() => ({ focused: document.activeElement?.outerHTML.slice(0, 300), alerts: [...document.querySelectorAll('[role="alert"]')].map(el => el.textContent) })));
    throw error;
} finally { await browser.close(); }
