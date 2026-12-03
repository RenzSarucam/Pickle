import { chromium } from '@playwright/test';
import fs from 'node:fs/promises';
const browser=await chromium.launch({channel:'chrome',headless:true});
try {
 const page=await browser.newPage({viewport:{width:1680,height:2100}});
 const routes=['players','leaderboard','statistics','players-1','game-history','session-history','session-history-3','settings','sessions-create','waiting-queue'];
 for(const theme of ['dark','light']) for(const width of [390,1440]) {
  let cards=''; for(const route of routes) { const file=await fs.readFile(`.runtime/screenshots/${route}-${theme}-${width}.png`); cards+=`<article><h2>${route} · ${theme} · ${width}px</h2><img src="data:image/png;base64,${file.toString('base64')}"></article>`; }
  await page.setContent(`<html><style>*{box-sizing:border-box}body{margin:0;background:#64748b;font:18px system-ui;display:grid;grid-template-columns:repeat(3,1fr);gap:12px;padding:12px}article{min-width:0;background:white}h2{font-size:15px;padding:9px;margin:0}img{width:100%;height:650px;object-fit:cover;object-position:top;display:block}</style>${cards}</html>`);
  await page.screenshot({path:`.runtime/screenshots/contact-${theme}-${width}.png`,fullPage:true});
 }
} finally {await browser.close();}
