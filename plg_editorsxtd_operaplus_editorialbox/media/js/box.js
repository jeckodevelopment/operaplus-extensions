import { JoomlaEditorButton } from 'editor-api';

const valid = value => /^[a-f0-9]{32}$/.test(value);
const newId = () => Array.from(crypto.getRandomValues(new Uint8Array(16)), b => b.toString(16).padStart(2, '0')).join('');
const el = (tag, text) => { const node = document.createElement(tag); if (text) node.textContent = text; return node; };

function fields(field, map) {
  const prefix = 'jform[com_fields][' + field + ']';
  const ids = [...document.querySelectorAll('input[name]')].filter(node =>
    node.name.startsWith(prefix + '[') && node.name.endsWith('[' + map.id + ']') && !node.disabled && !node.closest('template'));
  return ids.map(id => {
    const row = id.name.slice(0, -('[' + map.id + ']').length);
    const get = key => document.getElementsByName(row + '[' + map[key] + ']')[0];
    return { id, title: get('title'), type: get('type'), body: get('body') };
  }).filter(row => row.title && !row.title.disabled && row.type);
}

function assign(rows) {
  const used = new Set();
  for (const row of rows) {
    if (!valid(row.id.value) || used.has(row.id.value)) {
      row.id.value = newId();
      row.id.dispatchEvent(new Event('change', {bubbles:true}));
    }
    used.add(row.id.value);
    row.id.readOnly = true;
    row.id.closest('.control-group')?.setAttribute('hidden', '');
  }
}

// The iframe decoration is editor-only: keep a plain, portable token in
// saved HTML, clipboard serialization and native Joomla version history.
const tokenPattern = /^\{operabox:([a-f0-9]{32})\}$/;
const marker = 'data-mce-op-box-label';
const attached = new WeakSet();
const config = Joomla.getOptions('operaplus.editorialBox', {});
let mainEditor = null;

function refresh() {
  if (!config.map || !config.field) return;
  const rows = fields(config.field, config.map);
  assign(rows);
  if (!mainEditor?.initialized || !mainEditor.getBody()) return;
  const titles = new Map(rows.map(row => [row.id.value, row.title.value.trim()]));
  const labels = config.labels;
  for (const p of mainEditor.getBody().querySelectorAll('p')) {
    const match = p.childElementCount === 0 && p.textContent.trim().match(tokenPattern);
    if (!match) {
      p.removeAttribute(marker);
      continue;
    }
    const title = titles.get(match[1]);
    p.setAttribute(marker, title ? labels.button + ' — ' + title : labels.missing);
  }
}

function attach(editor) {
  if (!editor || editor.id !== 'jform_articletext' || attached.has(editor)) return;
  attached.add(editor);
  mainEditor = editor;
  const init = () => {
    const doc = editor.getDoc();
    if (!doc.getElementById('op-box-editor-style')) {
      const style = doc.createElement('style');
      style.id = 'op-box-editor-style';
      style.textContent = 'p[data-mce-op-box-label]{background:#f5e8e8;border-top:2px solid #b78e63;padding:12px 16px;color:#42252c;font-size:0;line-height:1.4;overflow-wrap:anywhere}p[data-mce-op-box-label]::before{content:attr(data-mce-op-box-label);font:600 15px/1.4 Georgia,serif}p[data-mce-op-box-label]:focus-within{outline:2px solid #632b3a}';
      doc.head.append(style);
    }
    refresh();
  };
  if (editor.initialized) init(); else editor.on('init', init);
  editor.on('SetContent Undo Redo input Change', refresh);
  editor.on('PreProcess', e => {
    e.node.querySelectorAll('[' + marker + ']').forEach(p => p.removeAttribute(marker));
  });
  editor.on('remove', () => { if (mainEditor === editor) mainEditor = null; });
}

function start() {
  if (window.tinymce) {
    attach(tinymce.get('jform_articletext'));
    tinymce.on('AddEditor', e => attach(e.editor));
  }
  refresh();
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once:true});
else start();

document.addEventListener('subform-row-add', () => queueMicrotask(refresh));
document.addEventListener('subform-row-remove', () => queueMicrotask(refresh));
document.addEventListener('joomla:updated', () => queueMicrotask(refresh));
document.addEventListener('input', e => {
  if (e.target.name?.startsWith('jform[com_fields][' + config.field + ']')) refresh();
});
document.addEventListener('change', e => {
  if (e.target.name?.startsWith('jform[com_fields][' + config.field + ']')) refresh();
});

JoomlaEditorButton.registerAction('operaplus-insert-editorial-box', (editor, options) => {
  const {labels:l, field, map} = options;
  if (!l || !map || document.querySelector('.op-editorial-box-picker[open]')) return;
  const raw = editor.getType?.() === 'tinymce' ? editor.getRawInstance() : null;
  if (raw && raw.getElement?.()?.name !== 'jform[articletext]') return;
  attach(raw);
  const rows = fields(field, map);
  assign(rows);
  const choices = rows.filter(row => row.title.value.trim() && row.type.value);
  if (!choices.length) { window.alert(l.empty); return; }
  const bookmark = raw?.selection.getBookmark(2, true);
  const dialog = el('dialog');
  dialog.className = 'op-editorial-box-picker p-4';
  const heading = el('h2', l.select);
  const select = el('select');
  select.className = 'form-select mb-3';
  select.setAttribute('aria-label', l.select);
  for (const row of choices) {
    const option = el('option', (l[row.type.value] || row.type.value) + ' — ' + row.title.value);
    option.value = row.id.value;
    select.append(option);
  }
  const insert = el('button', l.insert);
  insert.type = 'button'; insert.className = 'btn btn-primary me-2';
  const cancel = el('button', l.cancel);
  cancel.type = 'button'; cancel.className = 'btn btn-secondary';
  dialog.append(heading, select, insert, cancel);
  document.body.append(dialog);
  dialog.addEventListener('close', () => dialog.remove(), {once:true});
  cancel.addEventListener('click', () => dialog.close());
  insert.addEventListener('click', () => {
    const id = select.value;
    if (!valid(id)) return;
    const token = '{operabox:' + id + '}';
    if (editor.getValue().includes(token)) { window.alert(l.duplicate); return; }
    const markup = '<p>' + token + '</p>';
    dialog.close();
    if (raw) {
      raw.focus();
      if (bookmark) raw.selection.moveToBookmark(bookmark);
      raw.undoManager.transact(() => raw.insertContent(markup));
      refresh();
    } else {
      editor.replaceSelection(markup);
    }
  });
  dialog.showModal();
});
