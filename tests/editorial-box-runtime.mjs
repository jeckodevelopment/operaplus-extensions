import assert from 'node:assert/strict';
import { chromium } from 'playwright';
import { execFileSync } from 'node:child_process';

const base = 'http://127.0.0.1:8080';
execFileSync('php',['-r','$i=imagecreatetruecolor(2400,1600);imagepng($i,$argv[1]);',process.env.JOOMLA_ROOT+'/images/ci-box.png']);
const db = sql => execFileSync('mysql',['--protocol=TCP','-h','127.0.0.1','-u','joomla_test','-N','-B','joomla_test','-e',sql], {encoding:'utf8'}).trim();
const fields = Object.fromEntries(db("SELECT SUBSTRING(name,15),id FROM ci_fields WHERE name LIKE 'operaplus-box-%'").split('\n').map(row=>row.split('\t')));
const browser = await chromium.launch();
const page = await browser.newPage({viewport:{width:1440,height:1000}});
const prefix = 'jform[com_fields][operaplus-editorial-boxes]';
const sub = page.locator('joomla-field-subform[name="'+prefix+'"]');
const selector = key => sub.locator('[name$="[field'+fields[key]+']"]').filter({visible:true});
const main = () => page.evaluate(()=>tinymce.get('jform_articletext').getContent());
try {
  assert.ok(fields.id && fields.body && fields.title && fields.type, JSON.stringify(fields));
  await page.goto(base+'/administrator/index.php');
  await page.locator('#mod-login-username').fill(process.env.JOOMLA_TEST_USER);
  await page.locator('#mod-login-password').fill(process.env.JOOMLA_TEST_PASSWORD);
  await page.getByRole('button',{name:'Log in',exact:true}).click();
  await page.getByText('Home Dashboard',{exact:true}).first().waitFor({timeout:30000});
  await page.goto(base+'/administrator/index.php?option=com_content&task=article.add');
  await page.locator('#jform_catid').evaluate((e,id)=>{e.value=id;e.dispatchEvent(new Event('change',{bubbles:true}));},process.env.CI_MAGAZINE_CATEGORY);
  await page.waitForFunction(()=>window.tinymce?.get('jform_articletext')?.initialized);
  await page.locator('#jform_title').fill('CI Editorial Box');
  await page.getByRole('tab',{name:'Box editoriali',exact:true}).click();
  await sub.waitFor();
  if(await sub.locator('.subform-repeatable-group').count()===0) await sub.locator('.group-add').first().click();
  const title=selector('title').first();
  await title.fill('CI Box Title');
  const type=sub.locator('select[name$="[field'+fields.type+']"]').first();
  await type.evaluate(e=>{
    const wrapper=e.closest('joomla-field-fancy-select');
    if(wrapper?.choicesInstance) wrapper.value='detail';
    else { e.value='detail'; e.dispatchEvent(new Event('change',{bubbles:true})); }
  });
  const body=sub.locator('textarea[name$="[field'+fields.body+']"]').first();
  const bodyId=await body.getAttribute('id');
  await page.waitForFunction(id=>tinymce.get(id)?.initialized,bodyId);
  await page.evaluate(id=>tinymce.get(id).getContainer().setAttribute('data-ci-box-body','1'),bodyId);
  await page.locator('[data-ci-box-body]').getByRole('button',{name:'CMS Content',exact:true}).click();
  await page.getByRole('menuitem',{name:'Media',exact:true}).waitFor();
  await page.keyboard.press('Escape');
  await page.evaluate(id=>{const e=tinymce.get(id);e.setContent('<p><strong>CI box formatted body</strong></p><figure><img src="images/ci-box.png" alt="CI photo" width="2400" height="1600"><figcaption>CI image caption</figcaption></figure>');e.save();},bodyId);
  await selector('signature').first().fill('CI signature');
  await page.getByRole('tab',{name:'Content',exact:true}).click();
  await page.evaluate(()=>{
    const e=tinymce.get('jform_articletext');
    e.setContent('<p>Before the box.</p><p>After the box.</p>');
    e.focus();
    const p=e.getBody().querySelector('p');
    e.selection.select(p,true);e.selection.collapse(false);
    e.getContainer().setAttribute('data-ci-editorial-box-editor','1');
  });
  await page.locator('[data-ci-editorial-box-editor]').getByRole('button',{name:'CMS Content',exact:true}).click();
  await page.getByRole('menuitem',{name:'Editorial box',exact:true}).click();
  const dialog=page.locator('dialog.op-editorial-box-picker[open]');
  await dialog.waitFor();
  assert.equal(await dialog.locator('select option:checked').textContent(),'In depth — CI Box Title');
  await dialog.getByRole('button',{name:'Insert',exact:true}).click();
  await dialog.waitFor({state:'hidden'});
  const placeholder=page.frameLocator('#jform_articletext_ifr').locator('p[data-mce-op-box-label]');
  await placeholder.waitFor();
  assert.equal(await placeholder.getAttribute('data-mce-op-box-label'),'Editorial box — CI Box Title');
  assert.equal(await placeholder.evaluate(p=>getComputedStyle(p).backgroundColor),'rgb(245, 232, 232)');
  const content=await main();
  assert.ok(!content.includes('data-mce-op-box-label') && !content.includes('Editorial box — CI Box Title'),content);
  assert.match(content,/<p[^>]*>\{operabox:[a-f0-9]{32}\}<\/p>/,content);
  assert.ok(content.indexOf('Before the box.')<content.indexOf('{operabox:') && content.indexOf('{operabox:')<content.indexOf('After the box.'),content);
  await page.getByRole('button',{name:'Save',exact:true}).click();
  await page.waitForURL(url=>url.searchParams.get('layout')==='edit'&&Number(url.searchParams.get('id'))>0,{timeout:30000});
  const id=Number(new URL(page.url()).searchParams.get('id'));
  assert.equal(db("SELECT catid FROM ci_content WHERE id="+id),process.env.CI_MAGAZINE_CATEGORY,'Article must actually belong to the selected Magazine subcategory');
  await page.reload();
  await page.waitForFunction(()=>tinymce.get('jform_articletext')?.initialized);
  assert.match(await main(),/\{operabox:[a-f0-9]{32}\}/);
  await placeholder.waitFor();
  assert.equal(await placeholder.getAttribute('data-mce-op-box-label'),'Editorial box — CI Box Title');
  const stored = db("SELECT value FROM ci_fields_values WHERE item_id="+id+" AND field_id=(SELECT id FROM ci_fields WHERE name='operaplus-editorial-boxes')");
  assert.ok(stored.includes('CI Box Title') && stored.includes('CI box formatted body'),stored);
  // Publish only the disposable fixture, then verify the real guest article.
  db('UPDATE ci_content SET state=1 WHERE id='+id);
  const guest=await browser.newPage();
  await guest.goto(base+'/index.php?option=com_content&view=article&id='+id);
  const box=guest.locator('aside.op-editorial-box');
  await box.waitFor();
  assert.equal(await box.count(),1);
  assert.equal(await box.locator('h3').innerText(),'CI Box Title');
  assert.equal(await box.locator('strong').innerText(),'CI box formatted body');
  assert.equal(await box.locator('img').getAttribute('alt'),'CI photo');
  assert.match(await box.locator('img').getAttribute('src'),/images\/ci-box\.png/);
  assert.equal(await box.locator('figcaption').innerText(),'CI image caption');
  await box.locator('img').evaluate(img=>img.decode());
  assert.equal(await box.locator('img').evaluate(img=>img.naturalWidth),2400);
  assert.ok(!(await guest.locator('body').innerText()).includes('{operabox:'));
  // Native Joomla blog teaser must not disclose a box or a technical marker.
  await guest.goto(base+'/index.php?option=com_content&view=category&layout=blog&id='+process.env.CI_MAGAZINE_CATEGORY);
  assert.equal(await guest.locator('aside.op-editorial-box').count(),0);
  assert.ok(!(await guest.locator('body').innerText()).includes('{operabox:'));
  assert.ok(!(await guest.locator('body').innerText()).includes('CI box formatted body'));
  const rss=await guest.request.get(base+'/index.php?option=com_content&view=category&id='+process.env.CI_MAGAZINE_CATEGORY+'&format=feed&type=rss');
  assert.equal(rss.status(),200);
  const xml=await rss.text();
  assert.ok(xml.includes('CI Editorial Box'),xml.slice(0,1000));
  assert.ok(!xml.includes('{operabox:') && !xml.includes('CI box formatted body'),xml.slice(0,2000));
  // Restrict the parent field to Special: a guest may view the article, not its box.
  db("UPDATE ci_fields SET access=3 WHERE name='operaplus-editorial-boxes'");
  await guest.goto(base+'/index.php?option=com_content&view=article&id='+id);
  assert.equal(await guest.locator('aside.op-editorial-box').count(),0);
  assert.ok(!(await guest.locator('body').innerText()).includes('CI box formatted body'));
  db("UPDATE ci_fields SET access=1 WHERE name='operaplus-editorial-boxes'");
  // A restricted nested field must not leak its value through a public subform.
  db("UPDATE ci_fields SET access=3 WHERE name='operaplus-box-body'");
  try {
    await guest.goto(base+'/index.php?option=com_content&view=article&id='+id);
    assert.equal(await guest.locator('aside.op-editorial-box').count(),0);
    assert.ok(!(await guest.locator('body').innerText()).includes('CI box formatted body'));
  } finally {
    db("UPDATE ci_fields SET access=1 WHERE name='operaplus-box-body'");
  }
  await guest.goto(base+'/index.php?option=com_content&view=article&id='+id);
  await guest.locator('aside.op-editorial-box').waitFor();
  await guest.close();
  console.log('Native editorial box creation, unsaved selection, saved article in Magazine subcategory and guest rendering OK.');
} catch(error) {
  await page.screenshot({path:'dist/web-upload/editorial-box-failure.png',fullPage:true}).catch(()=>{});
  console.error(page.url(),(await page.locator('body').innerText()).slice(0,2000));
  throw error;
} finally { await browser.close(); }
