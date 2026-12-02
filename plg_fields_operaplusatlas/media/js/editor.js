/* Progressive enhancement of Joomla's native Fancy Select controls.
 * The two native selects remain the only named form inputs.
 */
(() => {
    'use strict';
    const prefix = 'PLG_FIELDS_OPERAPLUSATLAS_EDITOR_';
    const t = key => Joomla.Text._(prefix + key);
    const selected = field => Array.from(field.selectedOptions).filter(option => option.value);
    const values = field => selected(field).map(option => option.value);
    const editable = field => !field.matches(':disabled,[readonly],[aria-disabled="true"]');
    // Joomla renders the XML class on the Fancy Select wrapper, not on its select.
    const associationSelector = 'joomla-field-fancy-select.op-atlas-associations select[name="jform[com_fields][atlas-entities][]"]';
    const primarySelector = 'joomla-field-fancy-select.op-atlas-primary select[name="jform[com_fields][atlas-primary]"]';
    const hiddenClass = 'op-atlas-native-hidden';
    const element = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text) node.textContent = text;
        return node;
    };
    const button = (text, label, action) => {
        const node = element('button', 'btn btn-sm btn-outline-secondary', text);
        node.type = 'button';
        node.setAttribute('aria-label', label);
        node.title = label;
        node.addEventListener('click', action);
        return node;
    };

    function enhance(multiple) {
        const form = multiple.form;
        if (!form || multiple.dataset.opAtlasEnhanced || !multiple.multiple || !editable(multiple)) return;
        const matches = form.querySelectorAll(primarySelector);
        if (matches.length !== 1 || form.querySelectorAll(associationSelector).length !== 1) return;
        const primary = matches[0];
        if (primary.multiple || primary.required || !editable(primary)) return;
        const multiFancy = multiple.closest('joomla-field-fancy-select');
        const primaryFancy = primary.closest('joomla-field-fancy-select');
        const multiRow = multiple.closest('.control-group');
        const primaryRow = primary.closest('.control-group');
        const chips = multiFancy?.querySelector('.choices__list--multiple');
        if (!multiFancy?.choicesInstance || !primaryFancy?.choicesInstance || !chips
            || !multiRow || !primaryRow || multiRow === primaryRow
            || multiRow.parentElement !== primaryRow.parentElement
            || primaryRow.querySelectorAll('select').length !== 1
            || [multiRow, primaryRow].some(row => row.hidden || row.closest('[data-showon]') || row.querySelector('[data-showon]'))) return;

        const panel = element('div', 'op-atlas-editor mt-2');
        const list = element('ul', 'list-group mb-2');
        const help = element('p', 'form-text mb-1', t('HELP'));
        const status = element('p', 'form-text mb-0');
        status.setAttribute('role', 'status');
        list.setAttribute('aria-label', t('SELECTED'));
        panel.append(list, help, status);
        let previous = new Set(values(multiple));
        let busy = false;

        function fallback() {
            panel.remove();
            primaryRow.classList.remove(hiddenClass);
            chips.classList.remove(hiddenClass);
            delete multiple.dataset.opAtlasEnhanced;
            multiple.removeEventListener('change', onAssociationsChange);
            primary.removeEventListener('change', onPrimaryChange);
        }

        function setPrimary(ref) {
            const old = primary.value;
            busy = true;
            try {
                primaryFancy.value = ref;
                if (primary.value !== ref && !(ref === '' && !primary.value)) {
                    primaryFancy.value = old;
                    if (primary.value !== old) fallback();
                    status.textContent = t('UNAVAILABLE');
                    return false;
                }
                primary.dispatchEvent(new Event('change', {bubbles: true}));
                return true;
            } catch {
                try { primaryFancy.value = old; } catch { /* Restore native controls. */ }
                fallback();
                return false;
            } finally {
                busy = false;
            }
        }

        function render(focusRef, focusAction) {
            list.replaceChildren();
            const refs = selected(multiple);
            const current = primary.value;
            let focus = null;
            for (const option of refs) {
                const ref = option.value;
                const name = option.textContent.trim();
                const active = ref === current;
                const row = element('li', 'list-group-item d-flex align-items-center gap-2 flex-wrap');
                const star = button(active ? '★' : '☆', (active ? t('CLEAR_PRIMARY') : t('SET_PRIMARY')) + ': ' + name, () => {
                    status.textContent = '';
                    if (setPrimary(active ? '' : ref)) render(ref, 'star');
                });
                star.classList.add('op-atlas-star');
                star.setAttribute('aria-pressed', String(active));
                const label = element('span', 'op-atlas-editor-label flex-grow-1', name);
                row.append(star, label);
                if (active) row.append(element('span', 'badge bg-secondary', t('PRIMARY')));
                const remove = button('×', t('REMOVE') + ': ' + name, () => {
                    if (multiple.required && refs.length === 1) return;
                    status.textContent = '';
                    try {
                        multiFancy.choicesInstance.removeActiveItemsByValue(ref);
                        multiple.dispatchEvent(new Event('change', {bubbles: true}));
                        const next = list.querySelector('button');
                        if (next) next.focus();
                        else multiFancy.querySelector('input:not([type="hidden"])')?.focus();
                    } catch { fallback(); }
                });
                remove.disabled = multiple.required && refs.length === 1;
                row.append(remove);
                list.append(row);
                if (ref === focusRef) focus = focusAction === 'star' ? star : remove;
            }
            list.hidden = refs.length === 0;
            if (current && !refs.some(option => option.value === current)) {
                status.replaceChildren(document.createTextNode(t('LEGACY_PRIMARY') + ' '));
                status.append(button(t('CLEAR_PRIMARY'), t('CLEAR_PRIMARY'), () => {
                    if (setPrimary('')) {
                        status.textContent = '';
                        render();
                    }
                }));
            }
            if (focus) focus.focus();
        }

        function onAssociationsChange() {
            if (busy) return;
            const now = new Set(values(multiple));
            if (primary.value && previous.has(primary.value) && !now.has(primary.value)) {
                if (!setPrimary('')) { fallback(); return; }
            }
            previous = now;
            status.textContent = '';
            render();
        }
        function onPrimaryChange() {
            if (!busy) { status.textContent = ''; render(); }
        }

        // Hide redundant controls only after the new interface is usable.
        try {
            render();
            multiFancy.after(panel);
            multiple.addEventListener('change', onAssociationsChange);
            primary.addEventListener('change', onPrimaryChange);
            primaryRow.classList.add(hiddenClass);
            chips.classList.add(hiddenClass);
            multiple.dataset.opAtlasEnhanced = 'true';
        } catch { fallback(); }
    }

    const init = () => {
        document.querySelectorAll(associationSelector).forEach(enhance);
    };
    const start = () => {
        customElements.whenDefined('joomla-field-fancy-select').then(init);
        // Joomla may defer Choices initialization until window.load.
        if (document.readyState !== 'complete') window.addEventListener('load', init, {once: true});
        document.addEventListener('joomla:updated', init);
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once: true});
    else start();
})();
