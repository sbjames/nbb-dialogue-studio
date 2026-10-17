(function () {
  const toast = document.getElementById('toast');
  function showToast(text) {
    if (!toast) return;
    toast.textContent = text;
    toast.classList.add('visible');
    setTimeout(() => toast.classList.remove('visible'), 1600);
  }
  function humanizeAiAssistKey(key) {
    return String(key || '').replaceAll('_', ' ').replace(/\b\w/g, (char) => char.toUpperCase());
  }
  const aiAssistBasePlaceholders = [
    { key: 'field_value', label: 'Current field value', description: 'The current unsaved text in the field.', selected: true },
    { key: 'field_label', label: 'Field label', description: 'The human-readable field name.', selected: true },
    { key: 'goal', label: 'Goal', description: 'The run-specific change request entered in the modal.', selected: true },
    { key: 'additional_instructions', label: 'Additional instructions', description: 'Selected reusable instructions plus the ad hoc instruction.', selected: true },
    { key: 'context_block', label: 'Context block', description: 'All selected context variables rendered into one block.', selected: true },
    { key: 'output_contract', label: 'Output contract', description: 'The current output contract text, useful inside the system template.', selected: true },
  ];
  const aiAssistContextDescriptions = {
    entity_type: 'The registered entity type for the field.',
    character_name: 'The current character name.',
    character_description: 'Saved character description or core identity.',
    character_want: 'Saved character want or scene want.',
    character_need: 'Saved character need or state.',
    character_fear: 'Saved character fear.',
    character_voice: 'Saved character voice notes.',
    character_relationships: 'Scene character roles, wants, and tactics.',
    scene_title: 'The current scene title.',
    scene_summary: 'Saved scene summary.',
    scene_pressure: 'Saved scene pressure text.',
    scene_entry_state: 'Scene-entry state across participating characters.',
    scene_exit_state: 'Saved scene exit state.',
    scene_characters: 'Scene character roster and current dynamics.',
    exchange_recipe: 'Current exchange recipe text.',
    exchange_goal: 'Saved exchange summary or goal text.',
    exchange_pressure: 'Saved exchange pressure.',
    exchange_variables: 'Saved exchange variables.',
    exchange_dialogue: 'Current exchange dialogue.',
    speaker_name: 'Speaker tied to the current dialogue line.',
    current_dialogue_line: 'The current unsaved dialogue line text.',
    previous_dialogue_lines: 'Nearby previous dialogue lines.',
    next_dialogue_lines: 'Nearby next dialogue lines.',
    full_exchange_dialogue: 'The full dialogue inside the current exchange.',
    full_scene_dialogue: 'The full dialogue inside the current scene.',
    active_writing_rules: 'The active ruleset text.',
    active_recipe: 'The active scene recipe.',
    canon_notes: 'Relevant canon and reference notes.',
  };
  function aiAssistTemplatePlaceholders(allowedKeys, selectedKeys) {
    const selected = new Set((selectedKeys || []).map((key) => String(key)));
    const seen = new Set(aiAssistBasePlaceholders.map((item) => item.key));
    const contextItems = Array.from(allowedKeys || [])
      .map((key) => String(key))
      .filter((key) => !seen.has(key))
      .map((key) => ({
        key,
        label: humanizeAiAssistKey(key),
        description: aiAssistContextDescriptions[key] || `${humanizeAiAssistKey(key)} resolved from the selected context.`,
        selected: selected.has(key),
      }));
    return [...aiAssistBasePlaceholders, ...contextItems];
  }
  function renderAiAssistPlaceholderList(container, allowedKeys, selectedKeys) {
    if (!container) return;
    container.innerHTML = '';
    aiAssistTemplatePlaceholders(allowedKeys, selectedKeys).forEach((item) => {
      const article = document.createElement('article');
      article.className = 'history-item';
      const strong = document.createElement('strong');
      const code = document.createElement('code');
      code.textContent = `{{${item.key}}}`;
      strong.append(code);
      const meta = document.createElement('p');
      meta.className = 'muted';
      meta.textContent = item.selected ? 'Available in the current request.' : 'Available for this field. Add the matching context variable to use it.';
      const body = document.createElement('p');
      body.textContent = `${item.label}. ${item.description}`;
      article.append(strong, meta, body);
      container.append(article);
    });
  }
  window.NBB_AI_ASSIST_UI = {
    humanizeKey: humanizeAiAssistKey,
    renderTemplatePlaceholderList: renderAiAssistPlaceholderList,
  };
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
  function beatField(row, selector) {
    return row ? row.querySelector(selector) : null;
  }
  function ensureBeatKey(row) {
    const input = beatField(row, '[data-beat-key]');
    if (input && !input.value) input.value = `beat_${generateLineKey().replace('line_', '')}`;
    return input ? input.value : '';
  }
  function updateBeatChip(row) {
    const chip = beatField(row, '.script-beat-chip');
    if (!chip) return;
    const order = beatField(row, '[data-beat-order]')?.value || '?';
    const text = beatField(row, '[data-beat-adapted]')?.value.trim() || 'Needs a beat';
    chip.textContent = `Beat ${order} · ${text.length > 72 ? `${text.slice(0, 69)}...` : text}`;
  }
  function beatRecord(row) {
    return {
      id: Number(beatField(row, '[data-beat-id]')?.value || 0),
      exchange_beat_id: Number(beatField(row, '[data-beat-id]')?.value || 0),
      beat_key: ensureBeatKey(row),
      beat_order: Number(beatField(row, '[data-beat-order]')?.value || 0),
      row_version: Number(beatField(row, '[data-beat-row-version]')?.value || 0),
      recipe_beat: beatField(row, '[data-beat-recipe]')?.value || '',
      speaker_slot: beatField(row, '[data-beat-speaker-slot]')?.value || '',
      adapted_beat: beatField(row, '[data-beat-adapted]')?.value || '',
      is_active: 1,
    };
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
  let activeBeatProposal = null;

  function exchangeIdForRow(row) {
    return Number(row?.closest('form')?.querySelector('input[name="exchange_id"]')?.value || 0);
  }
  function setBeatStatus(message, danger) {
    const status = lineAltModal?.querySelector('[data-line-beat-status]');
    if (!status) return;
    status.textContent = message || '';
    status.classList.toggle('danger', Boolean(danger));
  }
  function populateBeatEditor(row) {
    if (!lineAltModal || !row) return;
    const record = beatRecord(row);
    lineAltModal.querySelector('[data-line-beat-number]').textContent = `Beat ${record.beat_order || '?'}`;
    lineAltModal.querySelector('[data-line-beat-adapted]').value = record.adapted_beat;
    lineAltModal.querySelector('[data-line-beat-slot]').value = record.speaker_slot;
    lineAltModal.querySelector('[data-line-beat-recipe]').textContent = record.recipe_beat || 'No recipe source. This is a tailored manual beat.';
    lineAltModal.querySelector('[data-line-beat-preview]').hidden = true;
    lineAltModal.querySelector('[data-apply-line-beat-ai]').hidden = true;
    activeBeatProposal = null;
    setBeatStatus('');
  }
  async function beatApi(action, extra) {
    const endpoint = lineAltModal?.dataset.beatApi;
    if (!endpoint) throw new Error('Beat endpoint is not configured.');
    const response = await fetch(endpoint, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify(Object.assign({ action, csrf_token: lineAltModal.dataset.beatCsrf }, extra || {})),
    });
    const json = await response.json();
    if (!response.ok || !json.ok) throw new Error(json.error || `HTTP ${response.status}`);
    return json.data || {};
  }
  function setExchangeBeatStatus(button, message, danger) {
    if (!button) return;
    let status = button.parentElement?.querySelector('[data-exchange-beat-status]');
    if (!status) {
      status = document.createElement('span');
      status.setAttribute('data-exchange-beat-status', '');
      status.className = 'muted';
      button.insertAdjacentElement('afterend', status);
    }
    status.textContent = message || '';
    status.classList.toggle('danger', Boolean(danger));
  }
  function writeSavedBeat(row, saved) {
    if (!row || !saved) return;
    const values = {
      '[data-beat-id]': saved.id,
      '[data-beat-key]': saved.beat_key,
      '[data-beat-order]': saved.beat_order,
      '[data-beat-row-version]': saved.row_version,
      '[data-beat-recipe]': saved.recipe_beat || '',
      '[data-beat-speaker-slot]': saved.speaker_slot || '',
      '[data-beat-adapted]': saved.adapted_beat || '',
    };
    Object.entries(values).forEach(([selector, value]) => {
      const input = beatField(row, selector);
      if (input) input.value = value == null ? '' : String(value);
    });
    updateBeatChip(row);
    populateBeatEditor(row);
  }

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
    populateBeatEditor(row);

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
    lineAltModal.querySelector('[data-save-line-beat]')?.addEventListener('click', async () => {
      if (!activeAltRow) return;
      const record = beatRecord(activeAltRow);
      record.adapted_beat = lineAltModal.querySelector('[data-line-beat-adapted]').value.trim();
      record.speaker_slot = lineAltModal.querySelector('[data-line-beat-slot]').value;
      setBeatStatus('Saving beat...');
      try {
        const data = await beatApi('save_beats', { exchange_id: exchangeIdForRow(activeAltRow), beats: [record], archive_missing: false });
        const saved = (data.beats || []).find((beat) => beat.beat_key === record.beat_key);
        const form = activeAltRow.closest('form');
        (data.beats || []).forEach((beat) => {
          const sibling = Array.from(form?.querySelectorAll('[data-dialogue-row]') || []).find((row) => beatField(row, '[data-beat-key]')?.value === beat.beat_key);
          if (sibling && sibling !== activeAltRow) writeSavedBeat(sibling, beat);
        });
        writeSavedBeat(activeAltRow, saved || data.beats?.[0]);
        setBeatStatus('Beat saved.');
      } catch (error) {
        setBeatStatus(error.message, true);
      }
    });
    lineAltModal.querySelector('[data-ai-rewrite-beat]')?.addEventListener('click', async () => {
      if (!activeAltRow) return;
      setBeatStatus('Generating beat preview...');
      try {
        const record = beatRecord(activeAltRow);
        const data = await beatApi('preview_ai_beats', { exchange_id: exchangeIdForRow(activeAltRow), scope: 'single', beat_key: record.beat_key, goal: lineAltModal.querySelector('[data-line-beat-adapted]').value.trim() });
        activeBeatProposal = (data.proposal || []).find((proposal) => proposal.beat_key === record.beat_key) || data.proposal?.[0];
        if (!activeBeatProposal) throw new Error('The local LLM returned no beat change.');
        const preview = lineAltModal.querySelector('[data-line-beat-preview]');
        preview.textContent = activeBeatProposal.adapted_beat || '(empty beat)';
        preview.hidden = false;
        lineAltModal.querySelector('[data-apply-line-beat-ai]').hidden = false;
        setBeatStatus('Preview ready.');
      } catch (error) {
        setBeatStatus(error.message, true);
      }
    });
    lineAltModal.querySelector('[data-apply-line-beat-ai]')?.addEventListener('click', () => {
      if (!activeBeatProposal) return;
      lineAltModal.querySelector('[data-line-beat-adapted]').value = activeBeatProposal.adapted_beat || '';
      lineAltModal.querySelector('[data-line-beat-slot]').value = activeBeatProposal.speaker_slot || '';
      lineAltModal.querySelector('[data-save-line-beat]').click();
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && !lineAltModal.hidden) closeLineAlternateModal();
    });
    document.querySelectorAll('[data-ai-rewrite-exchange-beats]').forEach((button) => {
      button.addEventListener('click', async () => {
        const exchangeId = Number(button.dataset.exchangeId || 0);
        if (!exchangeId) return;
        button.disabled = true;
        setExchangeBeatStatus(button, 'Loading beat plan...');
        try {
          const workspace = await beatApi('load', { exchange_id: exchangeId });
          setExchangeBeatStatus(button, 'Generating beat preview...');
          const preview = await beatApi('preview_ai_beats', { exchange_id: exchangeId, scope: 'exchange' });
          const proposal = preview.proposal || [];
          const summary = proposal.map((change) => `${change.operation || 'update'}: ${change.adapted_beat || change.beat_key || ''}`).join('\n');
          if (!proposal.length) {
            setExchangeBeatStatus(button, 'The local LLM returned no beat changes.', true);
            return;
          }
          setExchangeBeatStatus(button, 'Preview ready.');
          if (!window.confirm(`Apply these beat changes?\n\n${summary}`)) {
            setExchangeBeatStatus(button, 'AI beat changes were not applied.');
            return;
          }
          setExchangeBeatStatus(button, 'Applying beat changes...');
          const beats = workspace.beats || [];
          const byKey = new Map(beats.map((beat) => [beat.beat_key, beat]));
          proposal.forEach((change) => {
            const afterIndex = change.after_beat_key ? beats.findIndex((beat) => beat.beat_key === change.after_beat_key) : -1;
            if (change.operation === 'archive') {
              byKey.delete(change.beat_key);
              return;
            }
            if (change.operation === 'insert') {
              const inserted = { beat_key: `beat_${generateLineKey().replace('line_', '')}`, adapted_beat: change.adapted_beat || '', speaker_slot: change.speaker_slot || '', recipe_beat: '', is_active: 1 };
              if (afterIndex >= 0) {
                beats.splice(afterIndex + 1, 0, inserted);
              } else {
                beats.push(inserted);
              }
              return;
            }
            const beat = byKey.get(change.beat_key);
            if (!beat) return;
            Object.assign(beat, { adapted_beat: change.adapted_beat || beat.adapted_beat, speaker_slot: change.speaker_slot || beat.speaker_slot });
            if (change.operation === 'reorder' && afterIndex >= 0) {
              const currentIndex = beats.findIndex((item) => item.beat_key === beat.beat_key);
              if (currentIndex >= 0) {
                beats.splice(currentIndex, 1);
                const insertIndex = beats.findIndex((item) => item.beat_key === change.after_beat_key);
                beats.splice(insertIndex + 1, 0, beat);
              }
            }
          });
          beats.forEach((beat, index) => { beat.beat_order = index + 1; });
          await beatApi('apply_ai_beats', { exchange_id: exchangeId, beats: beats.filter((beat) => !beat.id || byKey.has(beat.beat_key)), archive_missing: true });
          window.location.reload();
        } catch (error) {
          setExchangeBeatStatus(button, error.message, true);
        } finally {
          button.disabled = false;
        }
      });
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
      const beatOrder = dialogueEditor.querySelectorAll('[data-dialogue-row]:not(.is-deleted)').length + 1;
      const html = dialogueLineTemplate.innerHTML.replaceAll('__INDEX__', String(nextDialogueIndex)).replaceAll('__BEAT_ORDER__', String(beatOrder));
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
      ensureBeatKey(row);
      const rows = Array.from(dialogueEditor.querySelectorAll('[data-dialogue-row]:not(.is-deleted)'));
      rows.forEach((item, index) => {
        const orderInput = beatField(item, '[data-beat-order]');
        if (orderInput) orderInput.value = String(index + 1);
        updateBeatChip(item);
      });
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
        if (Number(beatField(row, '[data-beat-id]')?.value || 0) > 0 && !window.confirm('Delete this line and archive its exchange beat?')) return;
        const deletedBeat = beatRecord(row);
        if (deletedBeat.id > 0) {
          deletedBeat.archive = true;
          beatApi('save_beats', { exchange_id: exchangeIdForRow(row), beats: [deletedBeat], archive_missing: false }).catch((error) => window.alert(error.message));
        }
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

  function setupAiAssist() {
    const config = window.NBB_AI_ASSIST;
    const modal = document.querySelector('[data-ai-assist-modal]');
    if (!config || !modal) return;
    const state = {
      trigger: null,
      field: null,
      target: null,
      bootstrap: null,
      compiled: null,
      snapshotHash: '',
      snapshotValue: '',
      activeRunId: null,
      busy: false,
      modelRequestId: 0,
      promptLibraryOnly: false,
      promptLibraryOnClose: null,
      promptLibraryContext: null,
      promptContextSelection: null,
      promptContextPacket: null,
    };
    const $ = (selector) => modal.querySelector(selector);
    const els = {
      title: $('[data-ai-assist-field-title]'),
      status: $('[data-ai-assist-status]'),
      prompt: $('[data-ai-assist-prompt]'),
      version: $('[data-ai-assist-version]'),
      goal: $('[data-ai-assist-goal]'),
      preset: $('[data-ai-assist-preset]'),
      contextVariables: $('[data-ai-assist-context-variables]'),
      provider: $('[data-ai-assist-provider]'),
      model: $('[data-ai-assist-model]'),
      system: $('[data-ai-assist-system-template]'),
      user: $('[data-ai-assist-user-template]'),
      contract: $('[data-ai-assist-output-contract]'),
      note: $('[data-ai-assist-change-note]'),
      instructions: $('[data-ai-assist-instructions]'),
      placeholders: $('[data-ai-assist-placeholders]'),
      context: $('[data-ai-assist-context]'),
      budget: $('[data-ai-assist-budget]'),
      compiled: $('[data-ai-assist-compiled]'),
      results: $('[data-ai-assist-results]'),
      history: $('[data-ai-assist-history]'),
      generate: $('[data-ai-assist-generate]'),
      preview: $('[data-ai-assist-preview]'),
      promptEditor: $('[data-ai-assist-prompt-editor]'),
      promptEditorStatus: $('[data-ai-assist-prompt-editor-status]'),
      editorPrompt: $('[data-ai-assist-editor-prompt]'),
      editorVersion: $('[data-ai-assist-editor-version]'),
      editorName: $('[data-ai-assist-editor-name]'),
      editorDescription: $('[data-ai-assist-editor-description]'),
      editorOutputMode: $('[data-ai-assist-editor-output-mode]'),
      promptContext: $('[data-ai-assist-prompt-context]'),
      promptContextSummary: $('[data-ai-assist-prompt-context-summary]'),
      promptContextEditor: $('[data-ai-assist-prompt-context-editor]'),
      promptContextBuilder: $('[data-ai-assist-prompt-context-builder]'),
    };
    const llmPreferenceKey = 'nbb_ai_assist_llm_selection';
    function llmPreference() {
      try {
        return JSON.parse(window.localStorage.getItem(llmPreferenceKey) || '{}') || {};
      } catch (_err) {
        return {};
      }
    }
    function saveLlmPreference() {
      if (!els.provider || !els.model) return;
      try {
        window.localStorage.setItem(llmPreferenceKey, JSON.stringify({
          providerId: els.provider.value || '',
          model: els.model.value || '',
        }));
      } catch (_err) {}
    }
    function setStatus(text, kind) {
      if (!els.status) return;
      els.status.textContent = text || '';
      els.status.className = `ai-assist-status ${kind || ''}`;
    }
    function setPromptEditorStatus(text, kind) {
      if (!els.promptEditorStatus) return;
      els.promptEditorStatus.textContent = text || '';
      els.promptEditorStatus.className = `ai-assist-status ${kind || ''}`;
    }
    function hashText(text) {
      // Synchronous non-cryptographic UI guard; server stores SHA-256 for audit.
      let hash = 2166136261;
      for (let i = 0; i < text.length; i += 1) {
        hash ^= text.charCodeAt(i);
        hash += (hash << 1) + (hash << 4) + (hash << 7) + (hash << 8) + (hash << 24);
      }
      return String(hash >>> 0);
    }
    function fieldValue() {
      return state.target ? state.target.value || '' : '';
    }
    function setFieldValue(value) {
      if (!state.target) return;
      state.target.value = value || '';
      state.target.dispatchEvent(new Event('input', { bubbles: true }));
      state.target.dispatchEvent(new Event('change', { bubbles: true }));
      autoSizeTextarea(state.target);
    }
    function targetForTrigger(trigger) {
      const label = trigger.closest('label');
      if (label) {
        const fields = Array.from(label.querySelectorAll('textarea, input[type="text"], input:not([type]), [contenteditable="true"]')).filter((field) => !field.matches('[type="hidden"], [type="password"]'));
        const before = fields.filter((field) => field.compareDocumentPosition(trigger) & Node.DOCUMENT_POSITION_FOLLOWING);
        return before[before.length - 1] || fields[0] || null;
      }
      const row = trigger.closest('[data-dialogue-row]');
      if (row) {
        return row.querySelector('.script-line-text, textarea[name$="[body]"]');
      }
      return null;
    }
    function parentContext(trigger) {
      const parent = {};
      Array.from(trigger.attributes).forEach((attr) => {
        if (attr.name.startsWith('data-ai-parent-')) {
          const key = attr.name.replace('data-ai-parent-', '').replaceAll('-', '_');
          if (attr.value && attr.value !== '__INDEX__') parent[key] = attr.value;
        }
      });
      const row = trigger.closest('[data-dialogue-row]');
      if (row) {
        const rows = Array.from(row.closest('[data-dialogue-editor]')?.querySelectorAll('[data-dialogue-row]') || []);
        const index = rows.indexOf(row);
        if (index >= 0) parent.line_index = String(index);
        const speaker = row.querySelector('.script-speaker-select');
        if (speaker) parent.speaker = speaker.value;
        const exchangeId = row.getAttribute('data-exchange-id') || row.querySelector('[data-exchange-id-input]')?.value || parent.exchange_id;
        if (exchangeId) parent.exchange_id = exchangeId;
      }
      return parent;
    }
    async function api(url, payload, method) {
      const options = { method: method || 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': config.csrfToken } };
      if (options.method !== 'GET') options.body = JSON.stringify({ csrf_token: config.csrfToken, ...payload });
      const response = await fetch(url, options);
      const json = await response.json();
      if (!json.ok) throw new Error(json.error || 'AI Assist request failed.');
      return json.data;
    }
    function populateSelect(select, rows, labelFn, valueFn, defaultValue) {
      if (!select) return;
      select.innerHTML = '';
      rows.forEach((row) => {
        const option = document.createElement('option');
        option.value = String(valueFn(row));
        option.textContent = labelFn(row);
        if (String(option.value) === String(defaultValue || '')) option.selected = true;
        select.append(option);
      });
    }
    function selectedPrompt() {
      const id = Number(els.prompt.value || 0);
      return (state.bootstrap?.prompts || []).find((prompt) => Number(prompt.id) === id) || null;
    }
    function selectedEditorPrompt() {
      const id = Number(els.editorPrompt?.value || els.prompt.value || 0);
      return (state.bootstrap?.prompts || []).find((prompt) => Number(prompt.id) === id) || null;
    }
    function selectedProvider() {
      const id = Number(els.provider.value || 0);
      return (state.bootstrap?.providers || []).find((provider) => Number(provider.id) === id) || null;
    }
    function selectedPreset() {
      const id = Number(els.preset.value || 0);
      return (state.bootstrap?.context_presets || []).find((preset) => Number(preset.id) === id) || null;
    }
    function contextLabel(key) {
      return window.NBB_AI_ASSIST_UI?.humanizeKey(key) || key.replaceAll('_', ' ').replace(/\b\w/g, (char) => char.toUpperCase());
    }
    function selectedContextKeys() {
      return Array.from(modal.querySelectorAll('[data-ai-assist-context-variable]:checked, [data-ai-assist-context-variable]:disabled')).map((input) => input.value);
    }
    function renderTemplatePlaceholders() {
      if (!els.placeholders || !state.bootstrap?.field) return;
      window.NBB_AI_ASSIST_UI?.renderTemplatePlaceholderList(els.placeholders, state.bootstrap.field.allowed_context_keys || [], selectedContextKeys());
    }
    function syncContextVariables() {
      if (!els.contextVariables || !state.bootstrap?.field) return;
      const preset = selectedPreset();
      const selected = new Set((preset?.items || []).map((item) => item.variable_key));
      els.contextVariables.innerHTML = '';
      (state.bootstrap.field.allowed_context_keys || []).forEach((key) => {
        const label = document.createElement('label');
        label.className = 'checkbox';
        const input = document.createElement('input');
        input.type = 'checkbox';
        input.value = key;
        input.checked = selected.has(key);
        input.disabled = key === 'field_value';
        input.setAttribute('data-ai-assist-context-variable', '');
        const span = document.createElement('span');
        span.textContent = contextLabel(key);
        label.append(input, span);
        els.contextVariables.append(label);
      });
      renderTemplatePlaceholders();
    }
    function syncModels() {
      const provider = selectedProvider();
      if (!provider || !els.model) return;
      const preference = llmPreference();
      const preferredModel = String(preference.providerId || '') === String(provider.id) ? String(preference.model || '').trim() : '';
      const baseModel = String(provider.model || '').trim();
      const initialModel = preferredModel || baseModel;
      populateSelect(els.model, initialModel ? [{ id: initialModel }] : [], (model) => model.id, (model) => model.id, initialModel);
      const baseUrl = String(provider.base_url || '').replace(/\/+$/, '');
      if (!/^https?:\/\/(?:127\.0\.0\.1|localhost|\[::1\]|::1)(?::\d+)?(?:\/|$)/i.test(baseUrl)) {
        saveLlmPreference();
        return;
      }
      const requestId = state.modelRequestId + 1;
      state.modelRequestId = requestId;
      fetch(`${baseUrl}/models`, { headers: { Accept: 'application/json' } })
        .then((response) => response.ok ? response.json() : Promise.reject(new Error(`HTTP ${response.status}`)))
        .then((json) => {
          if (state.modelRequestId !== requestId) return;
          const ids = Array.from(new Set((Array.isArray(json.data) ? json.data : []).map((model) => String(model.id || '').trim()).filter(Boolean)));
          if (preferredModel && !ids.includes(preferredModel)) ids.unshift(preferredModel);
          if (baseModel && !ids.includes(baseModel)) ids.unshift(baseModel);
          populateSelect(els.model, ids.map((id) => ({ id })), (model) => model.id, (model) => model.id, preferredModel || baseModel || ids[0]);
          saveLlmPreference();
        })
        .catch(() => {
          if (initialModel) populateSelect(els.model, [{ id: initialModel }], (model) => model.id, (model) => model.id, initialModel);
          saveLlmPreference();
        });
    }
    function selectedVersion() {
      const id = Number(els.version.value || 0);
      const prompt = selectedPrompt();
      const versions = prompt ? state.bootstrap.prompt_versions[prompt.id] || [] : [];
      return versions.find((version) => Number(version.id) === id) || null;
    }
    function selectedEditorVersion() {
      const id = Number(els.editorVersion?.value || els.version.value || 0);
      const prompt = selectedEditorPrompt();
      const versions = prompt ? state.bootstrap.prompt_versions[prompt.id] || [] : [];
      return versions.find((version) => Number(version.id) === id) || null;
    }
    function versionModelParams(version) {
      try {
        const params = JSON.parse(version?.model_params_json || '{}');
        return params && typeof params === 'object' && !Array.isArray(params) ? params : {};
      } catch (_err) {
        return {};
      }
    }
    function versionPromptContext(version) {
      const context = versionModelParams(version).cluster_context;
      return context && typeof context === 'object' && !Array.isArray(context) ? structuredClone(context) : null;
    }
    function defaultPromptContextSelection() {
      return {
        schema_version: 2,
        root: 'focused_exchange',
        include_paths: [
          'scene.title',
          'scene.summary',
          'scene.pressure',
          'scene.emotional_core',
          'scene.writing_style.active_rule_set.rules_text',
          'exchange_window.current.fields',
          'exchange_window.current.beats.*.adapted',
          'exchange_window.current.dialogue.lines.*.speaker',
          'exchange_window.current.dialogue.lines.*.text',
        ],
        exclude_paths: [],
        exchange_window: {
          before: { range: 'nearest', count: 1, dialogue: { line_limit_per_exchange: 3, take: 'last' } },
          current: { range: 'current', count: 1, dialogue: { line_limit_per_exchange: 5, take: 'first' } },
          after: { range: 'nearest', count: 1, dialogue: { line_limit_per_exchange: 3, take: 'first' } },
        },
      };
    }
    function renderPromptContext() {
      if (!els.promptContext) return;
      const available = state.promptLibraryOnly && String(state.field?.fieldKey || '').startsWith('cluster.');
      els.promptContext.hidden = !available;
      if (!available || !els.promptContextSummary) return;
      const context = state.promptContextSelection;
      if (context?.context_template_id) {
        const version = context.context_template_version ? ` · version ${context.context_template_version}` : '';
        els.promptContextSummary.textContent = `Saved context tree #${context.context_template_id}${version} is attached. Save a new prompt version to keep changes.`;
      } else if (context?.context_selection) {
        const selected = context.context_selection.include_paths?.length || 0;
        els.promptContextSummary.textContent = `Custom context tree attached · ${selected} selection rule${selected === 1 ? '' : 's'}. Save a new prompt version to keep changes.`;
      } else {
        els.promptContextSummary.textContent = 'No context tree is attached. The prompt will use canonical Cluster Assist context only.';
      }
    }
    function loadVersionIntoEditor(version) {
      if (!version) return;
      if (els.version) els.version.value = String(version.id);
      els.system.value = version.system_template || '';
      els.user.value = version.user_template || '';
      const lockedContract = state.bootstrap?.field?.locked_output_contract || '';
      els.contract.value = lockedContract || version.output_contract || '';
      els.contract.readOnly = Boolean(lockedContract);
      state.promptContextSelection = versionPromptContext(version);
      state.promptContextPacket = null;
      renderPromptContext();
    }
    function applyPromptLibrary(data, selectedPromptId) {
      if (!state.bootstrap) return;
      state.bootstrap.prompts = data.prompts || [];
      state.bootstrap.prompt_versions = data.prompt_versions || {};
      const promptId = Number(selectedPromptId || data.selected_prompt_id || els.prompt.value || 0);
      const fallbackPrompt = state.bootstrap.prompts.find((prompt) => Number(prompt.id) === promptId) || state.bootstrap.prompts.find((prompt) => Number(prompt.is_default) === 1) || state.bootstrap.prompts[0];
      populateSelect(els.prompt, state.bootstrap.prompts, (prompt) => prompt.name, (prompt) => prompt.id, fallbackPrompt?.id);
      syncVersions();
      renderPromptEditor();
    }
    function syncVersions() {
      const prompt = selectedPrompt();
      const versions = prompt ? state.bootstrap.prompt_versions[prompt.id] || [] : [];
      populateSelect(els.version, versions, (version) => `v${version.version_number} · ${version.status}`, (version) => version.id, prompt?.current_version_id);
      const version = selectedVersion() || versions[0];
      if (version) loadVersionIntoEditor(version);
      renderPromptEditor();
    }
    function renderPromptEditor() {
      if (!els.promptEditor || !state.bootstrap) return;
      const prompt = selectedPrompt();
      populateSelect(els.editorPrompt, state.bootstrap.prompts || [], (row) => `${row.name}${Number(row.is_default) === 1 ? ' · default' : ''}`, (row) => row.id, prompt?.id);
      const editorPrompt = selectedEditorPrompt() || prompt;
      const versions = editorPrompt ? state.bootstrap.prompt_versions[editorPrompt.id] || [] : [];
      populateSelect(els.editorVersion, versions, (row) => `v${row.version_number} · ${row.status}${Number(row.id) === Number(editorPrompt?.current_version_id) ? ' · active' : ''}`, (row) => row.id, els.version.value || editorPrompt?.current_version_id);
      if (els.editorName) els.editorName.value = editorPrompt?.name || '';
      if (els.editorDescription) els.editorDescription.value = editorPrompt?.description || '';
      if (els.editorOutputMode) els.editorOutputMode.value = editorPrompt?.output_mode || 'replacement_text';
    }
    function renderBootstrap(data) {
      state.bootstrap = data;
      els.contract.readOnly = Boolean(data.field.locked_output_contract);
      const defaultPrompt = data.prompts.find((prompt) => Number(prompt.is_default) === 1) || data.prompts[0];
      const preference = llmPreference();
      const preferredProvider = data.providers.find((provider) => String(provider.id) === String(preference.providerId || ''));
      const defaultProvider = preferredProvider || data.providers.find((provider) => Number(provider.is_default) === 1) || data.providers[0];
      populateSelect(els.prompt, data.prompts, (prompt) => prompt.name, (prompt) => prompt.id, defaultPrompt?.id);
      populateSelect(els.preset, data.context_presets, (preset) => preset.name, (preset) => preset.id, data.context_presets.find((preset) => preset.preset_key === data.field.default_context_preset)?.id);
      syncContextVariables();
      populateSelect(els.provider, data.providers, (provider) => `${provider.name} (${provider.execution_mode})`, (provider) => provider.id, defaultProvider?.id);
      data.providers.forEach((provider) => {
        const option = els.provider.querySelector(`option[value="${provider.id}"]`);
        if (option) {
          option.dataset.executionMode = provider.execution_mode;
          option.dataset.model = provider.model || '';
        }
      });
      syncModels();
      els.instructions.innerHTML = '';
      data.instruction_blocks.forEach((block) => {
        const label = document.createElement('label');
        label.className = 'checkbox';
        const input = document.createElement('input');
        input.type = 'checkbox';
        input.value = String(block.id);
        input.setAttribute('data-ai-assist-instruction', '');
        const span = document.createElement('span');
        span.textContent = block.name;
        label.append(input, span);
        els.instructions.append(label);
      });
      els.history.innerHTML = '';
      data.recent_runs.forEach((run) => {
        const item = document.createElement('article');
        item.className = 'history-item';
        item.textContent = `${run.created_at} · ${run.prompt_name} v${run.version_number} · ${run.status}${run.accepted_action ? ` · ${run.accepted_action}` : ''}`;
        els.history.append(item);
      });
      syncVersions();
      renderTemplatePlaceholders();
      renderPromptEditor();
    }
    function payloadBase() {
      const instructionIds = Array.from(modal.querySelectorAll('[data-ai-assist-instruction]:checked')).map((input) => Number(input.value));
      const contextKeys = Array.from(modal.querySelectorAll('[data-ai-assist-context-variable]:checked, [data-ai-assist-context-variable]:disabled')).map((input) => input.value);
      return {
        field_key: state.field.fieldKey,
        entity_id: state.field.entityId || null,
        parent_context: state.field.parentContext || {},
        current_value: fieldValue(),
        prompt_id: Number(els.prompt.value || 0),
        prompt_version_id: Number(els.version.value || 0),
        context_preset_id: Number(els.preset.value || 0),
        provider_profile_id: Number(els.provider.value || 0),
        model: els.model ? els.model.value || '' : '',
        context_variable_keys: contextKeys,
        output_mode: selectedPrompt()?.output_mode || 'replacement_text',
        goal: els.goal.value || '',
        ad_hoc_instruction: $('[data-ai-assist-ad-hoc]').value || '',
        instruction_block_ids: instructionIds,
        draft_prompt: {
          system_template: els.system.value || '',
          user_template: els.user.value || '',
          output_contract: els.contract.value || '',
        },
      };
    }
    function renderCompile(compiled) {
      state.compiled = compiled;
      els.context.innerHTML = '';
      compiled.context_values.forEach((value) => {
        const item = document.createElement('div');
        item.className = `ai-assist-context-item ${value.status}`;
        const title = document.createElement('strong');
        title.textContent = `${value.label} · ${value.status}${value.required ? ' · required' : ''}`;
        const pre = document.createElement('pre');
        pre.textContent = value.text || value.reason || '';
        item.append(title, pre);
        els.context.append(item);
      });
      els.budget.textContent = `${compiled.character_count} chars · approx ${compiled.approx_tokens} tokens${compiled.warnings.length ? ` · ${compiled.warnings.join(' ')}` : ''}`;
      els.compiled.textContent = JSON.stringify(compiled.messages, null, 2);
      setStatus(compiled.can_generate ? 'Request preview ready.' : 'Request preview has blocking missing context.', compiled.can_generate ? 'success' : 'danger');
    }
    async function preview() {
      setStatus('Compiling request...', '');
      renderCompile(await api(config.endpoints.compile, payloadBase()));
    }
    function renderResults(run) {
      state.activeRunId = Number(run.id);
      els.results.innerHTML = '';
      if (run.status === 'failed') {
        const error = document.createElement('div');
        error.className = 'alert alert-danger';
        error.textContent = `${run.error_code}: ${run.error_message}`;
        els.results.append(error);
        return;
      }
      (run.results || []).forEach((result) => {
        const item = document.createElement('div');
        item.className = 'ai-assist-result';
        const comparison = document.createElement('div');
        comparison.className = 'ai-assist-comparison';
        const before = document.createElement('div');
        const beforeTitle = document.createElement('strong');
        beforeTitle.textContent = 'Current';
        const beforePre = document.createElement('pre');
        beforePre.textContent = state.snapshotValue || '';
        before.append(beforeTitle, beforePre);
        const after = document.createElement('div');
        const afterTitle = document.createElement('strong');
        afterTitle.textContent = 'Result';
        const pre = document.createElement('pre');
        pre.setAttribute('data-ai-assist-result-text', '');
        pre.textContent = result.result_text;
        after.append(afterTitle, pre);
        comparison.append(before, after);
        const actions = document.createElement('div');
        actions.className = 'dialogue-actions';
        const structuredResult = Boolean(state.bootstrap?.field?.locked_output_contract);
        (structuredResult ? ['replace', 'copy', 'rejected'] : ['replace', 'append', 'prepend', 'copy', 'rejected']).forEach((action) => {
          const button = document.createElement('button');
          button.type = 'button';
          button.className = action === 'replace' ? 'btn primary' : 'btn';
          button.textContent = action === 'replace' && structuredResult ? 'Apply' : (action === 'rejected' ? 'Reject' : action[0].toUpperCase() + action.slice(1));
          button.addEventListener('click', () => applyResult(action, Number(result.result_index), result.result_text));
          actions.append(button);
        });
        const regenerate = document.createElement('button');
        regenerate.type = 'button';
        regenerate.className = 'btn';
        regenerate.textContent = 'Regenerate';
        regenerate.addEventListener('click', generate);
        actions.append(regenerate);
        item.append(comparison, actions);
        els.results.append(item);
      });
    }
    async function generate() {
      if (state.busy) return;
      state.busy = true;
      els.generate.disabled = true;
      try {
        if (!state.compiled) await preview();
        setStatus('Generating...', '');
        const providerOption = els.provider.selectedOptions[0];
        const mode = providerOption?.dataset.executionMode || 'server';
        if (mode === 'browser_local') {
          const start = await api(config.endpoints.startLocalRun, payloadBase());
          let providerResponse;
          try {
            const response = await fetch(start.local_request.url, {
              method: 'POST',
              headers: start.local_request.headers,
              body: JSON.stringify(start.local_request.body),
            });
            providerResponse = await response.json();
          } catch (err) {
            renderResults(await api(config.endpoints.completeLocalRun, { run_id: start.run_id, nonce: start.nonce, error: `LM Studio unavailable or CORS blocked: ${err.message}` }));
            return;
          }
          renderResults(await api(config.endpoints.completeLocalRun, { run_id: start.run_id, nonce: start.nonce, provider_response: providerResponse }));
        } else {
          renderResults(await api(config.endpoints.generate, payloadBase()));
        }
        setStatus('Generation complete. Apply a result or reject it.', 'success');
      } catch (err) {
        setStatus(err.message, 'danger');
      } finally {
        state.busy = false;
        els.generate.disabled = false;
      }
    }
    async function applyResult(action, index, text) {
      if (state.bootstrap?.field?.locked_output_contract && (action === 'append' || action === 'prepend')) {
        setStatus('Structured AI results can only be applied as a complete validated result.', 'danger');
        return;
      }
      if (action !== 'rejected' && state.snapshotHash !== hashText(fieldValue())) {
        const proceed = window.confirm('The field changed since generation started. Apply this result to the current field value anyway?');
        if (!proceed) return;
      }
      if (action === 'replace') setFieldValue(text);
      if (action === 'append') setFieldValue(`${fieldValue()}${fieldValue() ? '\n' : ''}${text}`);
      if (action === 'prepend') setFieldValue(`${text}${fieldValue() ? '\n' : ''}${fieldValue()}`);
      if (action === 'copy') {
        try { await navigator.clipboard.writeText(text); } catch (_err) {}
      }
      await api(config.endpoints.recordDecision, { run_id: state.activeRunId, action_taken: action, selected_result_index: index });
      setStatus(action === 'rejected' ? 'Result rejected.' : 'Decision recorded. Save the surrounding form to persist applied text.', 'success');
      if (action !== 'copy' && action !== 'rejected') {
        showToast('Applied to field. Save the form to persist.');
        close();
      }
    }
    async function saveVersion() {
      const version = selectedVersion();
      const prompt = selectedPrompt();
      if (!version || !prompt) return;
      const modelParams = versionModelParams(version);
      if (state.promptLibraryOnly && String(state.field?.fieldKey || '').startsWith('cluster.')) {
        if (state.promptContextSelection) modelParams.cluster_context = state.promptContextSelection;
        else delete modelParams.cluster_context;
      }
      const data = await api(config.endpoints.savePromptVersion, {
        prompt_id: Number(prompt.id),
        expected_current_version_id: Number(version.id),
        system_template: els.system.value,
        user_template: els.user.value,
        output_contract: els.contract.value,
        model_params: modelParams,
        change_note: els.note.value,
      });
      state.bootstrap.prompt_versions[prompt.id] = data.versions;
      prompt.current_version_id = data.version.id;
      syncVersions();
      renderPromptEditor();
      setStatus(`Saved prompt version v${data.version.version_number}.`, 'success');
      setPromptEditorStatus(`Saved prompt version v${data.version.version_number}.`, 'success');
    }
    async function managePrompt(promptAction, extraPayload) {
      if (!state.field) return null;
      const data = await api(config.endpoints.managePrompt, {
        field_key: state.field.fieldKey,
        prompt_action: promptAction,
        ...(extraPayload || {}),
      });
      applyPromptLibrary(data, extraPayload?.prompt_id);
      return data;
    }
    function openPromptEditor() {
      if (!els.promptEditor) return;
      renderPromptEditor();
      setPromptEditorStatus('', '');
      els.promptEditor.hidden = false;
      els.editorName?.focus();
    }
    function closePromptEditor() {
      if (!els.promptEditor) return;
      closePromptContext();
      els.promptEditor.hidden = true;
      if (state.promptLibraryOnly) close();
    }
    function openPromptContext() {
      if (!els.promptContextEditor || !els.promptContextBuilder || !window.NbbDynamicContext) {
        setPromptEditorStatus('The context tree editor is unavailable.', 'danger');
        return;
      }
      const context = state.promptContextSelection || {};
      const starterSelection = !context.context_template_id && !context.context_selection
        ? defaultPromptContextSelection()
        : null;
      els.promptContextEditor.hidden = false;
      window.NbbDynamicContext.mount(els.promptContextBuilder, {
        compact: false,
        endpoint: config.endpoints.contextTemplates,
        csrfToken: config.csrfToken,
        sceneId: Number(state.promptLibraryContext?.sceneId || 0),
        focusedDraftId: Number(state.promptLibraryContext?.focusedDraftId || 0),
        templateId: Number(context.context_template_id || 0),
        selectionConfig: context.context_selection || starterSelection,
        useLabel: 'Attach to prompt',
        resetConfig: defaultPromptContextSelection(),
        onUse: ({ selection, packet }) => {
          state.promptContextSelection = selection;
          state.promptContextPacket = packet;
          renderPromptContext();
          closePromptContext();
          setPromptEditorStatus('Context tree attached. Save as a new version to make it part of this prompt.', 'success');
        },
      });
    }
    function closePromptContext() {
      if (els.promptContextEditor) els.promptContextEditor.hidden = true;
    }
    function clearPromptContext() {
      state.promptContextSelection = null;
      state.promptContextPacket = null;
      renderPromptContext();
      setPromptEditorStatus('Prompt context detached. Save as a new version to keep this change.', 'success');
    }
    function resetPromptTemplate() {
      const defaultPrompt = (state.bootstrap?.prompts || []).find((prompt) => Number(prompt.is_default) === 1)
        || state.bootstrap?.prompts?.[0];
      if (!defaultPrompt) return;
      els.prompt.value = String(defaultPrompt.id);
      if (els.editorPrompt) els.editorPrompt.value = String(defaultPrompt.id);
      syncVersions();
      const versions = state.bootstrap.prompt_versions[defaultPrompt.id] || [];
      const activeVersion = versions.find((version) => Number(version.id) === Number(defaultPrompt.current_version_id)) || versions[0];
      if (activeVersion) {
        els.version.value = String(activeVersion.id);
        if (els.editorVersion) els.editorVersion.value = String(activeVersion.id);
        loadVersionIntoEditor(activeVersion);
      }
      if (els.note) els.note.value = '';
      setPromptEditorStatus('Default prompt and its active saved version restored. No changes were saved.', 'success');
    }
    async function savePromptSettings() {
      const prompt = selectedEditorPrompt();
      if (!prompt) return;
      try {
        setPromptEditorStatus('Saving prompt settings...', '');
        await managePrompt('update_prompt', {
          prompt_id: Number(prompt.id),
          name: els.editorName?.value || '',
          description: els.editorDescription?.value || '',
          output_mode: els.editorOutputMode?.value || 'replacement_text',
        });
        setPromptEditorStatus('Prompt settings saved.', 'success');
      } catch (err) {
        setPromptEditorStatus(err.message, 'danger');
      }
    }
    async function createPrompt() {
      try {
        setPromptEditorStatus('Creating prompt...', '');
        const prompt = selectedEditorPrompt() || selectedPrompt();
        const name = (els.editorName?.value || '').trim() || `New ${state.field.label || 'field'} prompt`;
        const note = (els.note?.value || '').trim() || 'Created from prompt template editor.';
        const data = await managePrompt('create_prompt', {
          name,
          description: els.editorDescription?.value || '',
          output_mode: els.editorOutputMode?.value || prompt?.output_mode || 'replacement_text',
          system_template: els.system.value || '',
          user_template: els.user.value || '',
          output_contract: els.contract.value || '',
          model_params: state.promptContextSelection ? { cluster_context: state.promptContextSelection } : {},
          change_note: note,
        });
        applyPromptLibrary(data, data.selected_prompt_id);
        setPromptEditorStatus('Prompt created.', 'success');
      } catch (err) {
        setPromptEditorStatus(err.message, 'danger');
      }
    }
    async function setDefaultPrompt() {
      const prompt = selectedEditorPrompt();
      if (!prompt) return;
      try {
        setPromptEditorStatus('Setting default prompt...', '');
        await managePrompt('set_default_prompt', { prompt_id: Number(prompt.id) });
        setPromptEditorStatus('Default prompt updated.', 'success');
      } catch (err) {
        setPromptEditorStatus(err.message, 'danger');
      }
    }
    async function setCurrentVersion() {
      const prompt = selectedEditorPrompt();
      const version = selectedEditorVersion();
      if (!prompt || !version) return;
      try {
        setPromptEditorStatus('Selecting active version...', '');
        await managePrompt('set_current_version', { prompt_id: Number(prompt.id), version_id: Number(version.id) });
        if (els.prompt) els.prompt.value = String(prompt.id);
        if (els.version) els.version.value = String(version.id);
        loadVersionIntoEditor(version);
        setPromptEditorStatus(`v${version.version_number} is now active.`, 'success');
      } catch (err) {
        setPromptEditorStatus(err.message, 'danger');
      }
    }
    async function deletePrompt() {
      const prompt = selectedEditorPrompt();
      if (!prompt || !window.confirm(`Delete prompt "${prompt.name}" from this field? Existing run history will remain.`)) return;
      try {
        setPromptEditorStatus('Deleting prompt...', '');
        await managePrompt('archive_prompt', { prompt_id: Number(prompt.id) });
        setPromptEditorStatus('Prompt deleted from this field.', 'success');
      } catch (err) {
        setPromptEditorStatus(err.message, 'danger');
      }
    }
    async function deleteVersion() {
      const prompt = selectedEditorPrompt();
      const version = selectedEditorVersion();
      if (!prompt || !version || !window.confirm(`Delete version v${version.version_number}? Existing run history will remain.`)) return;
      try {
        setPromptEditorStatus('Deleting version...', '');
        await managePrompt('archive_version', { prompt_id: Number(prompt.id), version_id: Number(version.id) });
        setPromptEditorStatus('Version deleted.', 'success');
      } catch (err) {
        setPromptEditorStatus(err.message, 'danger');
      }
    }
    async function testProvider() {
      try {
        const result = await api(config.endpoints.testProvider, { provider_profile_id: Number(els.provider.value || 0) });
        setStatus(result.success ? 'Provider connection OK.' : `${result.error_code}: ${result.error_message}`, result.success ? 'success' : 'danger');
      } catch (err) {
        setStatus(err.message, 'danger');
      }
    }
    async function openPromptLibrary(options) {
      const fieldKey = String(options?.fieldKey || '').trim();
      if (!fieldKey) throw new Error('A Cluster Assist prompt field is required.');
      const label = String(options?.label || fieldKey).trim();
      state.trigger = options?.trigger || null;
      state.target = null;
      state.field = { fieldKey, label, entityId: '', parentContext: {} };
      state.snapshotHash = hashText('');
      state.snapshotValue = '';
      state.compiled = null;
      state.activeRunId = null;
      state.promptLibraryOnly = true;
      state.promptLibraryOnClose = typeof options?.onClose === 'function' ? options.onClose : null;
      state.promptLibraryContext = {
        sceneId: Number(options?.sceneId || 0),
        focusedDraftId: Number(options?.focusedDraftId || 0),
      };
      state.promptContextSelection = null;
      state.promptContextPacket = null;
      modal.classList.add('is-cluster-prompt-library');
      els.title.textContent = label;
      els.results.innerHTML = '';
      els.context.innerHTML = '';
      els.compiled.textContent = '';
      els.goal.value = '';
      if (els.note) els.note.value = '';
      modal.hidden = false;
      document.body.classList.add('has-open-modal');
      try {
        const params = new URLSearchParams({ field_key: fieldKey, entity_id: '' });
        renderBootstrap(await api(`${config.endpoints.bootstrap}?${params.toString()}`, {}, 'GET'));
        const editorTitle = document.getElementById('ai-assist-prompt-editor-title');
        if (editorTitle) editorTitle.textContent = `${label} prompts`;
        openPromptEditor();
        setPromptEditorStatus('Edit the templates sent to the LLM, then save changes as a new version.', 'success');
      } catch (err) {
        if (els.promptEditor) els.promptEditor.hidden = false;
        setPromptEditorStatus(err.message, 'danger');
      }
    }
    async function open(trigger) {
      state.promptLibraryOnly = false;
      state.promptLibraryOnClose = null;
      state.promptLibraryContext = null;
      state.promptContextSelection = null;
      state.promptContextPacket = null;
      closePromptContext();
      modal.classList.remove('is-cluster-prompt-library');
      const editorTitle = document.getElementById('ai-assist-prompt-editor-title');
      if (editorTitle) editorTitle.textContent = 'Template editor';
      state.trigger = trigger;
      state.target = targetForTrigger(trigger);
      if (!state.target) return;
      state.field = {
        fieldKey: trigger.dataset.aiFieldKey,
        label: trigger.dataset.aiFieldLabel || trigger.dataset.aiFieldKey,
        entityId: trigger.dataset.aiEntityId || '',
        parentContext: parentContext(trigger),
      };
      state.snapshotHash = hashText(fieldValue());
      state.snapshotValue = fieldValue();
      state.compiled = null;
      state.activeRunId = null;
      els.title.textContent = state.field.label;
      els.results.innerHTML = '';
      els.context.innerHTML = '';
      els.compiled.textContent = '';
      els.goal.value = '';
      setStatus('Loading prompt library...', '');
      modal.hidden = false;
      document.body.classList.add('has-open-modal');
      try {
        const params = new URLSearchParams({ field_key: state.field.fieldKey, entity_id: state.field.entityId || '' });
        renderBootstrap(await api(`${config.endpoints.bootstrap}?${params.toString()}`, {}, 'GET'));
        setStatus(`Current unsaved value loaded (${fieldValue().length} chars).`, 'success');
        els.goal.focus();
      } catch (err) {
        setStatus(err.message, 'danger');
      }
    }
    function close() {
      modal.hidden = true;
      if (els.promptEditor) els.promptEditor.hidden = true;
      modal.classList.remove('is-cluster-prompt-library');
      const promptLibraryOnly = state.promptLibraryOnly;
      const onClose = state.promptLibraryOnClose;
      state.promptLibraryOnly = false;
      state.promptLibraryOnClose = null;
      state.promptLibraryContext = null;
      state.promptContextSelection = null;
      state.promptContextPacket = null;
      if (!document.querySelector('.ai-cluster-assist:not([hidden])')) document.body.classList.remove('has-open-modal');
      state.trigger?.focus?.();
      if (promptLibraryOnly && onClose) Promise.resolve(onClose()).catch(() => {});
    }
    document.addEventListener('click', (event) => {
      const trigger = event.target.closest('[data-ai-assist-trigger]');
      if (trigger) {
        event.preventDefault();
        open(trigger);
      }
    });
    modal.querySelectorAll('[data-ai-assist-close]').forEach((button) => button.addEventListener('click', close));
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && !modal.hidden) {
        if (els.promptContextEditor && !els.promptContextEditor.hidden) {
          event.preventDefault();
          event.stopImmediatePropagation();
          closePromptContext();
          return;
        }
        if (state.promptLibraryOnly) {
          event.preventDefault();
          event.stopImmediatePropagation();
        }
        close();
      }
    });
    els.prompt.addEventListener('change', syncVersions);
    els.version.addEventListener('change', () => loadVersionIntoEditor(selectedVersion()));
    els.preset.addEventListener('change', syncContextVariables);
    els.contextVariables?.addEventListener('change', renderTemplatePlaceholders);
    els.provider.addEventListener('change', syncModels);
    els.model?.addEventListener('change', saveLlmPreference);
    els.preview.addEventListener('click', preview);
    els.generate.addEventListener('click', generate);
    $('[data-ai-assist-save-version]').addEventListener('click', saveVersion);
    $('[data-ai-assist-test-provider]').addEventListener('click', testProvider);
    $('[data-ai-assist-open-prompt-editor]')?.addEventListener('click', openPromptEditor);
    $('[data-ai-assist-close-prompt-editor]')?.addEventListener('click', closePromptEditor);
    $('[data-ai-assist-open-prompt-context]')?.addEventListener('click', openPromptContext);
    $('[data-ai-assist-close-prompt-context]')?.addEventListener('click', closePromptContext);
    $('[data-ai-assist-clear-prompt-context]')?.addEventListener('click', clearPromptContext);
    $('[data-ai-assist-reset-prompt-template]')?.addEventListener('click', resetPromptTemplate);
    $('[data-ai-assist-editor-save-settings]')?.addEventListener('click', savePromptSettings);
    $('[data-ai-assist-editor-new-prompt]')?.addEventListener('click', createPrompt);
    $('[data-ai-assist-editor-set-default]')?.addEventListener('click', setDefaultPrompt);
    $('[data-ai-assist-editor-use-version]')?.addEventListener('click', setCurrentVersion);
    $('[data-ai-assist-editor-delete-prompt]')?.addEventListener('click', deletePrompt);
    $('[data-ai-assist-editor-delete-version]')?.addEventListener('click', deleteVersion);
    els.editorPrompt?.addEventListener('change', () => {
      if (els.prompt) els.prompt.value = els.editorPrompt.value;
      syncVersions();
    });
    els.editorVersion?.addEventListener('change', () => loadVersionIntoEditor(selectedEditorVersion()));
    window.NbbAiPromptLibrary = { open: openPromptLibrary };
  }
  function setupAiAssistBatches() {
    const config = window.NBB_AI_ASSIST;
    if (!config || !document.querySelector('[data-ai-assist-modal]')) return;
    if (document.getElementById('sister-app-shell')) return;
    const containerSelector = '#write .active-scene-editor, #characters details.item-detail, #scenes .stacked-card, #exchanges .compact-form, #dialogue .dialogue-edit-form, #dialogue [data-dialogue-editor]';
    const containers = Array.from(document.querySelectorAll(containerSelector)).filter((container) => !container.closest('[data-ai-assist-modal]'));
    const modal = ensureBatchModal();
    const state = {
      fields: [],
      bootstrapCache: new Map(),
      providerId: '',
      modelRequestId: 0,
      busy: false,
    };

    function hashText(text) {
      let hash = 2166136261;
      for (let i = 0; i < text.length; i += 1) {
        hash ^= text.charCodeAt(i);
        hash += (hash << 1) + (hash << 4) + (hash << 7) + (hash << 8) + (hash << 24);
      }
      return String(hash >>> 0);
    }

    function targetForTrigger(trigger) {
      const label = trigger.closest('label');
      if (!label) return null;
      const fields = Array.from(label.querySelectorAll('textarea, input[type="text"], input:not([type]), [contenteditable="true"]')).filter((field) => !field.matches('[type="hidden"], [type="password"]'));
      const before = fields.filter((field) => field.compareDocumentPosition(trigger) & Node.DOCUMENT_POSITION_FOLLOWING);
      return before[before.length - 1] || fields[0] || null;
    }

    function parentContext(trigger) {
      const parent = {};
      Array.from(trigger.attributes).forEach((attr) => {
        if (!attr.name.startsWith('data-ai-parent-')) return;
        const key = attr.name.replace('data-ai-parent-', '').replaceAll('-', '_');
        if (attr.value && attr.value !== '__INDEX__') parent[key] = attr.value;
      });
      const row = trigger.closest('[data-dialogue-row]');
      if (row) {
        const rows = Array.from(row.closest('[data-dialogue-editor]')?.querySelectorAll('[data-dialogue-row]') || []);
        const index = rows.indexOf(row);
        if (index >= 0) parent.line_index = String(index);
        const speaker = row.querySelector('.script-speaker-select');
        if (speaker) parent.speaker = speaker.value;
        const exchangeId = row.getAttribute('data-exchange-id') || row.querySelector('[data-exchange-id-input]')?.value || parent.exchange_id;
        if (exchangeId) parent.exchange_id = exchangeId;
      }
      return parent;
    }

    async function api(url, payload, method) {
      const options = { method: method || 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': config.csrfToken } };
      if (options.method !== 'GET') options.body = JSON.stringify({ csrf_token: config.csrfToken, ...payload });
      const response = await fetch(url, options);
      const json = await response.json();
      if (!json.ok) throw new Error(json.error || 'AI Assist request failed.');
      return json.data;
    }

    function $(selector) {
      return modal.querySelector(selector);
    }

    function setBatchStatus(text, kind) {
      const status = $('[data-ai-batch-status]');
      if (!status) return;
      status.textContent = text || '';
      status.className = `ai-assist-status ${kind || ''}`;
    }

    function containerTitle(container) {
      const summary = container.querySelector(':scope > summary');
      if (summary) return summary.textContent.trim();
      const heading = container.querySelector('h1, h2, h3, .section-header h2');
      return heading ? heading.textContent.trim() : 'Section';
    }

    function fieldRows(container) {
      return Array.from(container.querySelectorAll('[data-ai-assist-trigger]'))
        .map((trigger, index) => ({ trigger, target: targetForTrigger(trigger), index }))
        .filter((row) => row.target && !row.target.disabled && !row.target.readOnly)
        .map((row) => ({
          trigger: row.trigger,
          target: row.target,
          label: row.trigger.getAttribute('data-ai-field-label') || `Field ${row.index + 1}`,
          fieldKey: row.trigger.dataset.aiFieldKey || '',
          entityId: row.trigger.dataset.aiEntityId || '',
          parentContext: parentContext(row.trigger),
          snapshotHash: hashText(row.target.value || ''),
        }))
        .filter((row) => row.fieldKey);
    }

    function setFieldValue(field, value) {
      field.value = value || '';
      field.dispatchEvent(new Event('input', { bubbles: true }));
      field.dispatchEvent(new Event('change', { bubbles: true }));
      autoSizeTextarea(field);
    }

    function ensureBatchModal() {
      let existing = document.querySelector('[data-ai-batch-modal]');
      if (existing) return existing;
      existing = document.createElement('div');
      existing.className = 'ai-assist-modal ai-assist-batch-modal';
      existing.setAttribute('data-ai-batch-modal', '');
      existing.setAttribute('role', 'dialog');
      existing.setAttribute('aria-modal', 'true');
      existing.setAttribute('aria-labelledby', 'ai-batch-title');
      existing.hidden = true;
      existing.innerHTML = `
        <section class="ai-assist-dialog ai-assist-batch-dialog">
          <header class="ai-assist-header">
            <div>
              <p class="eyebrow">AI Section Assist</p>
              <h2 id="ai-batch-title" data-ai-batch-title>Section</h2>
            </div>
            <button type="button" class="btn subtle" data-ai-batch-close aria-label="Close AI Section Assist">Close</button>
          </header>
          <div class="ai-assist-status" data-ai-batch-status></div>
          <div class="ai-assist-grid">
            <section class="ai-assist-section">
              <h3>Fields</h3>
              <div class="ai-assist-checklist" data-ai-batch-fields></div>
            </section>
            <section class="ai-assist-section">
              <h3>Run</h3>
              <label>Goal / What should change?
                <textarea rows="4" data-ai-batch-goal placeholder="Generate strong, usable replacements for the selected fields."></textarea>
              </label>
              <label>Provider
                <select data-ai-batch-provider></select>
              </label>
              <label>Model
                <select data-ai-batch-model></select>
              </label>
              <div class="dialogue-actions">
                <button type="button" class="btn primary" data-ai-batch-generate>Generate selected fields</button>
                <button type="button" class="btn" data-ai-batch-close>Cancel</button>
              </div>
            </section>
            <section class="ai-assist-section wide">
              <h3>Results</h3>
              <div data-ai-batch-results></div>
            </section>
          </div>
        </section>`;
      document.body.append(existing);
      existing.querySelectorAll('[data-ai-batch-close]').forEach((button) => button.addEventListener('click', closeBatch));
      existing.querySelector('[data-ai-batch-provider]')?.addEventListener('change', syncBatchModels);
      existing.querySelector('[data-ai-batch-generate]')?.addEventListener('click', generateBatch);
      document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !existing.hidden) closeBatch();
      });
      return existing;
    }

    function populateSelect(select, rows, labelFn, valueFn, defaultValue) {
      if (!select) return;
      select.innerHTML = '';
      rows.forEach((row) => {
        const option = document.createElement('option');
        option.value = String(valueFn(row));
        option.textContent = labelFn(row);
        if (String(option.value) === String(defaultValue || '')) option.selected = true;
        select.append(option);
      });
    }

    async function bootstrapFor(field) {
      const key = `${field.fieldKey}:${field.entityId || ''}`;
      if (state.bootstrapCache.has(key)) return state.bootstrapCache.get(key);
      const params = new URLSearchParams({ field_key: field.fieldKey, entity_id: field.entityId || '' });
      const data = await api(`${config.endpoints.bootstrap}?${params.toString()}`, {}, 'GET');
      state.bootstrapCache.set(key, data);
      return data;
    }

    function syncBatchModels() {
      const providerSelect = $('[data-ai-batch-provider]');
      const modelSelect = $('[data-ai-batch-model]');
      state.providerId = providerSelect?.value || '';
      const selected = providerSelect?.selectedOptions[0];
      const baseModel = String(selected?.dataset.model || '').trim();
      const baseUrl = String(selected?.dataset.baseUrl || '').replace(/\/+$/, '');
      populateSelect(modelSelect, baseModel ? [{ id: baseModel }] : [], (model) => model.id, (model) => model.id, baseModel);
      if (!/^https?:\/\/(?:127\.0\.0\.1|localhost|\[::1\]|::1)(?::\d+)?(?:\/|$)/i.test(baseUrl)) return;
      const requestId = state.modelRequestId + 1;
      state.modelRequestId = requestId;
      fetch(`${baseUrl}/models`, { headers: { Accept: 'application/json' } })
        .then((response) => response.ok ? response.json() : Promise.reject(new Error(`HTTP ${response.status}`)))
        .then((json) => {
          if (state.modelRequestId !== requestId) return;
          const ids = Array.from(new Set((Array.isArray(json.data) ? json.data : []).map((model) => String(model.id || '').trim()).filter(Boolean)));
          if (baseModel && !ids.includes(baseModel)) ids.unshift(baseModel);
          populateSelect(modelSelect, ids.map((id) => ({ id })), (model) => model.id, (model) => model.id, baseModel || ids[0]);
        })
        .catch(() => {
          if (baseModel) populateSelect(modelSelect, [{ id: baseModel }], (model) => model.id, (model) => model.id, baseModel);
        });
    }

    function defaultPrompt(bootstrap) {
      return (bootstrap.prompts || []).find((prompt) => Number(prompt.is_default) === 1) || (bootstrap.prompts || [])[0] || null;
    }

    function defaultVersion(bootstrap, prompt) {
      const versions = prompt ? bootstrap.prompt_versions[prompt.id] || [] : [];
      return versions.find((version) => Number(version.id) === Number(prompt.current_version_id)) || versions[0] || null;
    }

    function defaultPreset(bootstrap) {
      return (bootstrap.context_presets || []).find((preset) => preset.preset_key === bootstrap.field.default_context_preset) || (bootstrap.context_presets || [])[0] || null;
    }

    function payloadFor(field, bootstrap) {
      const prompt = defaultPrompt(bootstrap);
      const version = defaultVersion(bootstrap, prompt);
      const preset = defaultPreset(bootstrap);
      if (!prompt || !version || !preset) throw new Error(`${field.label} is missing a prompt, version, or context preset.`);
      return {
        field_key: field.fieldKey,
        entity_id: field.entityId || null,
        parent_context: field.parentContext || {},
        current_value: field.target.value || '',
        prompt_id: Number(prompt.id),
        prompt_version_id: Number(version.id),
        context_preset_id: Number(preset.id),
        provider_profile_id: Number(state.providerId || 0),
        model: $('[data-ai-batch-model]')?.value || '',
        context_variable_keys: Array.from(new Set(['field_value', ...(preset.items || []).map((item) => item.variable_key)])),
        output_mode: prompt.output_mode || 'replacement_text',
        goal: $('[data-ai-batch-goal]')?.value || '',
        ad_hoc_instruction: 'Return replacement text for this field only.',
        instruction_block_ids: [],
        draft_prompt: {
          system_template: version.system_template || '',
          user_template: version.user_template || '',
          output_contract: version.output_contract || '',
        },
      };
    }

    function resultFromRun(run) {
      if (run.status === 'failed') throw new Error(`${run.error_code}: ${run.error_message}`);
      const result = (run.results || [])[0];
      if (!result || !String(result.result_text || '').trim()) throw new Error('Provider returned no usable text.');
      return { runId: Number(run.id), resultIndex: Number(result.result_index || 0), text: String(result.result_text || '').trim() };
    }

    async function generateOne(field) {
      const bootstrap = await bootstrapFor(field);
      const provider = (bootstrap.providers || []).find((item) => Number(item.id) === Number(state.providerId));
      if (!provider) throw new Error('Selected provider is not available.');
      const payload = payloadFor(field, bootstrap);
      if (String(provider.execution_mode) === 'browser_local') {
        const start = await api(config.endpoints.startLocalRun, payload);
        let providerResponse;
        try {
          const response = await fetch(start.local_request.url, {
            method: 'POST',
            headers: start.local_request.headers,
            body: JSON.stringify(start.local_request.body),
          });
          providerResponse = await response.json();
        } catch (err) {
          const failed = await api(config.endpoints.completeLocalRun, { run_id: start.run_id, nonce: start.nonce, error: `LM Studio unavailable or CORS blocked: ${err.message}` });
          return resultFromRun(failed);
        }
        return resultFromRun(await api(config.endpoints.completeLocalRun, { run_id: start.run_id, nonce: start.nonce, provider_response: providerResponse }));
      }
      return resultFromRun(await api(config.endpoints.generate, payload));
    }

    function renderFields(fields) {
      const list = $('[data-ai-batch-fields]');
      if (!list) return;
      list.innerHTML = '';
      fields.forEach((field, index) => {
        const label = document.createElement('label');
        label.className = 'checkbox ai-batch-field-row';
        const input = document.createElement('input');
        input.type = 'checkbox';
        input.value = String(index);
        input.checked = true;
        input.setAttribute('data-ai-batch-field', '');
        const span = document.createElement('span');
        span.textContent = `${field.label} · ${field.fieldKey}`;
        label.append(input, span);
        list.append(label);
      });
    }

    function renderResult(field, text, statusText, kind) {
      const list = $('[data-ai-batch-results]');
      if (!list) return;
      const item = document.createElement('article');
      item.className = `ai-assist-result ai-batch-result${kind === 'danger' ? ' danger' : ''}`;
      item.setAttribute('data-ai-batch-result', '');
      const title = document.createElement('strong');
      title.textContent = field.label;
      const status = document.createElement('p');
      status.className = 'muted';
      status.textContent = statusText || '';
      const pre = document.createElement('pre');
      pre.textContent = text || '';
      item.append(title, status, pre);
      list.append(item);
    }

    async function generateBatch() {
      if (state.busy) return;
      const selected = Array.from(modal.querySelectorAll('[data-ai-batch-field]:checked')).map((input) => state.fields[Number(input.value)]).filter(Boolean);
      if (!selected.length) {
        setBatchStatus('Select at least one field.', 'danger');
        return;
      }
      state.busy = true;
      const button = $('[data-ai-batch-generate]');
      if (button) button.disabled = true;
      const results = $('[data-ai-batch-results]');
      if (results) results.innerHTML = '';
      setBatchStatus(`Generating ${selected.length} fields...`, '');
      try {
        for (const field of selected) {
          try {
            if (field.snapshotHash !== hashText(field.target.value || '')) {
              throw new Error('Field changed after this batch opened. Close and reopen the batch.');
            }
            const result = await generateOne(field);
            setFieldValue(field.target, result.text);
            await api(config.endpoints.recordDecision, { run_id: result.runId, action_taken: 'replace', selected_result_index: result.resultIndex });
            renderResult(field, result.text, 'Applied to field. Save the surrounding form to persist.', 'success');
          } catch (err) {
            renderResult(field, '', err.message, 'danger');
          }
        }
        setBatchStatus('Batch complete. Review the fields, then save the form to persist.', 'success');
      } finally {
        state.busy = false;
        if (button) button.disabled = false;
      }
    }

    async function openBatch(container) {
      state.fields = fieldRows(container);
      if (state.fields.length < 2) return;
      $('[data-ai-batch-title]').textContent = containerTitle(container);
      $('[data-ai-batch-results]').innerHTML = '';
      $('[data-ai-batch-goal]').value = '';
      renderFields(state.fields);
      setBatchStatus('Loading providers...', '');
      modal.hidden = false;
      document.body.classList.add('has-open-modal');
      try {
        const bootstrap = await bootstrapFor(state.fields[0]);
        const providers = bootstrap.providers || [];
        const defaultProvider = providers.find((provider) => provider.execution_mode === 'browser_local') || providers.find((provider) => Number(provider.is_default) === 1) || providers[0];
        const providerSelect = $('[data-ai-batch-provider]');
        populateSelect(providerSelect, providers, (provider) => `${provider.name} (${provider.execution_mode})`, (provider) => provider.id, defaultProvider?.id);
        providers.forEach((provider) => {
          const option = providerSelect?.querySelector(`option[value="${provider.id}"]`);
          if (!option) return;
          option.dataset.executionMode = provider.execution_mode;
          option.dataset.model = provider.model || '';
          option.dataset.baseUrl = provider.base_url || '';
        });
        syncBatchModels();
        setBatchStatus(`${state.fields.length} fields ready.`, 'success');
        $('[data-ai-batch-goal]')?.focus();
      } catch (err) {
        setBatchStatus(err.message, 'danger');
      }
    }

    function closeBatch() {
      modal.hidden = true;
      document.body.classList.remove('has-open-modal');
    }

    function addBatchButton(container) {
      if (container.dataset.aiBatchEnhanced === '1') return;
      const rows = fieldRows(container);
      if (rows.length < 2) return;
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'btn ai-batch-trigger';
      button.setAttribute('data-ai-batch-trigger', '');
      button.textContent = `AI Generate section (${rows.length})`;
      button.addEventListener('click', () => openBatch(container));
      const wrapper = document.createElement('div');
      wrapper.className = 'ai-batch-toolbar';
      wrapper.append(button);
      const target = container.querySelector('.section-header, :scope > summary') || container;
      if (target === container && container.matches('form')) {
        container.prepend(wrapper);
      } else if (target.classList?.contains('section-header')) {
        target.append(wrapper);
      } else {
        target.after(wrapper);
      }
      container.dataset.aiBatchEnhanced = '1';
    }

    containers.forEach(addBatchButton);
  }

  setupAiAssist();
  setupAiAssistBatches();
})();
