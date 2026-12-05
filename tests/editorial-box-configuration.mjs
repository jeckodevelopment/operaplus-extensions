import assert from 'node:assert/strict';
import { chromium } from 'playwright';
import { execFileSync } from 'node:child_process';

const base='http://127.0.0.1:8080';
const db=sql=>execFileSync('mysql',['--protocol=TCP','-h','127.0.0.1','-u','joomla_test','-N','-B','joomla_test','-e',sql],{encoding:'utf8'}).trim();
const browser=await chromium.launch();
const page=await browser.newPage({viewport:{width:1440,height:1000}});
const pluginId=db("SELECT extension_id FROM ci_extensions WHERE type='plugin' AND folder='system' AND element='operaplus_editorialfeed' AND enabled=1");
const parentId=()=>db("SELECT id FROM ci_fields WHERE name='operaplus-editorial-boxes'");
const scope=()=>db("SELECT category_id FROM ci_fields_categories WHERE field_id="+parentId()+" ORDER BY category_id").split('\n').filter(Boolean);
const ids=()=>db("SELECT id,name FROM ci_fields WHERE name='operaplus-editorial-boxes' OR name LIKE 'operaplus-box-%' ORDER BY id");
const oldId=db("SELECT id FROM ci_categories WHERE alias='ci-old-root'");
const actualId=()=>db("SELECT id FROM ci_categories WHERE alias='ci-actual-magazine'");
const childId=()=>db("SELECT id FROM ci_categories WHERE alias='ci-magazine-child'");
const values=()=>db("SELECT item_id,value FROM ci_fields_values WHERE field_id="+parentId()+" ORDER BY item_id");

async function configure(id) {
  await page.goto(base+'/administrator/index.php?option=com_plugins&task=plugin.edit&extension_id='+pluginId);
  const select=page.locator('#jform_params_magazine_category');
  await select.waitFor();
  await select.selectOption(id);
  await page.getByRole('button',{name:'Save',exact:true}).click();
  await page.getByText('Editorial Box: fields configured and category scope updated.',{exact:true}).waitFor({timeout:30000});
}
async function category(title,alias,parent) {
  await page.goto(base+'/administrator/index.php?option=com_categories&extension=com_content&task=category.add');
  await page.locator('#jform_title').fill(title);
  await page.locator('#jform_alias').fill(alias);
  if (parent) {
    await page.locator('#jform_parent_id').evaluate((e,id)=>{
      const wrapper=e.closest('joomla-field-fancy-select');
      if(wrapper?.choicesInstance) wrapper.value=id;
      else { e.value=id; e.dispatchEvent(new Event('change',{bubbles:true})); }
    },parent);
  }
  await page.getByRole('button',{name:'Save & Close',exact:true}).click();
  await page.waitForURL(url=>url.searchParams.get('view')==='categories',{timeout:30000});
}
try {
  assert.ok(pluginId && oldId);
  await page.goto(base+'/administrator/index.php');
  await page.locator('#mod-login-username').fill(process.env.JOOMLA_TEST_USER);
  await page.locator('#mod-login-password').fill(process.env.JOOMLA_TEST_PASSWORD);
  await page.getByRole('button',{name:'Log in',exact:true}).click();
  await page.getByText('Home Dashboard',{exact:true}).first().waitFor({timeout:30000});
  if (process.argv.includes('--verify-values')) {
    const before=values(), beforeIds=ids();
    assert.ok(before.includes('CI Box Title'));
    const bodyField=()=>JSON.parse(db("SELECT fieldparams FROM ci_fields WHERE name='operaplus-box-body'"));
    db("UPDATE ci_fields SET fieldparams=JSON_SET(fieldparams,'$.buttons',0,'$.height','420') WHERE name='operaplus-box-body'");
    await configure(oldId);
    assert.deepEqual(scope(),[oldId]);
    assert.equal(Number(bodyField().buttons),1);
    assert.equal(bodyField().height,'420');
    assert.ok(!bodyField().hide.includes('image'));
    assert.equal(values(),before);
    assert.equal(ids(),beforeIds);
    await configure(actualId());
    assert.deepEqual(scope(),[actualId(),childId()]);
    assert.equal(values(),before);
    assert.equal(ids(),beforeIds);
    console.log('Explicit reconfiguration preserves existing article values and native field IDs.');
  } else {
    assert.equal(parentId(),'');
    await configure(oldId);
    assert.ok(parentId());
    const beforeIds=ids();
    assert.equal(beforeIds.split('\n').length,6);
    assert.deepEqual(scope(),[oldId]);
    await category('CI Actual Magazine','ci-actual-magazine');
    assert.ok(actualId());
    await category('CI Magazine Child','ci-magazine-child',actualId());
    assert.ok(childId());
    await configure(actualId());
    assert.deepEqual(scope(),[actualId(),childId()]);
    assert.equal(ids(),beforeIds);
    await configure(actualId());
    assert.deepEqual(scope(),[actualId(),childId()]);
    assert.equal(ids(),beforeIds);
    console.log('Native plugin configuration provisions absent fields without alias, synchronizes descendants and preserves definitions.');
  }
} catch(error) {
  await page.screenshot({path:'dist/web-upload/editorial-box-configuration-failure.png',fullPage:true}).catch(()=>{});
  console.error(page.url(),(await page.locator('body').innerText()).slice(0,3000));
  throw error;
} finally { await browser.close(); }
