import assert from 'node:assert/strict';
import { chromium } from 'playwright';
import { resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
const browser = await chromium.launch({headless:true});
try {
  const page = await browser.newPage();
  await page.goto(pathToFileURL(resolve('dist/visual/upcoming.html')).href);
  for (const width of [1200,768,375]) {
    await page.setViewportSize({width,height:900});
    for (const dark of [false,true]) {
      await page.evaluate(d => {document.body.classList.toggle('dark',d);document.body.classList.toggle('theme-light',!d);},dark);
      const data = await page.evaluate(() => ({
        overflow:document.documentElement.scrollWidth>innerWidth,
        gridColumns:getComputedStyle(document.querySelector('[data-case="grid"] .op-upcoming-items')).gridTemplateColumns.split(' ').length,
        headings:[...document.querySelectorAll('.op-upcoming--list .op-upcoming-heading')].map(e=>parseFloat(getComputedStyle(e).fontSize)),
        gridHeading:parseFloat(getComputedStyle(document.querySelector('.op-upcoming--grid .op-upcoming-heading')).fontSize),
        moduleBackground:getComputedStyle(document.querySelector('.op-upcoming--grid')).backgroundColor,
        cards:[...document.querySelectorAll('.op-upcoming-card')].map(e=>({radius:parseFloat(getComputedStyle(e).borderRadius),background:getComputedStyle(e).backgroundColor,border:parseFloat(getComputedStyle(e).borderTopWidth)})),
        gridMargin:parseFloat(getComputedStyle(document.querySelector('.op-upcoming--grid')).marginBlockStart),
        gridArt:[...document.querySelectorAll('.op-upcoming--grid .op-upcoming-art')].map(e=>({width:e.getBoundingClientRect().width,height:e.getBoundingClientRect().height})),
        gridTitles:[...document.querySelectorAll('.op-upcoming--grid .op-upcoming-title')].map(e=>parseFloat(getComputedStyle(e).fontSize)),
        listArt:document.querySelector('[data-case="list"] .op-upcoming-art').getBoundingClientRect().width,
        overflowing:[...document.querySelectorAll('.op-upcoming')].some(card=>[...card.querySelectorAll('.op-upcoming-card,.op-upcoming-copy,.op-upcoming-title,.op-upcoming-footer,.op-upcoming-heading')].some(e=>{
          const a=e.getBoundingClientRect(),b=card.getBoundingClientRect();
          return a.left<b.left-1 || a.right>b.right+1 || e.scrollWidth>e.clientWidth+1;
        }))
      }));
      assert.ok(!data.overflow && !data.overflowing,'Module overflow at '+width);
      assert.equal(data.gridColumns,width===1200||width===768?4:2);
      assert.ok(data.gridHeading>=20&&data.gridHeading<=27.3,'Grid heading must stay compact');
      assert.ok(data.gridMargin>=24,'Grid must have breathing room above');
      assert.ok(data.gridArt.every(a=>a.width<=138.1&&a.height<=184.1),'Grid artwork must not grow with the full column');
      assert.equal(data.moduleBackground,'rgba(0, 0, 0, 0)','No outer beige panel');
      assert.ok(data.cards.every(c=>c.radius>=11&&c.border===1&&c.background===(dark?'rgb(40, 27, 33)':'rgb(255, 255, 255)')),'Rounded neutral cards in both themes');
      assert.ok(data.gridTitles.every(x=>x>=16&&x<=19.3),'Grid titles must remain compact');
      assert.ok(data.listArt>=55&&data.listArt<=69,'Sidebar artwork remains compact');
      assert.ok(data.headings.every(x=>x>=23&&x<=39),'Oversized module title');
      for (const mode of ['grid','list','narrow']) {
        const fixture=page.locator('[data-case="'+mode+'"]');
        assert.equal(await fixture.locator('.op-upcoming-card').count(),4);
        assert.equal(await fixture.locator('img').count(),3);
        assert.equal(await fixture.locator('.op-upcoming-placeholder').count(),1);
        assert.equal(await fixture.locator('time[datetime="2026-12-17"]').count(),4);
        assert.equal(await fixture.locator('.op-upcoming-title').last().textContent(),'La traviata <test>');
        assert.equal(await fixture.locator('.op-upcoming-footer a').getAttribute('href'),'https://opera.plus/atlas/in-scena');
      }
      assert.equal(await page.locator('[data-case="empty"] .op-upcoming-card').count(),0);
      assert.equal(await page.locator('[data-case="empty"] .op-upcoming-empty').count(),1);
      await page.screenshot({path:'dist/visual/upcoming-'+width+(dark?'-dark':'-light')+'.png',fullPage:true});
    }
  }
  console.log('Upcoming module: grid, list, narrow sidebar, empty and responsive fixtures passed.');
} finally { await browser.close(); }
