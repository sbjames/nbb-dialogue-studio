(function () {
  function showToast(text) {
    const toast = document.getElementById('toast');
    if (!toast) return;
    toast.textContent = text;
    toast.classList.add('visible');
    setTimeout(() => toast.classList.remove('visible'), 1600);
  }

  function copyText(text) {
    function fallbackCopy() {
      const fallback = document.createElement('textarea');
      fallback.value = text;
      fallback.setAttribute('readonly', '');
      fallback.style.position = 'fixed';
      fallback.style.top = '-1000px';
      document.body.append(fallback);
      fallback.select();
      document.execCommand('copy');
      fallback.remove();
    }

    if (navigator.clipboard && navigator.clipboard.writeText) {
      return navigator.clipboard.writeText(text).catch(() => {
        fallbackCopy();
      });
    }

    fallbackCopy();
    return Promise.resolve();
  }

  function setupExchangeRecipeForms(root) {
    const scope = root && root.querySelectorAll ? root : document;

    function setFieldValue(form, fieldName, value, overwrite) {
      const field = form.querySelector(`[name="${fieldName}"]`);
      if (!field) return;
      if (!overwrite && String(field.value || '').trim() !== '') return;
      field.value = value || '';
      field.dispatchEvent(new Event('input', { bubbles: true }));
      field.dispatchEvent(new Event('change', { bubbles: true }));
    }

    scope.querySelectorAll('[data-exchange-recipe-form]').forEach((form) => {
      if (form.dataset.exchangeRecipeEnhanced === '1') return;
      form.dataset.exchangeRecipeEnhanced = '1';
      const select = form.querySelector('[data-exchange-template-select]');
      if (!select) return;

      select.addEventListener('change', () => {
        const option = select.options[select.selectedIndex];
        if (!option || !select.value) return;
        const overwrite = form.dataset.hasSavedRecipe !== '1';
        setFieldValue(form, 'label', option.dataset.templateLabel || option.textContent.trim(), overwrite);
        setFieldValue(form, 'category', option.dataset.templateCategory || 'exchange_recipe', overwrite);
        setFieldValue(form, 'ui_prefix', option.dataset.templateUiPrefix || '', overwrite);
        setFieldValue(form, 'tone_intensity', option.dataset.templateToneIntensity || '', overwrite);
        setFieldValue(form, 'scene_modes', option.dataset.templateSceneModes || '', overwrite);
        setFieldValue(form, 'use_for', option.dataset.templateUseFor || '', overwrite);
        setFieldValue(form, 'beats', option.dataset.templateBeats || '', overwrite);
        setFieldValue(form, 'required_pivot', option.dataset.templateRequiredPivot || '', overwrite);
        setFieldValue(form, 'comedy_engine', option.dataset.templateComedyEngine || '', overwrite);
        setFieldValue(form, 'default_a_act', option.dataset.templateDefaultAAct || '', overwrite);
        setFieldValue(form, 'default_b_response', option.dataset.templateDefaultBResponse || '', overwrite);
        setFieldValue(form, 'risk_notes', option.dataset.templateRiskNotes || '', overwrite);
        showToast('Template fields filled.');
      });
    });
  }

  function setupSisterAiAssistFields(root) {
    if (!window.NBB_AI_ASSIST || !document.querySelector('[data-ai-assist-modal]')) return;
    const scope = root && root.querySelectorAll ? root : document;
    const fields = scope.querySelectorAll('textarea, input:not([type]), input[type="text"]');

    function terminalName(name) {
      const matches = String(name || '').match(/\[([^\]]+)\]$/);
      return matches ? matches[1] : String(name || '');
    }

    function hiddenValue(form, name) {
      return form?.querySelector(`input[name="${name}"]`)?.value || '';
    }

    function positiveId(value) {
      const text = String(value || '').trim();
      return /^\d+$/.test(text) && Number(text) > 0 ? text : '';
    }

    function selectedCharacterId(field) {
      const row = field.closest('[data-scene-character-row]');
      return row?.querySelector('[data-scene-character-select]')?.value || '';
    }

    function lineIndex(field) {
      const match = String(field.name || '').match(/^lines\[(\d+)\]/);
      if (match) return match[1];
      const row = field.closest('[data-dialogue-row]');
      const editor = row?.closest('[data-dialogue-editor]');
      if (!row || !editor) return '';
      return String(Array.from(editor.querySelectorAll('[data-dialogue-row]')).indexOf(row));
    }

    function speaker(field) {
      const row = field.closest('[data-dialogue-row]');
      return row?.querySelector('.script-speaker-select')?.value || row?.querySelector('[name$="[speaker]"]')?.value || '';
    }

    function labelText(label, fallback) {
      if (!label) return fallback;
      const clone = label.cloneNode(true);
      clone.querySelectorAll('input, textarea, select, button').forEach((node) => node.remove());
      return clone.textContent.trim() || fallback;
    }

    function inferField(field) {
      const form = field.closest('form');
      const action = hiddenValue(form, 'action');
      const name = terminalName(field.name);
      const sceneId = positiveId(hiddenValue(form, 'scene_id') || hiddenValue(form, 'id') || new URLSearchParams(window.location.search).get('scene_id'));
      const exchangeId = positiveId(hiddenValue(form, 'exchange_id') || field.closest('[data-exchange-id]')?.getAttribute('data-exchange-id'));
      const characterId = positiveId(selectedCharacterId(field));
      const hasExchangeContext = exchangeId !== '' || action.toLowerCase().includes('exchange');
      const isDialogueLine = field.classList.contains('script-line-text') || String(field.name || '').match(/^lines\[\d+\]\[body\]$/);
      const meta = { fieldKey: 'note.content', entityId: '', parent: {}, label: '' };
      if (sceneId) meta.parent.scene_id = sceneId;
      if (exchangeId) meta.parent.exchange_id = exchangeId;

      if (isDialogueLine) {
        meta.fieldKey = 'dialogue.text';
        meta.parent.line_index = lineIndex(field);
        const rowSpeaker = speaker(field);
        if (rowSpeaker) meta.parent.speaker = rowSpeaker;
        meta.label = 'Dialogue line';
        return meta;
      }

      if (name === 'summary') {
        meta.fieldKey = hasExchangeContext ? 'exchange.summary' : 'scene.summary';
        meta.entityId = hasExchangeContext ? exchangeId : sceneId;
      } else if (name === 'pressure') {
        meta.fieldKey = 'scene.pressure';
        meta.entityId = sceneId;
      } else if (name === 'local_pressure' || name === 'song_pressure') {
        meta.fieldKey = 'exchange.pressure';
        meta.entityId = exchangeId;
      } else if (name === 'emotional_core') {
        meta.fieldKey = hasExchangeContext ? 'exchange.pressure' : 'scene.emotional_core';
        meta.entityId = hasExchangeContext ? exchangeId : sceneId;
      } else if (name === 'exit_state') {
        meta.fieldKey = hasExchangeContext ? 'exchange.summary' : 'scene.exit_state';
        meta.entityId = hasExchangeContext ? exchangeId : sceneId;
      } else if (name === 'song_trigger') {
        meta.fieldKey = 'scene.song_trigger';
        meta.entityId = sceneId;
      } else if (name === 'public_witnesses') {
        meta.fieldKey = hasExchangeContext ? 'exchange.summary' : 'scene.public_witnesses';
        meta.entityId = hasExchangeContext ? exchangeId : sceneId;
      } else if (['scene_want', 'current_want', 'central_want'].includes(name)) {
        meta.fieldKey = characterId ? 'character.want' : 'note.content';
        meta.entityId = characterId;
      } else if (['current_state', 'turning_point'].includes(name)) {
        meta.fieldKey = characterId ? 'character.state' : 'note.content';
        meta.entityId = characterId;
      } else if (['core_identity', 'description'].includes(name)) {
        meta.fieldKey = 'character.description';
        meta.entityId = characterId;
      } else if (['voice_notes'].includes(name)) {
        meta.fieldKey = 'character.voice';
        meta.entityId = characterId;
      } else if (['do_not_write'].includes(name)) {
        meta.fieldKey = 'character.boundaries';
        meta.entityId = characterId;
      } else if (['use_for', 'beats', 'required_pivot', 'tailored_beats', 'pressure_path', 'risk_notes', 'default_a_act', 'default_b_response'].includes(name)) {
        meta.fieldKey = hasExchangeContext ? 'exchange.recipe' : 'recipe.content';
        meta.entityId = hasExchangeContext ? exchangeId : '';
      } else if (['dramatic_function', 'musical_style', 'chord_language', 'per_song_instructions', 'rhyme_palette'].includes(name)) {
        meta.fieldKey = 'recipe.content';
      } else if (['obstacle', 'leverage_notes', 'tactic', 'raw_capture', 'organized_notes', 'open_questions', 'decisions_text', 'source_prompt', 'notes', 'placement_note', 'evidence_object', 'deadline', 'hook_phrase', 'tempo_feel', 'label'].includes(name)) {
        meta.fieldKey = hasExchangeContext ? 'exchange.summary' : 'note.content';
        meta.entityId = hasExchangeContext ? exchangeId : '';
      } else {
        meta.fieldKey = field.tagName.toLowerCase() === 'textarea' ? 'note.content' : '';
      }

      const label = field.closest('label');
      meta.label = labelText(label, meta.fieldKey.replace('.', ' '));
      return meta;
    }

    function shouldEnhance(field) {
      if (field.dataset.aiAssistEnhanced === '1' || field.closest('[data-ai-assist-modal]')) return false;
      if (field.disabled || field.readOnly || field.type === 'hidden' || field.type === 'password') return false;
      const name = terminalName(field.name);
      if (!name || ['csrf_token', 'action', 'id', 'scene_id', 'exchange_id', 'song_id', 'recipe_id', 'version_id', 'slug', 'status', 'search', 'tags'].includes(name)) return false;
      return Boolean(field.closest('label'));
    }

    function enhance(field) {
      if (!shouldEnhance(field)) return;
      const meta = inferField(field);
      if (!meta.fieldKey) return;
      const label = field.closest('label');
      if (!label || label.querySelector('[data-ai-assist-trigger]')) return;
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'ai-assist-trigger sister-ai-assist-trigger';
      button.textContent = 'AI Assist';
      button.setAttribute('data-ai-assist-trigger', '');
      button.setAttribute('data-ai-field-key', meta.fieldKey);
      button.setAttribute('data-ai-field-label', meta.label);
      button.setAttribute('aria-label', `AI Assist for ${meta.label}`);
      button.setAttribute('data-testid', `sister-ai-assist-${meta.fieldKey.replace(/[^a-z0-9]+/gi, '-')}`);
      if (meta.entityId) button.setAttribute('data-ai-entity-id', meta.entityId);
      Object.entries(meta.parent).forEach(([key, value]) => {
        if (value !== '') button.setAttribute(`data-ai-parent-${key.replaceAll('_', '-')}`, String(value));
      });
      field.dataset.aiAssistEnhanced = '1';
      if (field.classList.contains('script-line-text')) {
        const controls = field.closest('[data-dialogue-row]')?.querySelector('.script-line-controls');
        if (controls && !controls.querySelector('[data-ai-assist-trigger]')) {
          button.classList.add('script-tool', 'script-ai-tool');
          button.textContent = 'AI';
          button.title = `AI Assist for ${meta.label}`;
          controls.prepend(button);
          return;
        }
      }
      label.append(button);
    }

    fields.forEach(enhance);
  }

  function setupSisterAiAssistBatches(root) {
    const config = window.NBB_AI_ASSIST;
    if (!config || !document.querySelector('[data-ai-assist-modal]')) return;
    const scope = root && root.querySelectorAll ? root : document;
    const containerSelector = '.scene-setup-section, .scene-character-card, [data-exchange-recipe-form], [data-dialogue-editor], [data-brainstorming-editor]';
    const containers = [
      ...(scope.matches && scope.matches(containerSelector) ? [scope] : []),
      ...Array.from(scope.querySelectorAll(containerSelector)),
    ];
    const modal = ensureBatchModal();
    const state = {
      container: null,
      fields: [],
      bootstrapCache: new Map(),
      providerId: '',
      modelRequestId: 0,
      activeConfigIndex: 0,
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
      if (label) {
        const targets = Array.from(label.querySelectorAll('textarea, input[type="text"], input:not([type])')).filter((field) => !field.matches('[type="hidden"], [type="password"]'));
        const before = targets.filter((field) => field.compareDocumentPosition(trigger) & Node.DOCUMENT_POSITION_FOLLOWING);
        return before[before.length - 1] || targets[0] || null;
      }
      const row = trigger.closest('[data-dialogue-row]');
      return row?.querySelector('.script-line-text, textarea[name$="[body]"]') || null;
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
        const editor = row.closest('[data-dialogue-editor]');
        const rows = Array.from(editor?.querySelectorAll('[data-dialogue-row]') || []);
        const index = rows.indexOf(row);
        if (index >= 0) parent.line_index = String(index);
        const speakerSelect = row.querySelector('.script-speaker-select');
        if (speakerSelect) parent.speaker = speakerSelect.value;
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

    function modalQuery(selector) {
      return modal.querySelector(selector);
    }

    function setBatchStatus(text, kind) {
      const status = modalQuery('[data-ai-batch-status]');
      if (!status) return;
      status.textContent = text || '';
      status.className = `ai-assist-status ${kind || ''}`;
    }

    function containerTitle(container) {
      const summary = container.querySelector(':scope > summary');
      if (summary) return summary.textContent.trim();
      const heading = container.querySelector('h1, h2, h3, legend');
      return heading ? heading.textContent.trim() : 'Section';
    }

    function fieldLabel(trigger, index) {
      return trigger.getAttribute('data-ai-field-label') || trigger.getAttribute('aria-label') || `Field ${index + 1}`;
    }

    function fieldRows(container) {
      return Array.from(container.querySelectorAll('[data-ai-assist-trigger]'))
        .map((trigger, index) => ({ trigger, target: targetForTrigger(trigger), index }))
        .filter((row) => row.target && !row.target.disabled && !row.target.readOnly)
        .map((row) => ({
          trigger: row.trigger,
          target: row.target,
          label: fieldLabel(row.trigger, row.index),
          fieldKey: row.trigger.dataset.aiFieldKey || '',
          entityId: row.trigger.dataset.aiEntityId || '',
          parentContext: parentContext(row.trigger),
          snapshot: row.target.value || '',
          snapshotHash: hashText(row.target.value || ''),
        }))
        .filter((row) => row.fieldKey);
    }

    function setFieldValue(field, value) {
      field.value = value || '';
      field.dispatchEvent(new Event('input', { bubbles: true }));
      field.dispatchEvent(new Event('change', { bubbles: true }));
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
            <button type="button" class="btn ghost ai-assist-close" data-ai-batch-close aria-label="Close AI Section Assist">Close</button>
          </header>
          <div class="ai-assist-status" data-ai-batch-status></div>
          <div class="ai-assist-grid">
            <section class="ai-assist-section">
              <h3>Fields</h3>
              <div class="ai-assist-checklist" data-ai-batch-fields></div>
            </section>
            <section class="ai-assist-section">
              <h3>Run</h3>
              <label class="field">Goal / What should change?
                <textarea rows="4" data-ai-batch-goal placeholder="Generate strong, usable replacements for the selected fields."></textarea>
              </label>
              <label class="field">Provider
                <select data-ai-batch-provider></select>
              </label>
              <label class="field">Model
                <select data-ai-batch-model></select>
              </label>
              <div class="dialogue-actions">
                <button type="button" class="btn primary" data-ai-batch-generate>Generate selected fields</button>
                <button type="button" class="btn" data-ai-batch-close>Cancel</button>
              </div>
            </section>
            <section class="ai-assist-section wide ai-batch-builder">
              <h3>Prompt builder</h3>
              <label class="field">Configure field
                <select data-ai-batch-config-field></select>
              </label>
              <div class="ai-batch-builder-grid">
                <label class="field">Prompt
                  <select data-ai-batch-prompt></select>
                </label>
                <label class="field">Version
                  <select data-ai-batch-version></select>
                </label>
                <label class="field">Context preset
                  <select data-ai-batch-preset></select>
                </label>
              </div>
              <div class="field">
                <span>Context variables</span>
                <div class="ai-assist-checklist compact" data-ai-batch-context-variables></div>
              </div>
              <div class="field">
                <span>Reusable instructions</span>
                <div class="ai-assist-checklist compact" data-ai-batch-instructions></div>
              </div>
              <label class="field">Ad hoc instruction
                <textarea rows="3" data-ai-batch-ad-hoc>Return replacement text for this field only.</textarea>
              </label>
              <div class="field">
                <span>Substitution strings</span>
                <div class="history-list compact-history" data-ai-batch-placeholders></div>
              </div>
              <div class="ai-batch-builder-grid">
                <label class="field">System template<textarea rows="6" data-ai-batch-system-template></textarea></label>
                <label class="field">User template<textarea rows="7" data-ai-batch-user-template></textarea></label>
              </div>
              <label class="field">Output contract<textarea rows="3" data-ai-batch-output-contract></textarea></label>
              <label class="field">Change note<input data-ai-batch-change-note placeholder="What changed in this section-specific prompt version?"></label>
              <div class="dialogue-actions">
                <button type="button" class="btn" data-ai-batch-preview>Preview configured request</button>
                <button type="button" class="btn" data-ai-batch-save-version>Save as new version</button>
              </div>
            </section>
            <section class="ai-assist-section wide">
              <h3>Compiled request</h3>
              <p class="muted" data-ai-batch-budget></p>
              <div class="ai-assist-context-list" data-ai-batch-context></div>
              <pre data-ai-batch-compiled></pre>
            </section>
            <section class="ai-assist-section wide">
              <h3>Recent runs</h3>
              <div class="history-list compact-history" data-ai-batch-history></div>
            </section>
            <section class="ai-assist-section wide">
              <h3>Results</h3>
              <div data-ai-batch-results></div>
            </section>
          </div>
        </section>`;
      document.body.append(existing);
      existing.querySelectorAll('[data-ai-batch-close]').forEach((button) => {
        button.addEventListener('click', closeBatch);
      });
      existing.querySelector('[data-ai-batch-provider]')?.addEventListener('change', syncBatchModels);
      existing.querySelector('[data-ai-batch-generate]')?.addEventListener('click', generateBatch);
      existing.querySelector('[data-ai-batch-config-field]')?.addEventListener('change', syncActiveConfigField);
      existing.querySelector('[data-ai-batch-prompt]')?.addEventListener('change', syncBatchPrompt);
      existing.querySelector('[data-ai-batch-version]')?.addEventListener('change', syncBatchVersionFromSelect);
      existing.querySelector('[data-ai-batch-preset]')?.addEventListener('change', syncBatchPreset);
      existing.querySelector('[data-ai-batch-context-variables]')?.addEventListener('change', () => {
        const field = activeConfigField();
        if (!field?.batchConfig) return;
        persistActiveConfigControls();
        bootstrapFor(field)
          .then((bootstrap) => renderBatchPlaceholders(field, bootstrap, field.batchConfig))
          .catch((err) => setBatchStatus(err.message, 'danger'));
      });
      existing.querySelector('[data-ai-batch-preview]')?.addEventListener('click', previewBatchPrompt);
      existing.querySelector('[data-ai-batch-save-version]')?.addEventListener('click', saveBatchPromptVersion);
      document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !existing.hidden) closeBatch();
      });
      return existing;
    }

    function populateSelect(select, rows, labelFn, valueFn, defaultValue) {
      if (!select) return;
      select.innerHTML = '';
      rows.forEach((row, index) => {
        const option = document.createElement('option');
        option.value = String(valueFn(row, index));
        option.textContent = labelFn(row);
        if (String(option.value) === String(defaultValue || '')) option.selected = true;
        select.append(option);
      });
    }

    async function bootstrapFor(field) {
      const cacheKey = `${field.fieldKey}:${field.entityId || ''}`;
      if (state.bootstrapCache.has(cacheKey)) return state.bootstrapCache.get(cacheKey);
      const params = new URLSearchParams({ field_key: field.fieldKey, entity_id: field.entityId || '' });
      const data = await api(`${config.endpoints.bootstrap}?${params.toString()}`, {}, 'GET');
      state.bootstrapCache.set(cacheKey, data);
      return data;
    }

    function syncBatchModels() {
      const providerSelect = modalQuery('[data-ai-batch-provider]');
      const modelSelect = modalQuery('[data-ai-batch-model]');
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

    function renderFieldChecklist(fields) {
      const list = modalQuery('[data-ai-batch-fields]');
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

    function ensureBatchResultCard(field) {
      const list = modalQuery('[data-ai-batch-results]');
      if (!list) return null;
      let item = list.querySelector(`[data-ai-batch-result="${CSS.escape(field.batchId)}"]`);
      if (!item) {
        item = document.createElement('article');
        item.className = 'ai-assist-result ai-batch-result';
        item.setAttribute('data-ai-batch-result', field.batchId);
        const title = document.createElement('strong');
        title.textContent = field.label;
        const status = document.createElement('p');
        status.className = 'muted';
        status.setAttribute('data-ai-batch-result-status', '');
        const body = document.createElement('div');
        body.setAttribute('data-ai-batch-result-body', '');
        item.append(title, status, body);
        list.append(item);
      }
      return item;
    }

    function renderBatchError(field, message) {
      const item = ensureBatchResultCard(field);
      if (!item) return;
      item.classList.add('danger');
      const status = item.querySelector('[data-ai-batch-result-status]');
      const body = item.querySelector('[data-ai-batch-result-body]');
      if (status) status.textContent = message || '';
      if (body) {
        body.innerHTML = '';
        const pre = document.createElement('pre');
        pre.setAttribute('data-ai-batch-result-text', '');
        pre.textContent = '';
        body.append(pre);
      }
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

    function contextLabel(key) {
      return String(key || '').replaceAll('_', ' ').replace(/\b\w/g, (char) => char.toUpperCase());
    }

    function versionsForPrompt(bootstrap, promptId) {
      return bootstrap.prompt_versions?.[promptId] || bootstrap.prompt_versions?.[String(promptId)] || [];
    }

    function promptById(bootstrap, promptId) {
      return (bootstrap.prompts || []).find((prompt) => Number(prompt.id) === Number(promptId)) || null;
    }

    function versionById(bootstrap, promptId, versionId) {
      return versionsForPrompt(bootstrap, promptId).find((version) => Number(version.id) === Number(versionId)) || null;
    }

    function presetById(bootstrap, presetId) {
      return (bootstrap.context_presets || []).find((preset) => Number(preset.id) === Number(presetId)) || null;
    }

    function providerById(bootstrap, providerId) {
      return (bootstrap.providers || []).find((provider) => Number(provider.id) === Number(providerId)) || null;
    }

    function activeConfigField() {
      return state.fields[state.activeConfigIndex] || state.fields[0] || null;
    }

    function renderBatchPlaceholders(field, bootstrap, configData) {
      const list = modalQuery('[data-ai-batch-placeholders]');
      if (!list) return;
      window.NBB_AI_ASSIST_UI?.renderTemplatePlaceholderList(list, bootstrap.field.allowed_context_keys || [], configData.contextKeys || []);
    }

    function renderBatchHistory(bootstrap) {
      const list = modalQuery('[data-ai-batch-history]');
      if (!list) return;
      list.innerHTML = '';
      (bootstrap.recent_runs || []).forEach((run) => {
        const item = document.createElement('article');
        item.className = 'history-item';
        item.textContent = `${run.created_at} · ${run.prompt_name} v${run.version_number} · ${run.status}${run.accepted_action ? ` · ${run.accepted_action}` : ''}`;
        list.append(item);
      });
      if (!list.childElementCount) {
        const empty = document.createElement('p');
        empty.className = 'muted';
        empty.textContent = 'No recent runs for this field yet.';
        list.append(empty);
      }
    }

    function mergeRecentRun(field, bootstrap, run) {
      const prompt = promptById(bootstrap, field.batchConfig?.promptId);
      const version = versionById(bootstrap, field.batchConfig?.promptId, field.batchConfig?.versionId);
      const provider = providerById(bootstrap, state.providerId);
      const record = {
        id: Number(run.id),
        created_at: run.created_at || 'Just now',
        prompt_name: prompt?.name || field.label,
        version_number: version?.version_number || '?',
        provider_name: provider?.name || '',
        status: run.status || 'succeeded',
        accepted_action: run.accepted_action || null,
      };
      const existing = (bootstrap.recent_runs || []).filter((item) => Number(item.id) !== Number(record.id));
      bootstrap.recent_runs = [record, ...existing].slice(0, 8);
    }

    async function ensureFieldConfig(field) {
      const bootstrap = await bootstrapFor(field);
      if (field.batchConfig) return field.batchConfig;
      const prompt = defaultPrompt(bootstrap);
      const version = defaultVersion(bootstrap, prompt);
      const preset = defaultPreset(bootstrap);
      if (!prompt || !version || !preset) throw new Error(`${field.label} is missing a prompt, version, or context preset.`);
      field.batchConfig = {
        promptId: Number(prompt.id),
        versionId: Number(version.id),
        presetId: Number(preset.id),
        contextKeys: Array.from(new Set(['field_value', ...(preset.items || []).map((item) => item.variable_key)])),
        instructionBlockIds: [],
        adHocInstruction: 'Return replacement text for this field only.',
        systemTemplate: version.system_template || '',
        userTemplate: version.user_template || '',
        outputContract: version.output_contract || '',
        changeNote: '',
      };
      return field.batchConfig;
    }

    function persistActiveConfigControls() {
      const field = activeConfigField();
      if (!field?.batchConfig) return;
      const configData = field.batchConfig;
      configData.promptId = Number(modalQuery('[data-ai-batch-prompt]')?.value || configData.promptId || 0);
      configData.versionId = Number(modalQuery('[data-ai-batch-version]')?.value || configData.versionId || 0);
      configData.presetId = Number(modalQuery('[data-ai-batch-preset]')?.value || configData.presetId || 0);
      configData.contextKeys = Array.from(modal.querySelectorAll('[data-ai-batch-context-variable]:checked, [data-ai-batch-context-variable]:disabled')).map((input) => input.value);
      configData.instructionBlockIds = Array.from(modal.querySelectorAll('[data-ai-batch-instruction]:checked')).map((input) => Number(input.value));
      configData.adHocInstruction = modalQuery('[data-ai-batch-ad-hoc]')?.value || '';
      configData.systemTemplate = modalQuery('[data-ai-batch-system-template]')?.value || '';
      configData.userTemplate = modalQuery('[data-ai-batch-user-template]')?.value || '';
      configData.outputContract = modalQuery('[data-ai-batch-output-contract]')?.value || '';
      configData.changeNote = modalQuery('[data-ai-batch-change-note]')?.value || '';
    }

    function renderContextVariables(field, bootstrap, configData) {
      const list = modalQuery('[data-ai-batch-context-variables]');
      if (!list) return;
      list.innerHTML = '';
      const selected = new Set(configData.contextKeys || []);
      (bootstrap.field.allowed_context_keys || []).forEach((key) => {
        const label = document.createElement('label');
        label.className = 'checkbox';
        const input = document.createElement('input');
        input.type = 'checkbox';
        input.value = key;
        input.checked = selected.has(key);
        input.disabled = key === 'field_value';
        input.setAttribute('data-ai-batch-context-variable', '');
        const span = document.createElement('span');
        span.textContent = contextLabel(key);
        label.append(input, span);
        list.append(label);
      });
    }

    function renderInstructionBlocks(bootstrap, configData) {
      const list = modalQuery('[data-ai-batch-instructions]');
      if (!list) return;
      list.innerHTML = '';
      const selected = new Set((configData.instructionBlockIds || []).map(Number));
      (bootstrap.instruction_blocks || []).forEach((block) => {
        const label = document.createElement('label');
        label.className = 'checkbox';
        const input = document.createElement('input');
        input.type = 'checkbox';
        input.value = String(block.id);
        input.checked = selected.has(Number(block.id));
        input.setAttribute('data-ai-batch-instruction', '');
        const span = document.createElement('span');
        span.textContent = block.name;
        label.append(input, span);
        list.append(label);
      });
    }

    async function renderBatchPromptBuilder() {
      const field = activeConfigField();
      if (!field) return;
      const bootstrap = await bootstrapFor(field);
      const configData = await ensureFieldConfig(field);
      const prompt = promptById(bootstrap, configData.promptId) || defaultPrompt(bootstrap);
      if (prompt && Number(prompt.id) !== Number(configData.promptId)) configData.promptId = Number(prompt.id);
      const versions = prompt ? versionsForPrompt(bootstrap, prompt.id) : [];
      let version = versionById(bootstrap, configData.promptId, configData.versionId) || defaultVersion(bootstrap, prompt) || versions[0];
      if (version && Number(version.id) !== Number(configData.versionId)) {
        configData.versionId = Number(version.id);
        configData.systemTemplate = version.system_template || '';
        configData.userTemplate = version.user_template || '';
        configData.outputContract = version.output_contract || '';
      }
      const preset = presetById(bootstrap, configData.presetId) || defaultPreset(bootstrap);
      if (preset && Number(preset.id) !== Number(configData.presetId)) configData.presetId = Number(preset.id);

      populateSelect(modalQuery('[data-ai-batch-config-field]'), state.fields, (row) => `${row.label} (${row.fieldKey})`, (_row, index) => index, state.activeConfigIndex);
      populateSelect(modalQuery('[data-ai-batch-prompt]'), bootstrap.prompts || [], (row) => row.name, (row) => row.id, configData.promptId);
      populateSelect(modalQuery('[data-ai-batch-version]'), versions, (row) => `v${row.version_number} · ${row.status}`, (row) => row.id, configData.versionId);
      populateSelect(modalQuery('[data-ai-batch-preset]'), bootstrap.context_presets || [], (row) => row.name, (row) => row.id, configData.presetId);
      renderContextVariables(field, bootstrap, configData);
      renderInstructionBlocks(bootstrap, configData);
      renderBatchPlaceholders(field, bootstrap, configData);
      renderBatchHistory(bootstrap);
      modalQuery('[data-ai-batch-ad-hoc]').value = configData.adHocInstruction || '';
      modalQuery('[data-ai-batch-system-template]').value = configData.systemTemplate || '';
      modalQuery('[data-ai-batch-user-template]').value = configData.userTemplate || '';
      modalQuery('[data-ai-batch-output-contract]').value = configData.outputContract || '';
      modalQuery('[data-ai-batch-change-note]').value = configData.changeNote || '';
      modalQuery('[data-ai-batch-budget]').textContent = '';
      modalQuery('[data-ai-batch-context]').innerHTML = '';
      modalQuery('[data-ai-batch-compiled]').textContent = '';
    }

    async function syncActiveConfigField() {
      persistActiveConfigControls();
      state.activeConfigIndex = Number(modalQuery('[data-ai-batch-config-field]')?.value || 0);
      try {
        await renderBatchPromptBuilder();
      } catch (err) {
        setBatchStatus(err.message, 'danger');
      }
    }

    async function syncBatchPrompt() {
      try {
        const field = activeConfigField();
        if (!field) return;
        const bootstrap = await bootstrapFor(field);
        const configData = await ensureFieldConfig(field);
        configData.promptId = Number(modalQuery('[data-ai-batch-prompt]')?.value || 0);
        const prompt = promptById(bootstrap, configData.promptId);
        const version = defaultVersion(bootstrap, prompt);
        if (version) {
          configData.versionId = Number(version.id);
          configData.systemTemplate = version.system_template || '';
          configData.userTemplate = version.user_template || '';
          configData.outputContract = version.output_contract || '';
        }
        await renderBatchPromptBuilder();
      } catch (err) {
        setBatchStatus(err.message, 'danger');
      }
    }

    async function syncBatchVersionFromSelect() {
      try {
        const field = activeConfigField();
        if (!field) return;
        const bootstrap = await bootstrapFor(field);
        const configData = await ensureFieldConfig(field);
        configData.versionId = Number(modalQuery('[data-ai-batch-version]')?.value || 0);
        const version = versionById(bootstrap, configData.promptId, configData.versionId);
        if (version) {
          configData.systemTemplate = version.system_template || '';
          configData.userTemplate = version.user_template || '';
          configData.outputContract = version.output_contract || '';
        }
        await renderBatchPromptBuilder();
      } catch (err) {
        setBatchStatus(err.message, 'danger');
      }
    }

    async function syncBatchPreset() {
      try {
        const field = activeConfigField();
        if (!field) return;
        const bootstrap = await bootstrapFor(field);
        const configData = await ensureFieldConfig(field);
        configData.presetId = Number(modalQuery('[data-ai-batch-preset]')?.value || 0);
        const preset = presetById(bootstrap, configData.presetId);
        configData.contextKeys = Array.from(new Set(['field_value', ...((preset?.items || []).map((item) => item.variable_key))]));
        await renderBatchPromptBuilder();
      } catch (err) {
        setBatchStatus(err.message, 'danger');
      }
    }

    function payloadFor(field, bootstrap) {
      const configData = field.batchConfig;
      const prompt = promptById(bootstrap, configData.promptId);
      const version = versionById(bootstrap, configData.promptId, configData.versionId);
      const preset = presetById(bootstrap, configData.presetId);
      if (!prompt || !version || !preset) throw new Error(`${field.label} is missing a prompt, version, or context preset.`);
      const contextKeys = Array.from(new Set(['field_value', ...(configData.contextKeys || [])]));
      return {
        field_key: field.fieldKey,
        entity_id: field.entityId || null,
        parent_context: field.parentContext || {},
        current_value: field.target.value || '',
        prompt_id: Number(prompt.id),
        prompt_version_id: Number(version.id),
        context_preset_id: Number(preset.id),
        provider_profile_id: Number(state.providerId || 0),
        model: modalQuery('[data-ai-batch-model]')?.value || '',
        context_variable_keys: contextKeys,
        output_mode: prompt.output_mode || 'replacement_text',
        goal: modalQuery('[data-ai-batch-goal]')?.value || '',
        ad_hoc_instruction: configData.adHocInstruction || '',
        instruction_block_ids: configData.instructionBlockIds || [],
        draft_prompt: {
          system_template: configData.systemTemplate || '',
          user_template: configData.userTemplate || '',
          output_contract: configData.outputContract || '',
        },
      };
    }

    function renderCompiled(compiled) {
      const context = modalQuery('[data-ai-batch-context]');
      if (context) {
        context.innerHTML = '';
        (compiled.context_values || []).forEach((value) => {
          const item = document.createElement('div');
          item.className = `ai-assist-context-item ${value.status}`;
          const title = document.createElement('strong');
          title.textContent = `${value.label} · ${value.status}${value.required ? ' · required' : ''}`;
          const pre = document.createElement('pre');
          pre.textContent = value.text || value.reason || '';
          item.append(title, pre);
          context.append(item);
        });
      }
      modalQuery('[data-ai-batch-budget]').textContent = `${compiled.character_count} chars · approx ${compiled.approx_tokens} tokens${compiled.warnings?.length ? ` · ${compiled.warnings.join(' ')}` : ''}`;
      modalQuery('[data-ai-batch-compiled]').textContent = JSON.stringify(compiled.messages || [], null, 2);
    }

    async function previewBatchPrompt() {
      try {
        const field = activeConfigField();
        if (!field) return;
        persistActiveConfigControls();
        setBatchStatus(`Compiling ${field.label} request...`, '');
        const bootstrap = await bootstrapFor(field);
        await ensureFieldConfig(field);
        const compiled = await api(config.endpoints.compile, payloadFor(field, bootstrap));
        renderCompiled(compiled);
        setBatchStatus(compiled.can_generate ? `${field.label} request preview ready.` : `${field.label} has blocking missing context.`, compiled.can_generate ? 'success' : 'danger');
      } catch (err) {
        setBatchStatus(err.message, 'danger');
      }
    }

    async function saveBatchPromptVersion() {
      try {
        const field = activeConfigField();
        if (!field) return;
        persistActiveConfigControls();
        const bootstrap = await bootstrapFor(field);
        const configData = await ensureFieldConfig(field);
        const data = await api(config.endpoints.savePromptVersion, {
          prompt_id: Number(configData.promptId),
          expected_current_version_id: Number(configData.versionId),
          system_template: configData.systemTemplate || '',
          user_template: configData.userTemplate || '',
          output_contract: configData.outputContract || '',
          change_note: configData.changeNote || '',
        });
        bootstrap.prompt_versions[configData.promptId] = data.versions;
        const prompt = promptById(bootstrap, configData.promptId);
        if (prompt) prompt.current_version_id = data.version.id;
        configData.versionId = Number(data.version.id);
        configData.systemTemplate = data.version.system_template || '';
        configData.userTemplate = data.version.user_template || '';
        configData.outputContract = data.version.output_contract || '';
        configData.changeNote = '';
        await renderBatchPromptBuilder();
        setBatchStatus(`Saved ${field.label} prompt version v${data.version.version_number}.`, 'success');
      } catch (err) {
        setBatchStatus(err.message, 'danger');
      }
    }

    async function generateOne(field) {
      const bootstrap = await bootstrapFor(field);
      await ensureFieldConfig(field);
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
          return api(config.endpoints.completeLocalRun, { run_id: start.run_id, nonce: start.nonce, error: `LM Studio unavailable or CORS blocked: ${err.message}` });
        }
        return api(config.endpoints.completeLocalRun, { run_id: start.run_id, nonce: start.nonce, provider_response: providerResponse });
      }
      return api(config.endpoints.generate, payload);
    }

    async function applyBatchDecision(field, run, result, action) {
      const resultIndex = Number(result.result_index || 0);
      const text = String(result.result_text || '').trim();
      if (action !== 'copy' && action !== 'rejected' && field.snapshotHash !== hashText(field.target.value || '')) {
        const proceed = window.confirm('The field changed since this batch result was generated. Apply it to the current field value anyway?');
        if (!proceed) return;
      }
      if (action === 'replace') setFieldValue(field.target, text);
      if (action === 'append') setFieldValue(field.target, `${field.target.value || ''}${field.target.value ? '\n' : ''}${text}`);
      if (action === 'prepend') setFieldValue(field.target, `${text}${field.target.value ? '\n' : ''}${field.target.value || ''}`);
      if (action === 'copy') {
        try { await copyText(text); } catch (_err) {}
      }
      await api(config.endpoints.recordDecision, { run_id: Number(run.id), action_taken: action, selected_result_index: resultIndex });
      run.accepted_action = action;
      run.selected_result_index = resultIndex;
      const bootstrap = await bootstrapFor(field);
      mergeRecentRun(field, bootstrap, run);
      if (field === activeConfigField()) renderBatchHistory(bootstrap);
      if (action !== 'copy' && action !== 'rejected') {
        field.snapshot = field.target.value || '';
        field.snapshotHash = hashText(field.snapshot);
        showToast('Applied to field. Save the form to persist.');
      }
      setBatchStatus(
        action === 'rejected'
          ? `${field.label} result rejected.`
          : action === 'copy'
            ? `${field.label} result copied.`
            : `${field.label} updated. Save the surrounding form to persist.`,
        'success'
      );
      renderBatchRun(field, run);
    }

    function renderBatchRun(field, run) {
      const item = ensureBatchResultCard(field);
      if (!item) return;
      item.classList.toggle('danger', run.status === 'failed');
      const status = item.querySelector('[data-ai-batch-result-status]');
      const body = item.querySelector('[data-ai-batch-result-body]');
      if (!status || !body) return;
      if (run.status === 'failed') {
        status.textContent = `${run.error_code}: ${run.error_message}`;
        body.innerHTML = '';
        return;
      }
      const acceptedIndex = run.accepted_action ? Number(run.selected_result_index || 0) : null;
      status.textContent = run.accepted_action
        ? `Last decision: ${run.accepted_action}${acceptedIndex !== null ? ` · option ${acceptedIndex + 1}` : ''}.`
        : `${(run.results || []).length} option${(run.results || []).length === 1 ? '' : 's'} ready. Apply, copy, or reject each result.`;
      body.innerHTML = '';
      (run.results || []).forEach((result) => {
        const option = document.createElement('section');
        if (body.childElementCount > 0) option.style.borderTop = '1px solid rgba(0,0,0,.08)';
        if (body.childElementCount > 0) option.style.paddingTop = '.75rem';
        option.style.marginTop = body.childElementCount > 0 ? '.75rem' : '0';
        const comparison = document.createElement('div');
        comparison.className = 'ai-assist-comparison';
        const before = document.createElement('div');
        const beforeTitle = document.createElement('strong');
        beforeTitle.textContent = 'Current';
        const beforePre = document.createElement('pre');
        beforePre.textContent = String(run.current_value_snapshot || field.snapshot || '');
        before.append(beforeTitle, beforePre);
        const after = document.createElement('div');
        const afterTitle = document.createElement('strong');
        afterTitle.textContent = (run.results || []).length > 1 ? `Option ${Number(result.result_index || 0) + 1}` : 'Result';
        const afterPre = document.createElement('pre');
        afterPre.setAttribute('data-ai-batch-result-text', '');
        afterPre.textContent = String(result.result_text || '');
        after.append(afterTitle, afterPre);
        comparison.append(before, after);
        const actions = document.createElement('div');
        actions.className = 'dialogue-actions';
        ['replace', 'append', 'prepend', 'copy', 'rejected'].forEach((action) => {
          const button = document.createElement('button');
          button.type = 'button';
          button.className = action === 'replace' ? 'btn primary' : 'btn';
          button.textContent = action === 'rejected' ? 'Reject' : action[0].toUpperCase() + action.slice(1);
          button.addEventListener('click', () => {
            applyBatchDecision(field, run, result, action).catch((err) => setBatchStatus(err.message, 'danger'));
          });
          actions.append(button);
        });
        option.append(comparison, actions);
        body.append(option);
      });
    }

    async function generateBatch() {
      if (state.busy) return;
      persistActiveConfigControls();
      const selectedIndexes = Array.from(modal.querySelectorAll('[data-ai-batch-field]:checked')).map((input) => Number(input.value));
      const selectedFields = selectedIndexes.map((index) => state.fields[index]).filter(Boolean);
      if (!selectedFields.length) {
        setBatchStatus('Select at least one field.', 'danger');
        return;
      }
      state.busy = true;
      const button = modalQuery('[data-ai-batch-generate]');
      if (button) button.disabled = true;
      setBatchStatus(`Generating ${selectedFields.length} fields...`, '');
      try {
        for (const field of selectedFields) {
          const item = ensureBatchResultCard(field);
          const status = item?.querySelector('[data-ai-batch-result-status]');
          const body = item?.querySelector('[data-ai-batch-result-body]');
          if (item) item.classList.remove('danger');
          if (status) status.textContent = 'Generating...';
          if (body) body.innerHTML = '';
          try {
            if (field.snapshotHash !== hashText(field.target.value || '')) {
              throw new Error('Field changed after this batch opened. Close and reopen the batch.');
            }
            const run = await generateOne(field);
            if (run.status === 'failed') {
              throw new Error(`${run.error_code}: ${run.error_message}`);
            }
            if (!(run.results || []).length) {
              throw new Error('Provider returned no usable text.');
            }
            const bootstrap = await bootstrapFor(field);
            mergeRecentRun(field, bootstrap, run);
            if (field === activeConfigField()) renderBatchHistory(bootstrap);
            renderBatchRun(field, run);
          } catch (err) {
            renderBatchError(field, err.message);
          }
        }
        setBatchStatus('Batch complete. Review the generated results, apply or reject each field, then save the form to persist.', 'success');
      } finally {
        state.busy = false;
        if (button) button.disabled = false;
      }
    }

    async function openBatch(container) {
      state.container = container;
      state.fields = fieldRows(container).map((field, index) => ({ ...field, batchId: `field-${index}` }));
      if (state.fields.length < 2) return;
      state.activeConfigIndex = 0;
      modalQuery('[data-ai-batch-title]').textContent = containerTitle(container);
      modalQuery('[data-ai-batch-results]').innerHTML = '';
      modalQuery('[data-ai-batch-goal]').value = '';
      modalQuery('[data-ai-batch-budget]').textContent = '';
      modalQuery('[data-ai-batch-context]').innerHTML = '';
      modalQuery('[data-ai-batch-compiled]').textContent = '';
      renderFieldChecklist(state.fields);
      setBatchStatus('Loading providers...', '');
      modal.hidden = false;
      document.body.classList.add('has-open-modal');
      try {
        const bootstrap = await bootstrapFor(state.fields[0]);
        const providers = bootstrap.providers || [];
        const defaultProvider = providers.find((provider) => provider.execution_mode === 'browser_local') || providers.find((provider) => Number(provider.is_default) === 1) || providers[0];
        const providerSelect = modalQuery('[data-ai-batch-provider]');
        populateSelect(providerSelect, providers, (provider) => `${provider.name} (${provider.execution_mode})`, (provider) => provider.id, defaultProvider?.id);
        providers.forEach((provider) => {
          const option = providerSelect?.querySelector(`option[value="${provider.id}"]`);
          if (!option) return;
          option.dataset.executionMode = provider.execution_mode;
          option.dataset.model = provider.model || '';
          option.dataset.baseUrl = provider.base_url || '';
        });
        state.providerId = providerSelect?.value || '';
        syncBatchModels();
        await ensureFieldConfig(state.fields[0]);
        await renderBatchPromptBuilder();
        setBatchStatus(`${state.fields.length} fields ready.`, 'success');
        modalQuery('[data-ai-batch-goal]')?.focus();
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
      button.textContent = `AI section (${rows.length})`;
      button.addEventListener('click', () => openBatch(container));
      const form = container.closest('form');
      const exchangeToolbar = form?.id ? document.querySelector(`[data-trigger-add-line="${CSS.escape(form.id)}"]`)?.closest('.exchange-control-row') : null;
      const target = exchangeToolbar || container.querySelector(':scope > .scene-setup-section-body, :scope > .scene-character-fields, :scope > .dialogue-actions, :scope > .toolbar') || container;
      const wrapper = document.createElement('div');
      wrapper.className = exchangeToolbar ? 'ai-batch-toolbar script-ai-batch-toolbar' : 'ai-batch-toolbar';
      wrapper.append(button);
      if (exchangeToolbar) {
        target.insertBefore(wrapper, target.querySelector(':scope > button[type="submit"]') || null);
      } else {
        target.prepend(wrapper);
      }
      container.dataset.aiBatchEnhanced = '1';
    }

    containers.forEach(addBatchButton);
  }

  setupExchangeRecipeForms(document);
  setupSisterAiAssistFields(document);
  setupSisterAiAssistBatches(document);
  const aiAssistObserver = new MutationObserver((mutations) => {
    mutations.forEach((mutation) => {
      mutation.addedNodes.forEach((node) => {
        if (node.nodeType === Node.ELEMENT_NODE) {
          setupExchangeRecipeForms(node);
          setupSisterAiAssistFields(node);
          setupSisterAiAssistBatches(node);
        }
      });
    });
  });
  aiAssistObserver.observe(document.body, { childList: true, subtree: true });

  document.querySelectorAll('[data-copy-target]').forEach((button) => {
    button.addEventListener('click', () => {
      const selector = button.getAttribute('data-copy-target');
      const target = selector ? document.querySelector(selector) : null;
      if (!target) return;
      copyText(target.value || target.textContent || '').then(() => {
        showToast('Copied.');
      });
    });
  });

  document.querySelectorAll('[data-decisions-text]').forEach((textarea) => {
    const selector = textarea.getAttribute('data-decisions-json-target');
    const jsonField = selector ? document.querySelector(selector) : null;
    const form = textarea.closest('form');
    if (!jsonField || !form) return;

    function lineToDecision(line) {
      return line.replace(/^\s*(?:[-*]|\d+[.)])\s*/, '').trim();
    }

    function decisionsToJson() {
      const text = textarea.value.trim();
      if (!text) {
        jsonField.value = '';
        return;
      }

      try {
        const parsed = JSON.parse(text);
        jsonField.value = JSON.stringify(parsed, null, 2);
        return;
      } catch (error) {
        // Plain-language decisions are converted below.
      }

      const decisions = text
        .split(/\r?\n+/)
        .map(lineToDecision)
        .filter(Boolean)
        .map((decision) => ({ decision }));
      jsonField.value = decisions.length ? JSON.stringify(decisions, null, 2) : '';
    }

    form.addEventListener('submit', decisionsToJson);
  });

  document.querySelectorAll('[data-lock-exchange-lines]').forEach((button) => {
    if (button.hasAttribute('data-song-lock-lines')) return;

    button.addEventListener('click', () => {
      const targetFormId = button.getAttribute('data-lock-target-form');
      const form = targetFormId ? document.getElementById(targetFormId) : button.closest('form');
      if (!form) return;
      const boxes = form.querySelectorAll('[data-dialogue-row]:not(.is-deleted) .script-lock input[type="checkbox"]');
      boxes.forEach((box) => {
        box.checked = true;
        box.dispatchEvent(new Event('change', { bubbles: true }));
      });
      showToast('Locked all lines in this exchange.');
    });
  });

  document.querySelectorAll('[data-trigger-add-line]').forEach((button) => {
    button.addEventListener('click', () => {
      const targetFormId = button.getAttribute('data-trigger-add-line');
      const form = targetFormId ? document.getElementById(targetFormId) : null;
      const addButton = form ? form.querySelector('[data-add-dialogue-line]') : null;
      if (!addButton) return;
      addButton.click();
      showToast('Added a new line.');
    });
  });

  document.querySelectorAll('[data-song-library-filter]').forEach((form) => {
    const queryInput = form.querySelector('[data-song-filter-query]');
    const statusInput = form.querySelector('[data-song-filter-status]');
    const list = form.parentElement ? form.parentElement.querySelector('[data-song-list]') : null;
    const items = list ? Array.from(list.querySelectorAll('[data-song-item]')) : [];
    const emptyState = list ? list.querySelector('[data-song-filter-empty]') : null;
    const countNode = form.closest('.song-library')?.querySelector('[data-song-filter-count]');

    function updateSongFilter() {
      const query = String(queryInput?.value || '').trim().toLowerCase();
      const status = String(statusInput?.value || '').trim().toLowerCase();
      let visible = 0;

      items.forEach((item) => {
        const text = String(item.getAttribute('data-song-search') || '').toLowerCase();
        const itemStatus = String(item.getAttribute('data-song-status') || '').toLowerCase();
        const matchesQuery = !query || text.includes(query);
        const matchesStatus = !status || itemStatus === status;
        const show = matchesQuery && matchesStatus;
        item.classList.toggle('is-hidden', !show);
        if (show) visible += 1;
      });

      if (emptyState) emptyState.classList.toggle('is-hidden', visible > 0);
      if (countNode) countNode.textContent = `${visible} ${visible === 1 ? 'song' : 'songs'}`;
    }

    form.addEventListener('submit', (event) => event.preventDefault());
    queryInput?.addEventListener('input', updateSongFilter);
    statusInput?.addEventListener('change', updateSongFilter);
    updateSongFilter();
  });

  const songLibraryModal = document.querySelector('[data-song-library-modal]');
  function openSongLibrary() {
    if (!songLibraryModal) return;
    songLibraryModal.hidden = false;
    document.body.classList.add('has-open-modal');
    songLibraryModal.querySelector('[data-song-filter-query]')?.focus();
  }

  function closeSongLibrary() {
    if (!songLibraryModal) return;
    songLibraryModal.hidden = true;
    document.body.classList.remove('has-open-modal');
  }

  document.querySelectorAll('[data-open-song-library]').forEach((button) => {
    button.addEventListener('click', openSongLibrary);
  });
  if (songLibraryModal) {
    songLibraryModal.querySelectorAll('[data-close-song-library]').forEach((button) => {
      button.addEventListener('click', closeSongLibrary);
    });
    songLibraryModal.addEventListener('click', (event) => {
      if (event.target === songLibraryModal) closeSongLibrary();
    });
  }

  document.querySelectorAll('[data-rhyme-palette-editor]').forEach((editor) => {
    const select = editor.querySelector('[data-rhyme-palette-select]');
    const idInput = editor.querySelector('[data-rhyme-palette-id]');
    const titleInput = editor.querySelector('[data-rhyme-palette-title]');
    const textInput = editor.querySelector('[data-rhyme-palette-text]');
    const newButton = editor.querySelector('[data-new-rhyme-palette]');
    const deleteButton = editor.querySelector('[data-delete-rhyme-palette]');

    select?.addEventListener('change', () => {
      const option = select.selectedOptions[0];
      const paletteId = option?.value || '';
      if (idInput) idInput.value = paletteId;
      if (!paletteId) {
        if (titleInput) titleInput.value = '';
        return;
      }
      if (titleInput) titleInput.value = option?.getAttribute('data-palette-title') || '';
      if (textInput) textInput.value = option?.getAttribute('data-palette-text') || '';
    });

    newButton?.addEventListener('click', () => {
      if (select) select.value = '';
      if (idInput) idInput.value = '';
      if (titleInput) titleInput.value = '';
      if (textInput) textInput.value = '';
      textInput?.focus();
    });

    deleteButton?.addEventListener('click', (event) => {
      if (!idInput?.value) {
        event.preventDefault();
        showToast('Choose a saved palette first.');
        return;
      }
      if (!window.confirm('Remove this rhyme palette from the chooser?')) {
        event.preventDefault();
      }
    });
  });

  document.querySelectorAll('[data-delete-song-form]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const title = form.getAttribute('data-delete-song-title') || 'this song';
      const first = window.confirm(`Delete "${title}"? This cannot be undone from the song editor.`);
      if (!first) {
        event.preventDefault();
        return;
      }
      const second = window.confirm('Final confirmation: remove this song everywhere it is linked, including scene song placements, lyric versions, plans, recipes, alternates, and audio metadata?');
      if (!second) {
        event.preventDefault();
      }
    });
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    if (songLibraryModal && !songLibraryModal.hidden) closeSongLibrary();
  });

  function setSongLineType(row, type) {
    const safeType = ['lyric', 'marker', 'singer', 'note', 'stage_direction'].includes(type) ? type : 'lyric';
    row.dataset.rowType = safeType;
    row.classList.remove('song-row-type-lyric', 'song-row-type-marker', 'song-row-type-singer', 'song-row-type-note', 'song-row-type-stage_direction');
    row.classList.add(`song-row-type-${safeType}`);
  }

  function initializeSongLine(row) {
    const typeSelect = row.querySelector('[data-song-line-type]');
    setSongLineType(row, typeSelect?.value || row.dataset.rowType || 'lyric');
  }

  function nextSongLineIndex(form) {
    if (!form.dataset.songNextIndex) {
      let maxIndex = -1;
      form.querySelectorAll('[name^="lines["]').forEach((field) => {
        const match = String(field.name || '').match(/^lines\[(\d+)\]/);
        if (match) maxIndex = Math.max(maxIndex, Number(match[1]));
      });
      form.dataset.songNextIndex = String(maxIndex + 1);
    }

    const index = Number(form.dataset.songNextIndex || '0');
    form.dataset.songNextIndex = String(index + 1);
    return index;
  }

  function buildSongLine(form) {
    const template = form.querySelector('[data-song-line-template]');
    if (!template) return null;
    const wrapper = document.createElement('template');
    wrapper.innerHTML = template.innerHTML.replaceAll('__INDEX__', String(nextSongLineIndex(form))).trim();
    const row = wrapper.content.firstElementChild;
    if (row) initializeSongLine(row);
    return row;
  }

  function primarySongLineField(row) {
    const type = row.dataset.rowType || 'lyric';
    if (type === 'marker' || type === 'note') return row.querySelector('[name$="[marker_text]"]');
    if (type === 'singer') return row.querySelector('[name$="[singer]"]');
    return row.querySelector('[name$="[body]"]');
  }

  function songLabelToken(value) {
    const trimmed = String(value || '').trim();
    const unbracketed = trimmed.match(/^\[([^\]]+)\]$/)?.[1] || trimmed;
    return unbracketed.toUpperCase().replace(/[^A-Z0-9]+/g, '');
  }

  function songBracketLabel(value) {
    const trimmed = String(value || '').trim();
    const unbracketed = trimmed.match(/^\[([^\]]+)\]$/)?.[1] || trimmed;
    return unbracketed.trim() ? `[${unbracketed.trim().toUpperCase()}]` : '';
  }

  function songLineValue(row, suffix) {
    return row.querySelector(`[name$="[${suffix}]"]`)?.value || '';
  }

  function refreshSongSingerCues(form) {
    let lastSingerToken = '';
    form.querySelectorAll('[data-song-line-row]').forEach((row) => {
      const cue = row.querySelector('[data-song-singer-cue]');
      if (cue) cue.textContent = '';
      if (row.classList.contains('is-redundant-singer-marker')) return;

      const type = row.dataset.rowType || 'lyric';
      if (type === 'marker' && String(songLineValue(row, 'marker_text')).trim() !== '') {
        lastSingerToken = '';
        return;
      }

      const singerValue = songLineValue(row, 'singer');
      const singerToken = songLabelToken(singerValue);
      const bodyValue = String(songLineValue(row, 'body')).trim();
      if ((type === 'lyric' && bodyValue !== '' || type === 'singer') && singerToken !== '' && singerToken !== lastSingerToken) {
        if (cue) cue.textContent = songBracketLabel(singerValue);
        lastSingerToken = singerToken;
      }
    });
  }

  const songAltModal = document.querySelector('[data-song-alt-modal]');
  let activeSongAltStore = null;

  function songAltTextareas() {
    return songAltModal ? Array.from(songAltModal.querySelectorAll('[data-song-alt-text]')) : [];
  }

  function addSongAlternateInput(value) {
    if (!songAltModal) return;
    const list = songAltModal.querySelector('[data-song-alt-list]');
    if (!list) return;
    const option = document.createElement('label');
    option.className = 'line-alt-option';
    option.innerHTML = '<span class="eyebrow">Alternate</span><textarea class="line-alt-text" rows="4" data-song-alt-text></textarea>';
    const textarea = option.querySelector('textarea');
    textarea.value = value || '';
    list.append(option);
    textarea.focus();
  }

  function openSongAltModal(row) {
    if (!songAltModal) return;
    activeSongAltStore = row.querySelector('[data-song-alt-store]');
    if (!activeSongAltStore) return;

    const original = songAltModal.querySelector('[data-song-alt-original]');
    const list = songAltModal.querySelector('[data-song-alt-list]');
    if (original) {
      const source = primarySongLineField(row);
      original.textContent = source && source.value ? source.value : 'Blank line';
    }
    if (list) list.innerHTML = '';

    const values = String(activeSongAltStore.value || '')
      .split(/\r?\n/)
      .map((value) => value.trim())
      .filter(Boolean);
    if (values.length) {
      values.forEach(addSongAlternateInput);
    } else {
      addSongAlternateInput('');
    }

    songAltModal.hidden = false;
    document.body.classList.add('has-open-modal');
  }

  function saveSongAltModal() {
    if (!activeSongAltStore) return;
    activeSongAltStore.value = songAltTextareas()
      .map((textarea) => textarea.value.trim())
      .filter(Boolean)
      .join('\n');
  }

  function closeSongAltModal() {
    if (!songAltModal) return;
    saveSongAltModal();
    songAltModal.hidden = true;
    activeSongAltStore = null;
    document.body.classList.remove('has-open-modal');
  }

  document.querySelectorAll('[data-song-lyrics-form]').forEach((form) => {
    form.querySelectorAll('[data-song-line-row]').forEach(initializeSongLine);
    refreshSongSingerCues(form);

    form.querySelector('[data-song-add-line]')?.addEventListener('click', () => {
      const list = form.querySelector('[data-song-lines]');
      const row = buildSongLine(form);
      if (!list || !row) return;
      list.append(row);
      refreshSongSingerCues(form);
      primarySongLineField(row)?.focus();
      showToast('Added a lyric row.');
    });

    form.querySelector('[data-song-lock-lines]')?.addEventListener('click', () => {
      form.querySelectorAll('[data-song-line-row] .script-lock input[type="checkbox"]').forEach((box) => {
        box.checked = true;
      });
      showToast('Locked all lyric rows.');
    });

    form.addEventListener('change', (event) => {
      if (!event.target.matches('[data-song-line-type]')) return;
      const row = event.target.closest('[data-song-line-row]');
      if (row) setSongLineType(row, event.target.value);
      refreshSongSingerCues(form);
    });

    form.addEventListener('input', (event) => {
      if (!event.target.matches('[name$="[singer]"], [name$="[body]"], [name$="[marker_text]"]')) return;
      refreshSongSingerCues(form);
    });

    form.addEventListener('click', (event) => {
      const row = event.target.closest('[data-song-line-row]');
      if (!row) return;

      const addButton = event.target.closest('[data-add-song-line]');
      if (addButton) {
        const newRow = buildSongLine(form);
        if (!newRow) return;
        if (addButton.getAttribute('data-add-song-line') === 'above') {
          row.before(newRow);
        } else {
          row.after(newRow);
        }
        refreshSongSingerCues(form);
        primarySongLineField(newRow)?.focus();
        showToast('Added a lyric row.');
        return;
      }

      if (event.target.closest('[data-delete-song-line]')) {
        const rows = form.querySelectorAll('[data-song-line-row]');
        if (rows.length <= 1) {
          showToast('Keep at least one lyric row.');
          return;
        }
        row.remove();
        refreshSongSingerCues(form);
        showToast('Removed lyric row.');
        return;
      }

      if (event.target.closest('[data-open-song-alternates]')) {
        openSongAltModal(row);
      }
    });
  });

  if (songAltModal) {
    songAltModal.querySelector('[data-add-song-alternate]')?.addEventListener('click', () => addSongAlternateInput(''));
    songAltModal.querySelectorAll('[data-close-song-alternates], [data-save-song-alternates]').forEach((button) => {
      button.addEventListener('click', closeSongAltModal);
    });
    songAltModal.addEventListener('click', (event) => {
      if (event.target.matches('[data-close-song-alternates]')) closeSongAltModal();
    });
  }

  document.querySelectorAll('[data-scene-character-list]').forEach((list) => {
    const form = list.closest('form') || document;
    const template = form.querySelector('[data-scene-character-template]');
    const addButton = form.querySelector('[data-add-scene-character]');
    const emptyState = form.querySelector('[data-scene-character-empty]');
    let nextIndex = 0;

    function rowIndexFromName(name) {
      const match = String(name || '').match(/^characters\[(\d+)\]/);
      return match ? Number(match[1]) : -1;
    }

    function setNextIndexFromRows() {
      nextIndex = 0;
      list.querySelectorAll('[data-scene-character-select]').forEach((select) => {
        nextIndex = Math.max(nextIndex, rowIndexFromName(select.name) + 1);
      });
    }

    function rows() {
      return Array.from(list.querySelectorAll('[data-scene-character-row]'));
    }

    function updateEmptyState() {
      if (!emptyState) return;
      emptyState.classList.toggle('is-hidden', rows().length > 0);
    }

    function updateRowTitle(row) {
      const select = row.querySelector('[data-scene-character-select]');
      const title = row.querySelector('[data-scene-character-title]');
      if (!select || !title) return;
      const selectedOption = select.options[select.selectedIndex];
      title.textContent = selectedOption && selectedOption.value ? selectedOption.textContent.trim() : 'Character assignment';
    }

    function updateCharacterOptions() {
      const selects = Array.from(list.querySelectorAll('[data-scene-character-select]'));
      const selectedValues = new Set(selects.map((select) => select.value).filter(Boolean));
      selects.forEach((select) => {
        Array.from(select.options).forEach((option) => {
          option.disabled = Boolean(option.value && option.value !== select.value && selectedValues.has(option.value));
        });
        updateRowTitle(select.closest('[data-scene-character-row]'));
      });
    }

    function buildRow() {
      if (!template) return null;
      const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex));
      nextIndex += 1;
      const wrapper = document.createElement('template');
      wrapper.innerHTML = html.trim();
      return wrapper.content.firstElementChild;
    }

    setNextIndexFromRows();
    rows().forEach(updateRowTitle);
    updateCharacterOptions();
    updateEmptyState();

    if (addButton) {
      addButton.addEventListener('click', () => {
        const row = buildRow();
        if (!row) return;
        list.append(row);
        row.open = true;
        updateCharacterOptions();
        updateEmptyState();
        const select = row.querySelector('[data-scene-character-select]');
        if (select) select.focus();
        showToast('Added a character row.');
      });
    }

    list.addEventListener('change', (event) => {
      if (event.target.matches('[data-scene-character-select]')) {
        updateCharacterOptions();
      }
    });

    list.addEventListener('click', (event) => {
      const removeButton = event.target.closest('[data-remove-scene-character]');
      if (!removeButton) return;
      const row = removeButton.closest('[data-scene-character-row]');
      if (!row) return;
      row.remove();
      updateCharacterOptions();
      updateEmptyState();
      showToast('Removed the character row.');
    });
  });

  const promptBuilder = document.querySelector('[data-prompt-builder]');
  if (promptBuilder) {
    const dataNode = document.getElementById('prompt-builder-data');
    const builderData = dataNode ? JSON.parse(dataNode.textContent || '{}') : {};
    const sceneSelect = promptBuilder.querySelector('[data-prompt-scene-select]');
    const modeSelect = promptBuilder.querySelector('[data-prompt-mode-select]');
    const blockList = promptBuilder.querySelector('[data-prompt-block-list]');
    const blockTemplate = promptBuilder.querySelector('[data-prompt-block-template]');
    const output = promptBuilder.querySelector('[data-generated-prompt]');
    const presetLoadSelects = Array.from(promptBuilder.querySelectorAll('[data-preset-load-select]'));
    const presetFormSelect = promptBuilder.querySelector('[data-preset-form-select]');
    const presetNameInput = promptBuilder.querySelector('[data-preset-name-input]');
    const presetDescriptionInput = promptBuilder.querySelector('[data-preset-description-input]');
    const presetConfigInput = promptBuilder.querySelector('[data-preset-config-input]');
    const presetForm = promptBuilder.querySelector('[data-prompt-preset-form]');

    const moduleMeta = {
      '': {
        title: 'Blank request',
        ops: [],
      },
      scene_lookup: {
        title: 'Scene facts',
        ops: ['scene.lookup'],
        fields: ['scene'],
      },
      exchange_dialogue_reference: {
        title: 'All exchange dialogue reference',
        ops: ['exchange.dialogue.current_scene'],
        fields: ['scene'],
      },
      exchange_plan_recipes: {
        title: 'Exchange plan recipes',
        ops: ['exchange.dialogue.current_scene'],
        fields: ['scene'],
        note: 'Use the returned exchange_plan parent scene recipe plus each exchange current_exchange_recipe and exchange_recipes. Focus on recipe context, not dialogue rewriting.',
      },
      focused_exchange: {
        title: 'Focused exchange packet',
        ops: ['exchange.packet.get'],
        fields: ['scene', 'exchange'],
      },
      character_descriptions: {
        title: 'Character descriptions',
        ops: ['character.voice.lookup'],
        fields: ['scene_optional', 'characters'],
      },
      scene_packet: {
        title: 'Scene writing packet',
        ops: ['writing.packet.scene'],
        fields: ['scene'],
      },
      writing_rules: {
        title: 'Writing rules',
        ops: ['dialogue.rules.read'],
        fields: [],
      },
      recipe_lens: {
        title: 'Recipe Lens',
        ops: ['writing.packet.scene', 'recipe.list'],
        fields: ['scene', 'recipe'],
      },
      recipe_detail: {
        title: 'Recipe detail',
        ops: ['recipe.get'],
        fields: ['recipe'],
      },
      saved_recipe_previews: {
        title: 'Saved recipe previews',
        ops: ['recipe.previews.get'],
        fields: ['scene', 'preview'],
      },
      continuity_review: {
        title: 'Continuity and canon',
        ops: ['writing.packet.scene'],
        fields: ['scene', 'characters'],
      },
      custom_instruction: {
        title: 'Custom instruction',
        ops: [],
        fields: [],
      },
    };

    function selectedSceneId() {
      return sceneSelect ? String(sceneSelect.value || builderData.active_scene_id || '') : '';
    }

    function selectedMode() {
      return modeSelect ? String(modeSelect.value || 'normal') : 'normal';
    }

    function sceneTitle(sceneId) {
      const scene = (builderData.scenes || []).find((item) => String(item.id) === String(sceneId));
      return scene ? scene.title : `Scene ${sceneId}`;
    }

    function sceneOptions(includeBlank) {
      const options = (builderData.scenes || []).map((scene) => ({ value: scene.id, label: scene.title }));
      return includeBlank ? [{ value: '', label: 'No scene scope' }].concat(options) : options;
    }

    function option(value, label, selected) {
      const item = document.createElement('option');
      item.value = value == null ? '' : String(value);
      item.textContent = label == null ? '' : String(label);
      item.selected = Boolean(selected);
      return item;
    }

    function setOptions(select, options, selectedValues) {
      if (!select) return;
      const selected = new Set(Array.isArray(selectedValues) ? selectedValues.map(String) : [String(selectedValues || '')]);
      select.innerHTML = '';
      options.forEach((item) => {
        select.append(option(item.value, item.label, selected.has(String(item.value))));
      });
    }

    function mergedCharacters(sceneId) {
      const sceneCharacters = builderData.scene_characters_by_scene?.[String(sceneId)] || [];
      const seen = new Set();
      const merged = [];
      sceneCharacters.forEach((character) => {
        const name = String(character.name || '');
        if (!name || seen.has(name.toLowerCase())) return;
        seen.add(name.toLowerCase());
        merged.push({ value: name, label: character.role ? `${name} (${character.role})` : name });
      });
      (builderData.characters || []).forEach((character) => {
        const name = String(character.name || '');
        if (!name || seen.has(name.toLowerCase())) return;
        seen.add(name.toLowerCase());
        merged.push({ value: name, label: name });
      });
      return merged;
    }

    function exchangesForScene(sceneId) {
      return builderData.exchanges_by_scene?.[String(sceneId)] || [];
    }

    function blockSceneId(blockDataValue) {
      return String(blockDataValue?.scene_id || selectedSceneId() || '');
    }

    function blockData(block) {
      const module = block.querySelector('[data-block-module]')?.value || '';
      const characters = Array.from(block.querySelector('[data-block-characters]')?.selectedOptions || []).map((item) => item.value).filter(Boolean);
      return {
        module,
        scene_id: block.querySelector('[data-block-scene]')?.value || '',
        exchange_order: block.querySelector('[data-block-exchange]')?.value || '',
        characters,
        recipe_slug: block.querySelector('[data-block-recipe]')?.value || '',
        preview_id: block.querySelector('[data-block-preview]')?.value || '',
        objective: block.querySelector('[data-block-objective]')?.value || '',
      };
    }

    function selectedBlocks(blocks) {
      return (blocks || []).filter((block) => block.module && moduleMeta[block.module]);
    }

    function stackConfig() {
      return {
        scene_id: selectedSceneId(),
        mode: selectedMode(),
        blocks: Array.from(blockList.querySelectorAll('[data-prompt-block]')).map(blockData),
      };
    }

    function operationPayload(block) {
      const sceneId = blockSceneId(block);
      const mode = block.module === 'continuity_review' ? 'deep' : selectedMode();
      if (block.module === 'scene_lookup') return { scene_id: Number(sceneId) };
      if (block.module === 'exchange_dialogue_reference') return { scene_id: Number(sceneId) };
      if (block.module === 'focused_exchange') {
        const payload = { scene_id: Number(sceneId), mode };
        if (block.exchange_order) payload.exchange_order = Number(block.exchange_order);
        return payload;
      }
      if (block.module === 'character_descriptions') {
        const payload = {};
        if (block.scene_id) payload.scene_id = Number(sceneId);
        if (block.characters && block.characters.length) payload.characters = block.characters;
        return payload;
      }
      if (block.module === 'scene_packet') return { scene_id: Number(sceneId), mode };
      if (block.module === 'recipe_lens') {
        const payload = { scene_id: Number(sceneId), mode: mode === 'thin' ? 'normal' : mode };
        if (block.recipe_slug) payload.recipe_slug = block.recipe_slug;
        return payload;
      }
      if (block.module === 'recipe_detail') {
        const payload = {};
        if (block.recipe_slug) payload.recipe_slug = block.recipe_slug;
        return payload;
      }
      if (block.module === 'saved_recipe_previews') {
        const payload = { scene_id: Number(sceneId) };
        if (block.preview_id) payload.saved_preview_id = Number(block.preview_id);
        return payload;
      }
      if (block.module === 'continuity_review') return { scene_id: Number(sceneId), mode: 'deep' };
      return { scene_id: Number(sceneId) };
    }

    function blockPromptLine(block, index) {
      const meta = moduleMeta[block.module] || moduleMeta[''];
      const objective = String(block.objective || '').trim();
      const payload = operationPayload(block);
      const ops = meta.ops.length ? meta.ops.join(', ') : 'use prior context only';
      const lines = [
        `${index + 1}. ${meta.title}${objective ? `: ${objective}` : ''}`,
        `   Ops: ${ops}`,
        `   Selectors: ${JSON.stringify(payload)}`,
      ];
      if (meta.note) lines.push(`   Use: ${meta.note}`);
      return lines.join('\n');
    }

    function generatedPrompt(config) {
      const sceneId = config.scene_id || selectedSceneId();
      const blocks = selectedBlocks(config.blocks);
      const operations = Array.from(new Set(blocks.flatMap((block) => (moduleMeta[block.module] || moduleMeta.custom_instruction).ops))).filter((op) => op !== 'dialogue.rules.read');
      const allCharacters = Array.from(new Set(blocks.flatMap((block) => block.characters || [])));
      const firstExchange = blocks.find((block) => block.exchange_order)?.exchange_order || '';
      const requestNames = blocks.map((block) => (moduleMeta[block.module] || moduleMeta.custom_instruction).title).join('; ');
      const sceneIds = Array.from(new Set(blocks.map((block) => block.scene_id).filter(Boolean).map(Number)));
      const userRequest = blocks.length
        ? `Start a conversation using these stacked context requests: ${requestNames}.`
        : `Prepare to start a conversation for ${sceneTitle(sceneId)}.`;
      const selectors = sceneIds.length === 1 ? { scene_id: sceneIds[0] } : { default_scene_id: Number(sceneId) };
      if (sceneIds.length > 1) selectors.scene_ids = sceneIds;
      if (firstExchange) selectors.exchange_order = Number(firstExchange);
      if (allCharacters.length) selectors.characters = allCharacters;

      return [
        'Use your normal Custom GPT v2 runtime flow for this request.',
        '',
        'If you do not already have a fresh manifest in this conversation, call getRuntimeManifest.',
        `Call planRequest with this user_request: ${JSON.stringify(userRequest)}`,
        `Use known_selectors: ${JSON.stringify(selectors)}`,
        'Then call getContextPack when the planner returns a required context bundle.',
        operations.length
          ? `For live data, use executeOperation only with these read operation keys as needed: ${operations.join(', ')}.`
          : 'For live data, use only the context pack returned by the planner unless a listed read operation is clearly needed.',
        'Do not save, store, update, lock, canonise, canonize, compile, or write anything to the site unless I explicitly ask after reviewing your answer.',
        '',
        `Default scene: ${sceneTitle(sceneId)} (scene_id ${sceneId}). Context mode: ${config.mode || selectedMode()}.`,
        '',
        'Stacked requests:',
        blocks.length ? blocks.map(blockPromptLine).join('\n\n') : 'None selected yet.',
        '',
        'After the reads, start the conversation directly. Keep the answer concise enough to continue working, and tell me if any requested live data is missing.',
      ].join('\n');
    }

    function refreshPrompt() {
      const config = stackConfig();
      if (output) output.value = generatedPrompt(config);
      if (presetConfigInput) presetConfigInput.value = JSON.stringify(config);
      refreshSummaries();
    }

    function refreshBlockControls(block, incomingData) {
      const moduleSelect = block.querySelector('[data-block-module]');
      const module = moduleSelect?.value || '';
      const meta = moduleMeta[module] || moduleMeta[''];
      const blockSceneSelect = block.querySelector('[data-block-scene]');
      const exchangeSelect = block.querySelector('[data-block-exchange]');
      const recipeSelect = block.querySelector('[data-block-recipe]');
      const previewSelect = block.querySelector('[data-block-preview]');
      const characterSelect = block.querySelector('[data-block-characters]');
      const objective = block.querySelector('[data-block-objective]');
      const fields = new Set(meta.fields || []);
      const sceneIsOptional = fields.has('scene_optional');

      setOptions(blockSceneSelect, sceneOptions(sceneIsOptional), incomingData?.scene_id || blockSceneSelect?.value || (sceneIsOptional ? '' : selectedSceneId()));
      const sceneId = blockSceneSelect?.value || (sceneIsOptional ? '' : selectedSceneId());

      setOptions(exchangeSelect, [{ value: '', label: 'Choose exchange' }].concat(exchangesForScene(sceneId).map((exchange) => ({
        value: exchange.order,
        label: `Exchange ${exchange.order}: ${exchange.label}`,
      }))), incomingData?.exchange_order || exchangeSelect?.value || '');
      if (exchangeSelect && exchangeSelect.options.length === 1) {
        exchangeSelect.append(option('', 'No exchanges for this scene', true));
      }

      setOptions(recipeSelect, [{ value: '', label: 'Any recipe' }].concat((builderData.recipes || []).map((recipe) => ({
        value: recipe.slug,
        label: recipe.title,
      }))), incomingData?.recipe_slug || recipeSelect?.value || '');

      setOptions(previewSelect, [{ value: '', label: 'Any saved preview' }].concat((builderData.previews_by_scene?.[String(sceneId)] || []).map((preview) => ({
        value: preview.id,
        label: `${preview.label}${preview.fit_label ? ` (${preview.fit_label})` : ''}`,
      }))), incomingData?.preview_id || previewSelect?.value || '');

      setOptions(characterSelect, mergedCharacters(sceneId), incomingData?.characters || Array.from(characterSelect?.selectedOptions || []).map((item) => item.value));

      if (objective && incomingData && typeof incomingData.objective === 'string') {
        objective.value = incomingData.objective;
      }
      if (objective) {
        objective.placeholder = module ? 'Optional: tell GPT what to do with this request.' : 'Choose a module first.';
      }

      const showExchange = fields.has('exchange');
      const showCharacters = fields.has('characters');
      const showRecipe = fields.has('recipe');
      const showPreview = fields.has('preview');
      const showScene = fields.has('scene') || fields.has('scene_optional');
      block.querySelector('[data-scene-field]').hidden = !showScene;
      block.querySelector('[data-exchange-field]').hidden = !showExchange;
      block.querySelector('[data-character-field]').hidden = !showCharacters;
      block.querySelector('[data-recipe-field]').hidden = !showRecipe;
      block.querySelector('[data-preview-field]').hidden = !showPreview;
      block.querySelector('[data-objective-field]').hidden = !module;
    }

    function refreshSummaries() {
      Array.from(blockList.querySelectorAll('[data-prompt-block]')).forEach((block, index) => {
        const data = blockData(block);
        const meta = moduleMeta[data.module] || moduleMeta[''];
        const number = block.querySelector('[data-block-number]');
        const title = block.querySelector('[data-block-title]');
        const ops = block.querySelector('[data-block-ops]');
        if (number) number.textContent = String(index + 1);
        if (title) title.textContent = meta.title;
        if (ops) ops.textContent = meta.ops.join(', ');
        block.open = index === 0 ? true : block.open;
      });
    }

    function addBlock(data, shouldOpen) {
      if (!blockTemplate || !blockList) return null;
      const wrapper = document.createElement('template');
      wrapper.innerHTML = blockTemplate.innerHTML.trim();
      const block = wrapper.content.firstElementChild;
      if (!block) return null;
      const moduleSelect = block.querySelector('[data-block-module]');
      if (moduleSelect && data?.module) moduleSelect.value = data.module;
      block.open = Boolean(shouldOpen);
      blockList.append(block);
      refreshBlockControls(block, data || {});
      refreshPrompt();
      return block;
    }

    function applyConfig(config) {
      if (sceneSelect && config.scene_id) sceneSelect.value = String(config.scene_id);
      if (modeSelect && config.mode) modeSelect.value = String(config.mode);
      blockList.innerHTML = '';
      const blocks = Array.isArray(config.blocks) && config.blocks.length ? config.blocks : defaultBlocks();
      blocks.forEach((block, index) => addBlock(block, index === 0));
      refreshAllBlocks();
    }

    function defaultBlocks() {
      return [
        { module: '', objective: '' },
      ];
    }

    function refreshAllBlocks() {
      Array.from(blockList.querySelectorAll('[data-prompt-block]')).forEach((block) => refreshBlockControls(block, blockData(block)));
      refreshPrompt();
    }

    function activeOrLastBlock() {
      return blockList.querySelector('[data-prompt-block].is-active') || Array.from(blockList.querySelectorAll('[data-prompt-block]')).pop() || null;
    }

    function presetById(id) {
      return (builderData.presets || []).find((preset) => String(preset.id) === String(id));
    }

    function syncPresetFields(id) {
      const preset = presetById(id);
      if (presetNameInput) presetNameInput.value = preset ? preset.name : '';
      if (presetDescriptionInput) presetDescriptionInput.value = preset ? preset.description || '' : '';
      presetLoadSelects.forEach((select) => {
        if (String(select.value) !== String(id || '')) select.value = id || '';
      });
      if (presetFormSelect && String(presetFormSelect.value) !== String(id || '')) presetFormSelect.value = id || '';
      if (preset) applyConfig(preset.config || {});
      refreshPrompt();
    }

    promptBuilder.querySelectorAll('[data-add-prompt-block]').forEach((button) => {
      button.addEventListener('click', () => {
        const block = addBlock({ module: '', objective: '' }, true);
        if (block) block.scrollIntoView({ block: 'nearest' });
        showToast('Added request.');
      });
    });

    promptBuilder.querySelector('[data-duplicate-prompt-block]')?.addEventListener('click', () => {
      const source = activeOrLastBlock();
      if (!source) return;
      addBlock(blockData(source), true);
      showToast('Duplicated request.');
    });

    blockList.addEventListener('focusin', (event) => {
      const block = event.target.closest('[data-prompt-block]');
      if (!block) return;
      blockList.querySelectorAll('[data-prompt-block]').forEach((item) => item.classList.toggle('is-active', item === block));
    });

    blockList.addEventListener('click', (event) => {
      const block = event.target.closest('[data-prompt-block]');
      if (!block) return;
      blockList.querySelectorAll('[data-prompt-block]').forEach((item) => item.classList.toggle('is-active', item === block));
      if (event.target.closest('[data-remove-block]')) {
        block.remove();
        if (!blockList.querySelector('[data-prompt-block]')) addBlock({ module: '', objective: '' }, true);
        refreshPrompt();
        return;
      }
      if (event.target.closest('[data-duplicate-this-block]')) {
        addBlock(blockData(block), true);
        showToast('Duplicated request.');
        return;
      }
      const moveButton = event.target.closest('[data-move-block]');
      if (moveButton) {
        const direction = moveButton.getAttribute('data-move-block');
        if (direction === 'up' && block.previousElementSibling) block.previousElementSibling.before(block);
        if (direction === 'down' && block.nextElementSibling) block.nextElementSibling.after(block);
        refreshPrompt();
      }
    });

    blockList.addEventListener('input', refreshPrompt);
    blockList.addEventListener('change', (event) => {
      const block = event.target.closest('[data-prompt-block]');
      if (block) refreshBlockControls(block, blockData(block));
      refreshPrompt();
    });

    sceneSelect?.addEventListener('change', refreshAllBlocks);
    modeSelect?.addEventListener('change', refreshPrompt);
    presetLoadSelects.forEach((select) => {
      select.addEventListener('change', () => syncPresetFields(select.value));
      select.addEventListener('input', () => syncPresetFields(select.value));
    });
    presetFormSelect?.addEventListener('change', () => syncPresetFields(presetFormSelect.value));
    presetFormSelect?.addEventListener('input', () => syncPresetFields(presetFormSelect.value));

    promptBuilder.querySelectorAll('[data-copy-generated-prompt]').forEach((button) => {
      button.addEventListener('click', async () => {
        refreshPrompt();
        const text = output ? output.value : '';
        try {
          await navigator.clipboard.writeText(text);
        } catch (error) {
          const area = document.createElement('textarea');
          area.value = text;
          document.body.appendChild(area);
          area.select();
          document.execCommand('copy');
          area.remove();
        }
        showToast('Copied prompt.');
      });
    });

    presetForm?.addEventListener('submit', (event) => {
      refreshPrompt();
      const submitter = event.submitter;
      const action = submitter ? submitter.value : '';
      const presetId = presetFormSelect ? presetFormSelect.value : '';
      if ((action === 'update_prompt_builder_preset' || action === 'archive_prompt_builder_preset') && !presetId) {
        event.preventDefault();
        showToast('Choose a preset first.');
        return;
      }
      if (action === 'update_prompt_builder_preset' && !window.confirm('Update the selected prompt preset?')) {
        event.preventDefault();
      }
      if (action === 'archive_prompt_builder_preset' && !window.confirm('Archive the selected prompt preset?')) {
        event.preventDefault();
      }
    });

    const initialPresetId = (presetLoadSelects.find((select) => select.value)?.value || presetFormSelect?.value || '').trim();
    if (initialPresetId) {
      syncPresetFields(initialPresetId);
    } else {
      applyConfig({ scene_id: selectedSceneId(), mode: selectedMode(), blocks: defaultBlocks() });
    }
  }
})();
