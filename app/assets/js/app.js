(function () {
  const toast = document.getElementById('toast');
  function showToast(text) {
    if (!toast) return;
    toast.textContent = text;
    toast.classList.add('visible');
    setTimeout(() => toast.classList.remove('visible'), 1600);
  }
  function autoSizeTextarea(textarea) {
    if (!textarea) return;
    textarea.style.height = 'auto';
    textarea.style.height = `${textarea.scrollHeight}px`;
  }
  function generateLineKey() {
    if (window.crypto && typeof window.crypto.randomUUID === 'function') {
      return `line_${window.crypto.randomUUID().replaceAll('-', '')}`;
    }
    return `line_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 12)}`;
  }
  function ensureLineKey(row) {
    const input = row ? row.querySelector('[data-line-key-input]') : null;
    if (input && !input.value) input.value = generateLineKey();
    return input ? input.value : '';
  }
  function lineIndexForRow(row) {
    const input = row ? row.querySelector('input[name$="[id]"]') : null;
    const match = input ? input.name.match(/^lines\[(\d+)\]/) : null;
    return match ? match[1] : null;
  }
  function lineTextarea(row) {
    return row ? row.querySelector('.script-line-text') : null;
  }
  function lineBody(row) {
    const textarea = lineTextarea(row);
    return textarea ? textarea.value : '';
  }
  function setLineBody(row, body) {
    const textarea = lineTextarea(row);
    if (!textarea) return;
    textarea.value = body || '';
    autoSizeTextarea(textarea);
    textarea.dispatchEvent(new Event('input', { bubbles: true }));
  }
  function alternateStore(row) {
    return row ? row.querySelector('[data-line-alternates-store]') : null;
  }
  function originalBodyInput(row) {
    return row ? row.querySelector('[data-line-original-body]') : null;
  }
  function hiddenInput(name, value, dataName) {
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = name;
    input.value = value == null ? '' : String(value);
    if (dataName) input.setAttribute(dataName, '');
    return input;
  }
  function alternateRecords(row, includeDeleted) {
    const store = alternateStore(row);
    if (!store) return [];
    const records = new Map();
    store.querySelectorAll('input[name*="[alternates]"]').forEach((input) => {
      const match = input.name.match(/\[alternates\]\[(\d+)\]\[(id|label|body|delete)\]/);
      if (!match) return;
      const index = match[1];
      const field = match[2];
      if (!records.has(index)) records.set(index, { id: '', label: '', body: '', delete: '0' });
      records.get(index)[field] = input.value;
    });
    return Array.from(records.values()).filter((record) => includeDeleted || record.delete !== '1');
  }
  function writeAlternateRecords(row, records) {
    const store = alternateStore(row);
    const lineIndex = lineIndexForRow(row);
    if (!store || lineIndex === null) return;
    store.innerHTML = '';
    records.forEach((record, index) => {
      const prefix = `lines[${lineIndex}][alternates][${index}]`;
      store.append(
        hiddenInput(`${prefix}[id]`, record.id || '', 'data-alt-id'),
        hiddenInput(`${prefix}[label]`, record.label || '', 'data-alt-label'),
        hiddenInput(`${prefix}[body]`, record.body || '', 'data-alt-body'),
        hiddenInput(`${prefix}[delete]`, record.delete === '1' ? '1' : '0', 'data-alt-delete')
      );
    });
    const activeCount = records.filter((record) => record.delete !== '1' && String(record.body || '').trim() !== '').length;
    const button = row.querySelector('[data-open-line-alternates]');
    if (button) {
      button.classList.toggle('has-alternates', activeCount > 0);
      button.setAttribute('data-alt-count', String(activeCount));
    }
  }

  const lineAltModal = document.querySelector('[data-line-alt-modal]');
  let activeAltRow = null;

  function modalSelectedBody() {
    if (!lineAltModal) return '';
    const selected = lineAltModal.querySelector('input[name="line-alt-selected"]:checked');
    if (!selected) return '';
    const option = selected.closest('[data-line-alt-option]');
    const body = option ? option.querySelector('[data-line-alt-body]') : null;
    return body ? body.value : '';
  }
  function applySelectedModalBody() {
    if (!activeAltRow) return;
    setLineBody(activeAltRow, modalSelectedBody());
  }
  function buildModalOption(record, optionIndex, selectedBody) {
    const isOriginal = record.type === 'original';
    const item = document.createElement('div');
    item.className = `line-alt-option${isOriginal ? ' is-original' : ''}`;
    item.setAttribute('data-line-alt-option', '');
    if (!isOriginal) item.setAttribute('data-alt-option', '');
    item.dataset.altId = record.id || '';
    item.dataset.delete = record.delete === '1' ? '1' : '0';
    if (record.delete === '1') item.hidden = true;

    const top = document.createElement('div');
    top.className = 'line-alt-option-top';
    const radioLabel = document.createElement('label');
    radioLabel.className = 'line-alt-radio';
    const radio = document.createElement('input');
    radio.type = 'radio';
    radio.name = 'line-alt-selected';
    radio.checked = record.selected === true || (record.selected === undefined && (selectedBody === record.body || (!selectedBody && isOriginal)));
    radio.addEventListener('change', applySelectedModalBody);
    const radioText = document.createElement('span');
    radioText.textContent = isOriginal ? 'Original' : 'Alternate';
    radioLabel.append(radio, radioText);
    top.append(radioLabel);

    if (!isOriginal) {
      const label = document.createElement('input');
      label.className = 'line-alt-label-input';
      label.type = 'text';
      label.placeholder = `Alternate ${optionIndex + 1}`;
      label.value = record.label || '';
      label.setAttribute('data-line-alt-label', '');
      top.append(label);
      const deleteButton = document.createElement('button');
      deleteButton.type = 'button';
      deleteButton.className = 'script-tool danger';
      deleteButton.textContent = '×';
      deleteButton.title = 'Delete alternate';
      deleteButton.setAttribute('aria-label', 'Delete alternate');
      deleteButton.addEventListener('click', () => {
        const wasSelected = radio.checked;
        item.dataset.delete = '1';
        if (record.id) {
          item.hidden = true;
        } else {
          item.remove();
        }
        if (wasSelected && lineAltModal) {
          const originalRadio = lineAltModal.querySelector('[data-line-alt-original] input[name="line-alt-selected"]');
          if (originalRadio) {
            originalRadio.checked = true;
            applySelectedModalBody();
          }
        }
      });
      top.append(deleteButton);
    }

    const textarea = document.createElement('textarea');
    textarea.className = 'line-alt-text';
    textarea.rows = 3;
    textarea.value = record.body || '';
    textarea.readOnly = isOriginal;
    textarea.setAttribute('data-line-alt-body', '');
    textarea.addEventListener('input', () => {
      autoSizeTextarea(textarea);
      if (radio.checked) applySelectedModalBody();
    });

    item.append(top, textarea);
    setTimeout(() => autoSizeTextarea(textarea), 0);
    return item;
  }
  function syncLineAlternateModal() {
    if (!lineAltModal || !activeAltRow) return;
    const records = [];
    lineAltModal.querySelectorAll('[data-alt-option]').forEach((item) => {
      const labelInput = item.querySelector('[data-line-alt-label]');
      const bodyInput = item.querySelector('[data-line-alt-body]');
      const deleted = item.dataset.delete === '1';
      const body = bodyInput ? bodyInput.value.trim() : '';
      if (!deleted && body === '') return;
      records.push({
        id: item.dataset.altId || '',
        label: labelInput ? labelInput.value.trim() : '',
        body,
        delete: deleted ? '1' : '0',
      });
    });
    writeAlternateRecords(activeAltRow, records);
  }
  function closeLineAlternateModal() {
    if (!lineAltModal) return;
    syncLineAlternateModal();
    lineAltModal.hidden = true;
    document.body.classList.remove('has-open-modal');
    activeAltRow = null;
  }
  function openLineAlternateModal(row) {
    if (!lineAltModal || !row) return;
    ensureLineKey(row);
    const originalInput = originalBodyInput(row);
    if (originalInput && !originalInput.value) {
      originalInput.value = lineBody(row);
    }
    const originalBody = originalInput ? originalInput.value : lineBody(row);
    const currentBody = lineBody(row);
    const records = alternateRecords(row, true);
    const selectedMatchesAlternate = records.some((record) => record.delete !== '1' && record.body === currentBody);
    activeAltRow = row;

    const originalSlot = lineAltModal.querySelector('[data-line-alt-original]');
    const list = lineAltModal.querySelector('[data-line-alt-list]');
    if (!originalSlot || !list) return;
    originalSlot.innerHTML = '';
    list.innerHTML = '';
    originalSlot.append(buildModalOption({ type: 'original', body: originalBody, selected: !selectedMatchesAlternate }, 0, currentBody));
    records.forEach((record, index) => {
      list.append(buildModalOption({ type: 'alternate', ...record, selected: record.delete !== '1' && record.body === currentBody }, index, currentBody));
    });
    if (!lineAltModal.querySelector('input[name="line-alt-selected"]:checked')) {
      const originalRadio = originalSlot.querySelector('input[name="line-alt-selected"]');
      if (originalRadio) originalRadio.checked = true;
    }
    lineAltModal.hidden = false;
    document.body.classList.add('has-open-modal');
    const selectedTextarea = lineAltModal.querySelector('input[name="line-alt-selected"]:checked')?.closest('[data-line-alt-option]')?.querySelector('[data-line-alt-body]');
    if (selectedTextarea) selectedTextarea.focus();
  }
  if (lineAltModal) {
    lineAltModal.querySelectorAll('[data-close-line-alternates]').forEach((button) => {
      button.addEventListener('click', closeLineAlternateModal);
    });
    const addAlternateButton = lineAltModal.querySelector('[data-add-line-alternate]');
    if (addAlternateButton) {
      addAlternateButton.addEventListener('click', () => {
        const list = lineAltModal.querySelector('[data-line-alt-list]');
        if (!list) return;
        const item = buildModalOption({ type: 'alternate', body: '' }, list.querySelectorAll('[data-alt-option]').length, '');
        list.append(item);
        const textarea = item.querySelector('[data-line-alt-body]');
        const radio = item.querySelector('input[name="line-alt-selected"]');
        if (radio) radio.checked = true;
        if (textarea) textarea.focus();
      });
    }
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && !lineAltModal.hidden) closeLineAlternateModal();
    });
  }
  document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
      const text = button.getAttribute('data-copy') || '';
      try {
        await navigator.clipboard.writeText(text);
        showToast('Copied prompt.');
      } catch (err) {
        const area = document.createElement('textarea');
        area.value = text;
        document.body.appendChild(area);
        area.select();
        document.execCommand('copy');
        area.remove();
        showToast('Copied prompt.');
      }
    });
  });

  function setRecipeField(form, fieldName, value, overwrite) {
    const field = form.querySelector(`[data-recipe-field="${fieldName}"]`);
    if (!field) return;
    if (!overwrite && String(field.value || '').trim() !== '') return;
    field.value = value || '';
    if (field.tagName === 'TEXTAREA') autoSizeTextarea(field);
    field.dispatchEvent(new Event('input', { bubbles: true }));
  }

  document.querySelectorAll('[data-exchange-recipe-form]').forEach((form) => {
    const select = form.querySelector('[data-exchange-template-select]');
    if (!select) return;
    select.addEventListener('change', () => {
      const option = select.selectedOptions && select.selectedOptions[0] ? select.selectedOptions[0] : null;
      if (!option || !option.value) return;
      const overwrite = form.getAttribute('data-has-saved-recipe') !== '1';
      setRecipeField(form, 'label', option.dataset.templateLabel || option.textContent.trim(), overwrite);
      setRecipeField(form, 'use_for', option.dataset.templateUseFor || '', overwrite);
      setRecipeField(form, 'beats', option.dataset.templateBeats || '', overwrite);
      setRecipeField(form, 'required_pivot', option.dataset.templateRequiredPivot || '', overwrite);
      setRecipeField(form, 'risk_notes', option.dataset.templateRiskNotes || '', overwrite);
      showToast('Template fields filled.');
    });
  });

  function setupDialogueEditor(dialogueEditor) {
    const form = dialogueEditor.closest('form') || document;
    const addDialogueLineButton = form.querySelector('[data-add-dialogue-line]');
    const dialogueLineTemplate = form.querySelector('[data-dialogue-line-template]') || document.getElementById('dialogue-line-template');
    if (!addDialogueLineButton || !dialogueLineTemplate) return;
    const exchangeToggle = form.querySelector('[data-exchange-group-toggle]');
    const exchangeToggleKey = 'nbb-show-exchange-groups';
    let nextDialogueIndex = dialogueEditor.querySelectorAll('[data-dialogue-row]').length;
    function autoSizeTextarea(textarea) {
      if (!textarea) return;
      textarea.style.height = 'auto';
      textarea.style.height = `${textarea.scrollHeight}px`;
    }
    function isStageDirectionSpeaker(value) {
      const normalized = String(value || '').trim().toLowerCase();
      return normalized === 'stage direction' || normalized === 'stage directions';
    }
    function updateStageDirectionState(row) {
      if (!row) return;
      const select = row.querySelector('.script-speaker-select');
      row.classList.toggle('is-stage-direction', isStageDirectionSpeaker(select ? select.value : ''));
    }
    dialogueEditor.querySelectorAll('.script-line-text').forEach(autoSizeTextarea);
    dialogueEditor.querySelectorAll('[data-dialogue-row]').forEach((row) => {
      ensureLineKey(row);
      updateStageDirectionState(row);
      writeAlternateRecords(row, alternateRecords(row, true));
    });
    dialogueEditor.addEventListener('input', (event) => {
      if (event.target.matches('.script-line-text')) {
        autoSizeTextarea(event.target);
      }
    });
    dialogueEditor.addEventListener('change', (event) => {
      if (event.target.matches('.script-speaker-select')) {
        updateStageDirectionState(event.target.closest('[data-dialogue-row]'));
      }
    });
    function buildDialogueLine() {
      const html = dialogueLineTemplate.innerHTML.replaceAll('__INDEX__', String(nextDialogueIndex));
      nextDialogueIndex += 1;
      const template = document.createElement('template');
      template.innerHTML = html.trim();
      return template.content.firstElementChild;
    }
    function setExchangeInput(row, selector, value) {
      const input = row ? row.querySelector(selector) : null;
      if (input) input.value = value || '';
    }
    function inheritExchangeAttribution(row, anchor) {
      if (!row || !anchor) return;
      const exchangeId = anchor.getAttribute('data-exchange-id') || '';
      const exchangeOrder = anchor.getAttribute('data-exchange-order') || '';
      const exchangeLabel = anchor.getAttribute('data-exchange-label') || '';
      row.setAttribute('data-exchange-id', exchangeId);
      row.setAttribute('data-exchange-order', exchangeOrder);
      row.setAttribute('data-exchange-label', exchangeLabel);
      row.classList.toggle('has-exchange-attribution', exchangeOrder !== '');
      setExchangeInput(row, '[data-exchange-id-input]', exchangeId);
      setExchangeInput(row, '[data-exchange-order-input]', exchangeOrder);
      setExchangeInput(row, '[data-exchange-label-input]', exchangeLabel);
    }
    function exchangeGroupForRow(row) {
      return row ? row.closest('[data-exchange-dialogue-group]') : null;
    }
    function cleanupExchangeGroup(group) {
      if (!group) return;
      const activeRows = Array.from(group.querySelectorAll('[data-dialogue-row]')).filter((row) => !row.classList.contains('is-deleted'));
      if (activeRows.length > 0) {
        group.classList.remove('is-empty');
        return;
      }
      const hasSavedRows = Array.from(group.querySelectorAll('[data-dialogue-row] input[name$="[id]"]')).some((input) => input.value !== 'new');
      if (hasSavedRows) {
        group.classList.add('is-empty');
      } else {
        group.remove();
      }
    }
    function setExchangeGroupsVisible(visible) {
      dialogueEditor.classList.toggle('show-exchange-groups', visible);
      if (exchangeToggle) exchangeToggle.checked = visible;
    }
    if (exchangeToggle) {
      setExchangeGroupsVisible(window.localStorage.getItem(exchangeToggleKey) === '1');
      exchangeToggle.addEventListener('change', () => {
        window.localStorage.setItem(exchangeToggleKey, exchangeToggle.checked ? '1' : '0');
        setExchangeGroupsVisible(exchangeToggle.checked);
      });
    }
    function focusDialogueLine(row) {
      const textarea = row ? row.querySelector('textarea') : null;
      if (textarea) {
        autoSizeTextarea(textarea);
        textarea.focus();
      }
    }
    function addDialogueLine(position, anchor) {
      const row = buildDialogueLine();
      const existingRows = Array.from(dialogueEditor.querySelectorAll('[data-dialogue-row]:not(.is-deleted)'));
      const inheritFrom = anchor || existingRows[existingRows.length - 1] || null;
      if (anchor && position === 'above') {
        anchor.before(row);
      } else if (anchor && position === 'below') {
        anchor.after(row);
      } else {
        const targetGroup = exchangeGroupForRow(inheritFrom);
        if (targetGroup && targetGroup.parentElement === dialogueEditor) {
          targetGroup.append(row);
        } else {
          dialogueEditor.append(row);
        }
      }
      inheritExchangeAttribution(row, inheritFrom);
      ensureLineKey(row);
      writeAlternateRecords(row, []);
      updateStageDirectionState(row);
      focusDialogueLine(row);
    }
    addDialogueLineButton.addEventListener('click', () => addDialogueLine('end'));
    dialogueEditor.addEventListener('click', (event) => {
      const alternateButton = event.target.closest('[data-open-line-alternates]');
      if (alternateButton) {
        const row = alternateButton.closest('[data-dialogue-row]');
        openLineAlternateModal(row);
        return;
      }
      const addButton = event.target.closest('[data-add-dialogue-row]');
      if (addButton) {
        const row = addButton.closest('[data-dialogue-row]');
        addDialogueLine(addButton.getAttribute('data-add-dialogue-row'), row);
        return;
      }
      const deleteButton = event.target.closest('[data-delete-dialogue-row]');
      if (deleteButton) {
        const row = deleteButton.closest('[data-dialogue-row]');
        if (!row) return;
        const group = exchangeGroupForRow(row);
        const idInput = row.querySelector('input[name$="[id]"]');
        const deleteInput = row.querySelector('[data-delete-input]');
        if (idInput && idInput.value !== 'new' && deleteInput) {
          deleteInput.value = '1';
          row.classList.add('is-deleted');
        } else {
          row.remove();
        }
        cleanupExchangeGroup(group);
      }
    });
    if (nextDialogueIndex === 0) {
      addDialogueLine('end');
    }
  }
  document.querySelectorAll('[data-dialogue-editor]').forEach(setupDialogueEditor);
})();
