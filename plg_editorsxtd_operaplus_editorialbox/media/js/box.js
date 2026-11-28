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

JoomlaEditorButton.registerAction('operaplus-insert-editorial-box', (editor, options) => {
  const {labels:l, field, map} = options;
  if (!l || !map || document.querySelector('.op-editorial-box-picker[open]')) return;
  const rows = fields(field, map);
  assign(rows);
  const choices = rows.filter(row => row.title.value.trim() && row.type.value);
  if (!choices.length) { window.alert(l.empty); return; }
  const raw = editor.getType?.() === 'tinymce' ? editor.getRawInstance() : null;
  // Do not allow a button in a nested field editor to insert into that field.
  if (raw?.getElement?.()?.name !== 'jform[articletext]' && raw) return;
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
    } else {
      editor.replaceSelection(markup);
    }
  });
  dialog.showModal();
});
