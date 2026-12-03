import { chromium, expect } from '@playwright/test';
import fs from 'node:fs/promises';

// Uses disposable local QA fixtures only. The caller restores the active demo after this check.
const base = 'http://127.0.0.1:8765';
const account = JSON.parse(await fs.readFile('.runtime/browser-credentials.json','utf8'));
const browser = await chromium.launch({channel:'chrome',headless:true});
const page = await browser.newPage({viewport:{width:1440,height:1000}});
const errors=[];
page.on('pageerror',e=>errors.push(e.message));
page.on('dialog',async dialog=>{errors.push('Unexpected browser dialog');await dialog.dismiss();});
await fs.mkdir('.runtime/end-session-screenshots',{recursive:true});
try {
    await page.goto(`${base}/login`);
    await page.getByLabel('Email address',{exact:true}).fill(account.email);
    await page.getByLabel('Password',{exact:true}).fill(account.password);
    await page.getByRole('button',{name:'Sign in',exact:true}).click();
    await page.waitForURL(`${base}/`);
    const trigger=page.getByRole('button',{name:'End session',exact:true});
    const dialog=page.getByRole('dialog',{name:'End this session?',exact:true});
    const activeGames=await page.locator('.court-playing').count();
    for(const width of [375,390,768,1024,1440,1920]) {
        await page.setViewportSize({width,height:1000});
        for(const theme of ['dark','light']) {
            await page.evaluate(theme=>document.documentElement.dataset.theme=theme,theme);
            await trigger.click();
            await expect(dialog).toBeVisible();
            await expect(dialog.getByRole('button',{name:'Cancel',exact:true})).toBeFocused();
            const box=await dialog.boundingBox();
            if(box.x<0||box.x+box.width>width||box.height>1000) throw new Error('Confirmation exceeds viewport');
            if([375,1440].includes(width)) await page.screenshot({path:`.runtime/end-session-screenshots/confirmation-${width}-${theme}.png`});
            await dialog.getByRole('button',{name:'Cancel',exact:true}).click();
            await expect(dialog).toBeHidden();
            await expect(page.locator('.session-info .badge')).toContainText('Active session');
        }
    }
    await page.setViewportSize({width:1440,height:1000});
    await trigger.click();
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
    await expect(trigger).toBeFocused();
    await trigger.click();
    await page.waitForResponse(response=>response.url().includes('/update')&&response.request().method()==='POST',{timeout:10000});
    await expect(dialog).toBeVisible();
    let endRequests=0;
    await page.route('**/update',async route=>{
        if(/"method"\s*:\s*"end"/.test(route.request().postData()||'')) {
            endRequests++;
            await new Promise(resolve=>setTimeout(resolve,700));
        }
        await route.continue();
    });
    await dialog.getByRole('button',{name:'Yes, end session',exact:true}).click();
    await expect(dialog.getByRole('button',{name:'Ending session…',exact:true})).toBeDisabled();
    await expect(dialog.locator('.action-spinner')).toBeVisible();
    await expect(dialog.getByRole('button',{name:'Cancel',exact:true})).toBeDisabled();
    await page.keyboard.press('Escape');
    await expect(dialog).toBeVisible();
    await expect(dialog).toBeHidden({timeout:15000});
    await expect(page.locator('.session-info .badge')).toContainText('Closing session');
    await expect(page.locator('.court-playing')).toHaveCount(activeGames);
    expect(endRequests).toBe(1);
    if(errors.length) throw new Error(errors.join('; '));
    console.log(JSON.stringify({passed:true,modalLayouts:12,cancel:true,escape:true,pollPreservesDialog:true,loading:true,ongoingGamesPreserved:true,nativeDialogs:0}));
} finally {await browser.close();}
