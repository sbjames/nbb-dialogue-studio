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

  function setupAiClusterAssistLegacy(root) {
    const config = window.NBB_AI_ASSIST;
    if (!config?.endpoints?.cluster) return;
    const scope = root && root.querySelectorAll ? root : document;
    const triggers = [
      ...(scope.matches && scope.matches('[data-ai-cluster-open]') ? [scope] : []),
      ...Array.from(scope.querySelectorAll('[data-ai-cluster-open]')),
    ];
    if (!triggers.length) return;

    const cssEscape = (value) => window.CSS?.escape ? window.CSS.escape(String(value)) : String(value).replace(/["\\]/g, '\\$&');
    const hashText = (text) => {
      let hash = 2166136261;
      for (let i = 0; i < text.length; i += 1) {
        hash ^= text.charCodeAt(i);
        hash += (hash << 1) + (hash << 4) + (hash << 7) + (hash << 8) + (hash << 24);
      }
      return String(hash >>> 0);
    };
    const state = window.NBB_AI_CLUSTER_STATE || {
      modal: null,
      trigger: null,
      bootstrap: null,
      fields: [],
      locked: new Set(),
      providerId: '',
      modelRequestId: 0,
      busy: false,
    };
    window.NBB_AI_CLUSTER_STATE = state;

    async function api(payload) {
      const response = await fetch(config.endpoints.cluster, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': config.csrfToken },
        body: JSON.stringify({ csrf_token: config.csrfToken, ...payload }),
      });
      const json = await response.json();
      if (!json.ok) throw new Error(json.error || 'AI Cluster Assist request failed.');
      return json.data;
    }

    async function draftApi(action, payload = {}) {
      const draftConfig = window.NBB_DGEN_DRAFTS;
      if (!draftConfig?.draftApiUrl) throw new Error('Dialogue Writer draft API is unavailable.');
      const response = await fetch(draftConfig.draftApiUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action, csrf_token: draftConfig.csrfToken, ...payload }),
      });
      const json = await response.json().catch(() => ({}));
      if (!response.ok || !json.ok) throw new Error(json.error || 'Exchange row version request failed.');
      return json.data;
    }

    function modal() {
      if (state.modal) return state.modal;
      const element = document.createElement('div');
      element.className = 'ai-assist-modal ai-cluster-modal';
      element.setAttribute('role', 'dialog');
      element.setAttribute('aria-modal', 'true');
      element.setAttribute('aria-labelledby', 'ai-cluster-title');
      element.hidden = true;
      element.innerHTML = `
        <section class="ai-assist-dialog ai-cluster-dialog">
          <header class="ai-assist-header">
            <div>
              <p class="eyebrow">AI Cluster Assist</p>
              <h2 id="ai-cluster-title" data-ai-cluster-title>Scene setup</h2>
            </div>
            <button type="button" class="btn ghost ai-assist-close" data-ai-cluster-close aria-label="Close AI Cluster Assist">Close</button>
          </header>
          <div class="ai-assist-status" data-ai-cluster-status></div>
          <div class="ai-cluster-grid">
            <section class="ai-assist-section">
              <h3>Fields</h3>
              <div class="ai-cluster-field-list" data-ai-cluster-fields></div>
            </section>
            <section class="ai-assist-section">
              <h3>Run</h3>
              <label class="field">Goal / request
                <textarea rows="4" data-ai-cluster-goal placeholder="Coordinate these fields into one stronger scene setup."></textarea>
              </label>
              <label class="field">Provider
                <select data-ai-cluster-provider></select>
              </label>
              <label class="field">Model
                <select data-ai-cluster-model></select>
              </label>
              <div class="dialogue-actions">
                <button type="button" class="btn primary" data-ai-cluster-generate>Generate proposals</button>
                <button type="button" class="btn" data-ai-cluster-close>Cancel</button>
              </div>
            </section>
            <section class="ai-assist-section wide">
              <h3>Proposals</h3>
              <div data-ai-cluster-message class="muted"></div>
              <div class="ai-cluster-proposals" data-ai-cluster-proposals></div>
            </section>
          </div>
        </section>`;
      document.body.append(element);
      element.querySelectorAll('[data-ai-cluster-close]').forEach((button) => button.addEventListener('click', close));
      element.querySelector('[data-ai-cluster-generate]')?.addEventListener('click', generate);
      element.querySelector('[data-ai-cluster-provider]')?.addEventListener('change', syncModels);
      document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !element.hidden) close();
      });
      state.modal = element;
      return element;
    }

    function query(selector) {
      return modal().querySelector(selector);
    }

    function setStatus(text, kind) {
      const status = query('[data-ai-cluster-status]');
      if (!status) return;
      status.textContent = text || '';
      status.className = `ai-assist-status ${kind || ''}`;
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

    function fieldRows(cluster) {
      return Object.entries(cluster.fields || {}).map(([fieldKey, field]) => {
        const target = document.querySelector(`[data-ai-cluster-field="${cssEscape(fieldKey)}"]`);
        return target ? {
          fieldKey,
          label: field.label || fieldKey,
          role: field.role || '',
          target,
          snapshot: target.value || '',
          snapshotHash: hashText(target.value || ''),
        } : null;
      }).filter(Boolean);
    }

    function renderFields() {
      const list = query('[data-ai-cluster-fields]');
      if (!list) return;
      list.innerHTML = '';
      state.fields.forEach((field) => {
        const row = document.createElement('label');
        row.className = 'ai-cluster-field-row';
        const checked = state.locked.has(field.fieldKey) ? '' : ' checked';
        row.innerHTML = `<input type="checkbox" data-ai-cluster-include value="${field.fieldKey}"${checked}><span><strong>${field.label}</strong><small>${field.role}</small></span>`;
        row.querySelector('input')?.addEventListener('change', (event) => {
          if (event.target.checked) state.locked.delete(field.fieldKey);
          else state.locked.add(field.fieldKey);
        });
        list.append(row);
      });
    }

    async function open(trigger) {
      state.trigger = trigger;
      const clusterKey = trigger.dataset.aiClusterKey || 'scene.setup';
      const entityId = trigger.dataset.aiClusterEntityId || '';
      const dialog = modal();
      dialog.hidden = false;
      document.body.classList.add('has-open-modal');
      query('[data-ai-cluster-title]').textContent = 'Scene setup';
      query('[data-ai-cluster-proposals]').innerHTML = '';
      query('[data-ai-cluster-message]').textContent = '';
      setStatus('Loading cluster...', '');
      try {
        state.bootstrap = await api({ action: 'bootstrap', cluster_key: clusterKey, entity_id: entityId });
        state.fields = fieldRows(state.bootstrap.cluster);
        state.locked = new Set();
        renderFields();
        const providers = state.bootstrap.providers || [];
        const defaultProvider = providers.find((provider) => provider.execution_mode === 'browser_local') || providers.find((provider) => Number(provider.is_default) === 1) || providers[0];
        const providerSelect = query('[data-ai-cluster-provider]');
        populateSelect(providerSelect, providers, (provider) => `${provider.name} (${provider.execution_mode})`, (provider) => provider.id, defaultProvider?.id);
        providers.forEach((provider) => {
          const option = providerSelect?.querySelector(`option[value="${provider.id}"]`);
          if (!option) return;
          option.dataset.executionMode = provider.execution_mode;
          option.dataset.model = provider.model || '';
          option.dataset.baseUrl = provider.base_url || '';
        });
        state.providerId = providerSelect?.value || '';
        syncModels();
        setStatus(`${state.fields.length} scene setup fields ready. Locked fields stay manual-editable.`, 'success');
        query('[data-ai-cluster-goal]')?.focus();
      } catch (err) {
        setStatus(err.message, 'danger');
      }
    }

    function close() {
      modal().hidden = true;
      document.body.classList.remove('has-open-modal');
    }

    function syncModels() {
      const providerSelect = query('[data-ai-cluster-provider]');
      const modelSelect = query('[data-ai-cluster-model]');
      const selected = providerSelect?.selectedOptions[0];
      state.providerId = providerSelect?.value || '';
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
          const preferred = ids.find((id) => id.includes('gemma-4-26b-a4b-qat')) || baseModel || ids[0];
          populateSelect(modelSelect, ids.map((id) => ({ id })), (model) => model.id, (model) => model.id, preferred);
        })
        .catch(() => {
          if (baseModel) populateSelect(modelSelect, [{ id: baseModel }], (model) => model.id, (model) => model.id, baseModel);
        });
    }

    function payload(action) {
      return {
        action,
        cluster_key: state.trigger?.dataset.aiClusterKey || 'scene.setup',
        entity_id: state.trigger?.dataset.aiClusterEntityId || '',
        fields: Object.fromEntries(state.fields.map((field) => [field.fieldKey, field.target.value || ''])),
        locked_fields: Array.from(state.locked),
        goal: query('[data-ai-cluster-goal]')?.value || '',
        provider_profile_id: Number(query('[data-ai-cluster-provider]')?.value || 0),
        model: query('[data-ai-cluster-model]')?.value || '',
      };
    }

    async function generate() {
      if (state.busy) return;
      const selected = state.fields.filter((field) => !state.locked.has(field.fieldKey));
      if (!selected.length) {
        setStatus('Select at least one field for AI changes.', 'danger');
        return;
      }
      state.busy = true;
      query('[data-ai-cluster-generate]').disabled = true;
      query('[data-ai-cluster-proposals]').innerHTML = '';
      query('[data-ai-cluster-message]').textContent = '';
      setStatus('Generating cluster proposals...', '');
      try {
        const provider = (state.bootstrap.providers || []).find((item) => Number(item.id) === Number(query('[data-ai-cluster-provider]')?.value || 0));
        let result;
        if (String(provider?.execution_mode) === 'browser_local') {
          const start = await api(payload('start-local-run'));
          let providerResponse;
          try {
            const response = await fetch(start.local_request.url, {
              method: 'POST',
              headers: start.local_request.headers,
              body: JSON.stringify(start.local_request.body),
            });
            providerResponse = await response.json();
          } catch (err) {
            throw new Error(`LM Studio unavailable or CORS blocked: ${err.message}`);
          }
          result = await api({ action: 'complete-local-run', run_id: start.run_id, nonce: start.nonce, provider_response: providerResponse });
        } else {
          result = await api(payload('generate'));
        }
        renderProposals(result);
        setStatus('Proposals ready. Apply selected fields, then use the dialogue writer save control to persist.', 'success');
      } catch (err) {
        setStatus(err.message, 'danger');
      } finally {
        state.busy = false;
        query('[data-ai-cluster-generate]').disabled = false;
      }
    }

    function renderProposals(result) {
      query('[data-ai-cluster-message]').textContent = result.assistant_message || '';
      const wrap = query('[data-ai-cluster-proposals]');
      wrap.innerHTML = '';
      if (!(result.proposals || []).length) {
        wrap.innerHTML = '<p class="muted">No field changes proposed.</p>';
        return;
      }
      (result.proposals || []).forEach((proposal) => {
        const field = state.fields.find((item) => item.fieldKey === proposal.field_key);
        if (!field) return;
        const card = document.createElement('section');
        card.className = 'ai-cluster-proposal';
        card.innerHTML = `
          <header><strong>${field.label}</strong><span class="badge">Proposal</span></header>
          <div class="ai-assist-comparison">
            <div><strong>Current</strong><pre></pre></div>
            <label class="field"><strong>Proposed</strong><textarea rows="5" data-ai-cluster-proposal-value></textarea></label>
          </div>
          <p class="muted"></p>
          <div class="dialogue-actions">
            <button type="button" class="btn primary" data-ai-cluster-apply>Apply to draft</button>
            <button type="button" class="btn" data-ai-cluster-skip>Skip</button>
          </div>`;
        card.querySelector('pre').textContent = field.target.value || '';
        card.querySelector('textarea').value = proposal.value || '';
        card.querySelector('p').textContent = proposal.rationale || '';
        card.querySelector('[data-ai-cluster-apply]')?.addEventListener('click', () => applyProposal(field, card));
        card.querySelector('[data-ai-cluster-skip]')?.addEventListener('click', () => card.remove());
        wrap.append(card);
      });
    }

    function applyProposal(field, card) {
      if (field.snapshotHash !== hashText(field.target.value || '') && !window.confirm(`${field.label} changed since proposals were generated. Apply anyway?`)) {
        return;
      }
      const value = card.querySelector('[data-ai-cluster-proposal-value]')?.value || '';
      field.target.value = value;
      field.target.dispatchEvent(new Event('input', { bubbles: true }));
      field.target.dispatchEvent(new Event('change', { bubbles: true }));
      field.target.closest('.dw-scene-field, label')?.classList.add('is-ai-cluster-changed');
      field.snapshot = value;
      field.snapshotHash = hashText(value);
      card.classList.add('is-applied');
      setStatus(`${field.label} applied to draft. Save the scene fields to persist.`, 'success');
      showToast('Applied to draft.');
    }

    triggers.forEach((trigger) => {
      if (trigger.dataset.aiClusterEnhanced === '1') return;
      trigger.dataset.aiClusterEnhanced = '1';
      trigger.addEventListener('click', () => open(trigger));
    });
  }

  function createAiClusterAssistController(config, options = {}) {
    const triggerSelector = options.triggerSelector || '[data-ai-cluster-open]';
    const enhancementFlag = options.enhancementFlag || 'aiClusterV2Enhanced';
    const modalClass = options.modalClass || 'ai-cluster-assist';
    const modalId = options.modalId || 'ai-cluster';
    const assistantName = options.assistantName || 'AI Cluster Assist';
    const fieldsHeading = options.fieldsHeading || 'Fields';
    const chatHeading = options.chatHeading || 'AI Chat';
    const chatPlaceholder = options.chatPlaceholder || 'Ask the AI to adjust this cluster...';
    const generateLabel = options.generateLabel || 'Generate cluster';
    const applyLabel = options.applyLabel || 'Apply to draft fields';
    const proposalHeading = options.proposalHeading || 'Proposed Changes';
    const emptyChatMessage = options.emptyChatMessage || 'Ask for a coordinated adjustment, or generate a complete cluster review.';
    const populateBlankFieldsOnOpen = Boolean(options.populateBlankFieldsOnOpen);
    // Shared Cluster Assist instances (Character, Scene, Exchange, etc.) all
    // support a discussion-first mode unless a caller explicitly opts out.
    const chatOnlyAvailable = options.chatOnlyAvailable !== false;
    const runtime = {
      sessions: new Map(),
      modal: null,
      active: null,
      trigger: null,
      scope: null,
      moved: [],
      busy: false,
      modelRequestId: 0,
      quick: null,
      contextOpen: false,
      contextBuilder: null,
    };

    const qs = (selector, root = runtime.modal) => root?.querySelector(selector) || null;
    const qsa = (selector, root = runtime.modal) => Array.from(root?.querySelectorAll(selector) || []);

    async function api(payload) {
      const response = await fetch(config.endpoints.cluster, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': config.csrfToken },
        body: JSON.stringify({ csrf_token: config.csrfToken, ...payload }),
      });
      const json = await response.json().catch(() => ({}));
      if (!response.ok || !json.ok) throw new Error(json.error || `AI Cluster Assist failed (HTTP ${response.status}).`);
      return json.data;
    }

    function ensureModal(host) {
      if (runtime.modal) {
        if (!runtime.modal.isConnected) host.append(runtime.modal);
        return runtime.modal;
      }
      const modal = document.createElement('div');
      modal.className = modalClass;
      modal.hidden = true;
      modal.innerHTML = `
        <div class="ai-cluster-backdrop" data-ai-cluster-close></div>
        <section class="ai-cluster-workspace" role="dialog" aria-modal="true" aria-labelledby="${modalId}-heading" aria-busy="false">
          <header class="ai-cluster-header">
            <div class="ai-cluster-heading-group">
              <p id="${modalId}-heading" class="ai-cluster-eyebrow">${assistantName}</p>
              <div class="ai-cluster-title-row">
                <label class="sr-only" for="${modalId}-selector">Cluster</label>
                <select id="${modalId}-selector" data-ai-cluster-selector aria-label="Cluster"></select>
                <span class="ai-cluster-sync"><span aria-hidden="true"></span> Synced</span>
              </div>
              <p class="ai-cluster-goal" data-ai-cluster-main-goal></p>
            </div>
            <div class="ai-cluster-header-actions">
              <button type="button" class="ai-cluster-pill" data-ai-cluster-prompts>Prompts</button>
              <button type="button" class="ai-cluster-pill" data-ai-cluster-context>Custom context</button>
              <label class="sr-only" for="${modalId}-prompt">Prompt</label>
              <select id="${modalId}-prompt" class="ai-cluster-pill" data-ai-cluster-prompt aria-label="Prompt variant"></select>
              <button type="button" class="ai-cluster-icon-button" data-ai-cluster-close aria-label="Close ${assistantName}" title="Close">x</button>
            </div>
          </header>
          <div class="ai-cluster-status" data-ai-cluster-status role="status"></div>
          <div class="ai-cluster-layout">
            <section class="ai-cluster-fields-pane" aria-labelledby="${modalId}-fields-heading">
              <div class="ai-cluster-section-head">
                <h2 id="${modalId}-fields-heading">${fieldsHeading}</h2>
                <div class="ai-cluster-section-actions">
                  <span class="ai-cluster-count" data-ai-cluster-field-count></span>
                  <button type="button" class="ai-cluster-subtle-button" data-ai-cluster-generate>${generateLabel}</button>
                </div>
              </div>
              <div class="ai-cluster-field-cards" data-ai-cluster-field-cards></div>
            </section>
            <aside class="ai-cluster-assistant-pane">
              <section class="ai-cluster-chat-panel" aria-labelledby="${modalId}-chat-heading">
                <header class="ai-cluster-panel-head">
                  <h2 id="${modalId}-chat-heading">${chatHeading}</h2>
                  <div class="ai-cluster-chat-controls">
                    ${chatOnlyAvailable ? '<label class="ai-cluster-chat-only"><input type="checkbox" data-ai-cluster-chat-only checked> Chat only</label>' : ''}
                    <button type="button" class="ai-cluster-chat-focus" data-ai-cluster-clear-focus hidden></button>
                    <label class="sr-only" for="${modalId}-provider">Provider</label>
                    <select id="${modalId}-provider" data-ai-cluster-provider aria-label="AI provider"></select>
                    <label class="sr-only" for="${modalId}-model">Model</label>
                    <select id="${modalId}-model" data-ai-cluster-model aria-label="AI model"></select>
                    <label class="sr-only" for="${modalId}-temperature">Temperature</label>
                    <input id="${modalId}-temperature" data-ai-cluster-temperature type="number" min="0" max="2" step="0.1" value="0.7" title="Temperature" aria-label="Temperature">
                    <button type="button" class="ai-cluster-subtle-button" data-ai-cluster-clear-chat>Clear chat</button>
                  </div>
                </header>
                <div class="ai-cluster-chat" data-ai-cluster-chat aria-live="polite"></div>
                <div class="ai-cluster-composer">
                  <label class="sr-only" for="${modalId}-message">Ask ${assistantName}</label>
                  <textarea id="${modalId}-message" rows="2" data-ai-cluster-message placeholder="${chatPlaceholder}"></textarea>
                  <button type="button" class="ai-cluster-send" data-ai-cluster-send>Send</button>
                </div>
                <button type="button" class="ai-cluster-apply-bar" data-ai-cluster-apply>${applyLabel}</button>
              </section>
              <section class="ai-cluster-proposal-panel" aria-labelledby="${modalId}-proposals-heading">
                <header class="ai-cluster-panel-head">
                  <h2 id="${modalId}-proposals-heading">${proposalHeading}</h2>
                  <span class="ai-cluster-count" data-ai-cluster-proposal-count>0 changes</span>
                </header>
                <div class="ai-cluster-proposals" data-ai-cluster-proposals></div>
                <footer class="ai-cluster-proposal-actions">
                  <button type="button" class="ai-cluster-reject" data-ai-cluster-reject>Reject all</button>
                  <button type="button" class="ai-cluster-change" data-ai-cluster-apply>Change Fields (0)</button>
                </footer>
              </section>
            </aside>
          </div>
          <div class="ai-cluster-mobile-bar">
            <span data-ai-cluster-mobile-count>No proposed changes</span>
            <button type="button" class="ai-cluster-change" data-ai-cluster-apply>Change Fields</button>
          </div>
          <section class="ai-cluster-side-sheet" data-ai-cluster-context-sheet hidden aria-labelledby="ai-cluster-context-heading">
            <header class="ai-cluster-panel-head">
              <div><p class="ai-cluster-eyebrow">Packet Builder</p><h2 id="ai-cluster-context-heading">Context</h2></div>
              <button type="button" class="ai-cluster-icon-button" data-ai-cluster-context-close aria-label="Close context">x</button>
            </header>
            <p class="ai-cluster-context-note">Current unsaved field values take priority over saved values. Hidden prompts and credentials are never shown here.</p>
            <div class="ai-cluster-context-list" data-ai-cluster-context-builder></div>
          </section>
          <div class="ai-cluster-quick-layer" data-ai-cluster-quick-layer hidden>
            <div class="ai-cluster-quick-backdrop" data-ai-cluster-quick-close></div>
            <section class="ai-cluster-quick-dialog" role="dialog" aria-modal="true" aria-labelledby="ai-cluster-quick-heading">
              <header class="ai-cluster-panel-head">
                <div><p class="ai-cluster-eyebrow">AI Quick Edit</p><h2 id="ai-cluster-quick-heading" data-ai-cluster-quick-title></h2></div>
                <button type="button" class="ai-cluster-icon-button" data-ai-cluster-quick-close aria-label="Close quick editor">x</button>
              </header>
              <label class="ai-cluster-quick-field">Current value<pre data-ai-cluster-quick-current></pre></label>
              <label class="ai-cluster-quick-field">Instruction<textarea rows="3" data-ai-cluster-quick-instruction placeholder="Tell the AI what to change about this field..."></textarea></label>
              <div class="ai-cluster-quick-context" data-ai-cluster-quick-context></div>
              <button type="button" class="ai-cluster-quick-generate" data-ai-cluster-quick-generate>Generate replacement</button>
              <div class="ai-cluster-quick-result" data-ai-cluster-quick-result hidden>
                <strong>Proposed replacement</strong>
                <textarea rows="5" data-ai-cluster-quick-value></textarea>
                <p data-ai-cluster-quick-reason></p>
              </div>
              <footer class="ai-cluster-proposal-actions">
                <button type="button" class="ai-cluster-reject" data-ai-cluster-quick-close>Cancel</button>
                <button type="button" class="ai-cluster-change" data-ai-cluster-quick-apply disabled>Apply</button>
              </footer>
            </section>
          </div>
          <div class="sr-only" data-ai-cluster-live aria-live="polite"></div>
        </section>`;
      host.append(modal);
      runtime.modal = modal;

      qsa('[data-ai-cluster-close]', modal).forEach((button) => button.addEventListener('click', close));
      qsa('[data-ai-cluster-apply]', modal).forEach((button) => button.addEventListener('click', applySelected));
      qs('[data-ai-cluster-reject]', modal)?.addEventListener('click', rejectAll);
      qs('[data-ai-cluster-send]', modal)?.addEventListener('click', sendChat);
      qs('[data-ai-cluster-generate]', modal)?.addEventListener('click', generateCluster);
      qs('[data-ai-cluster-chat-only]', modal)?.addEventListener('change', (event) => {
        if (!runtime.active) return;
        runtime.active.chatOnly = event.target.checked;
        syncChatOnly(runtime.active);
      });
      qs('[data-ai-cluster-clear-chat]', modal)?.addEventListener('click', clearChat);
      qs('[data-ai-cluster-provider]', modal)?.addEventListener('change', syncModels);
      qs('[data-ai-cluster-prompt]', modal)?.addEventListener('change', saveControls);
      qs('[data-ai-cluster-temperature]', modal)?.addEventListener('change', saveControls);
      qs('[data-ai-cluster-model]', modal)?.addEventListener('change', saveControls);
      qs('[data-ai-cluster-prompts]', modal)?.addEventListener('click', openPromptLibrary);
      qs('[data-ai-cluster-context]', modal)?.addEventListener('click', openContext);
      qs('[data-ai-cluster-context-close]', modal)?.addEventListener('click', closeContext);
      qs('[data-ai-cluster-clear-focus]', modal)?.addEventListener('click', () => setChatFocus(null));
      qsa('[data-ai-cluster-quick-close]', modal).forEach((button) => button.addEventListener('click', closeQuick));
      qs('[data-ai-cluster-quick-generate]', modal)?.addEventListener('click', generateQuick);
      qs('[data-ai-cluster-quick-apply]', modal)?.addEventListener('click', applyQuick);
      qs('[data-ai-cluster-message]', modal)?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey) {
          event.preventDefault();
          sendChat();
        }
      });
      modal.addEventListener('keydown', handleKeys);
      return modal;
    }

    function sessionKey(trigger) {
      return `${trigger.dataset.aiClusterKey || ''}:${trigger.dataset.aiClusterEntityId || ''}`;
    }

    function getSession(trigger) {
      const key = sessionKey(trigger);
      if (!runtime.sessions.has(key)) {
        runtime.sessions.set(key, {
          key,
          bootstrap: null,
          fields: [],
          locked: new Set(),
          changed: new Map(),
          proposals: new Map(),
          chat: [],
          fieldChats: new Map(),
          focusedFieldKey: null,
          providerId: '',
          model: '',
          promptId: '',
          temperature: 0.7,
          contextPayload: null,
          contextPacket: null,
          initialPopulationAttempted: false,
          chatOnly: chatOnlyAvailable,
        });
      }
      return runtime.sessions.get(key);
    }

    function enhance(root) {
      const scope = root && root.querySelectorAll ? root : document;
      const triggers = [
        ...(scope.matches?.(triggerSelector) ? [scope] : []),
        ...qsa(triggerSelector, scope),
      ];
      triggers.forEach((trigger) => {
        if (trigger.dataset[enhancementFlag] === '1') return;
        trigger.dataset[enhancementFlag] = '1';
        trigger.addEventListener('click', () => open(trigger));
      });
    }

    async function open(trigger) {
      if (runtime.active) close();
      const scope = trigger.closest('[data-ai-cluster-scope]');
      if (!scope) {
        showToast('Cluster field scope is missing.');
        return;
      }
      const host = trigger.closest('[data-dw-root]') || document.body;
      ensureModal(host);
      runtime.trigger = trigger;
      runtime.scope = scope;
      runtime.active = getSession(trigger);
      runtime.modal.hidden = false;
      document.body.classList.add('has-open-modal');
      setStatus('Loading cluster context...', 'loading');
      setBusy(true);
      try {
        const session = runtime.active;
        if (!session.bootstrap) {
          session.bootstrap = await api({
            action: 'bootstrap',
            cluster_key: trigger.dataset.aiClusterKey,
            entity_id: trigger.dataset.aiClusterEntityId,
            parent_scene_id: trigger.dataset.aiClusterParentSceneId || '',
          });
        }
        resolveFields(session);
        renderHeader(session);
        renderProviderControls(session);
        syncChatOnly(session, false);
        moveFields(session);
        renderChat(session);
        renderProposals(session);
        renderContext(session);
        if (populateBlankFieldsOnOpen) {
          await populateBlankFields(session);
        } else {
          setStatus(chatOnlyAvailable && session.chatOnly
            ? 'Chat-only mode is on. Discussion will not create field proposals.'
            : 'Ready. Current draft fields are synced.', 'ready');
        }
        qs('[data-ai-cluster-message]')?.focus();
      } catch (error) {
        setStatus(error.message, 'error');
      } finally {
        setBusy(false);
      }
    }

    function resolveFields(session) {
      const cluster = session.bootstrap.cluster;
      const fields = [];
      Object.entries(cluster.fields || {}).forEach(([key, definition]) => {
        const control = runtime.scope.querySelector(`[data-ai-cluster-field="${cssEscape(key)}"]`);
        if (!control) throw new Error(`${definition.label || key} is not available in this editor.`);
        if (!['INPUT', 'TEXTAREA', 'SELECT'].includes(control.tagName)) throw new Error(`${definition.label || key} uses an unsupported control.`);
        fields.push({ key, definition, control, card: null, placeholder: null, onInput: null });
      });
      session.fields = fields;
    }

    function renderHeader(session) {
      const cluster = session.bootstrap.cluster;
      populateSelect(qs('[data-ai-cluster-selector]'), session.bootstrap.clusters || [cluster], (item) => item.label, (item) => item.cluster_key, cluster.cluster_key);
      qs('[data-ai-cluster-main-goal]').textContent = `Main goal: ${cluster.main_goal}`;
      qs('[data-ai-cluster-field-count]').textContent = `${session.fields.length} fields`;
      const prompts = session.bootstrap.prompts || [];
      const defaultPrompt = prompts.find((item) => item.is_default) || prompts[0];
      if (!prompts.some((item) => String(item.id) === String(session.promptId))) session.promptId = String(defaultPrompt?.id || '');
      populateSelect(qs('[data-ai-cluster-prompt]'), prompts, (item) => item.is_default ? 'Prompt: Default' : `${item.name}${item.version ? ` v${item.version}` : ''}`, (item) => item.id, session.promptId);
    }

    function promptFieldKey() {
      return `cluster.${String(runtime.trigger?.dataset.aiClusterKey || '').replaceAll('.', '_')}`;
    }

    async function refreshPromptLibrary() {
      if (!runtime.active || !runtime.trigger) return;
      try {
        const data = await api({
          action: 'bootstrap',
          cluster_key: runtime.trigger.dataset.aiClusterKey,
          entity_id: runtime.trigger.dataset.aiClusterEntityId,
          parent_scene_id: runtime.trigger.dataset.aiClusterParentSceneId || '',
        });
        runtime.active.bootstrap.prompts = data.prompts || [];
        renderHeader(runtime.active);
        setStatus('Prompt library refreshed.', 'ready');
      } catch (error) {
        setStatus(error.message, 'error');
      }
    }

    function openPromptLibrary() {
      if (!runtime.active || !runtime.trigger) return;
      if (!window.NbbAiPromptLibrary?.open) {
        setStatus('Prompt library is unavailable.', 'error');
        return;
      }
      window.NbbAiPromptLibrary.open({
        fieldKey: promptFieldKey(),
        label: runtime.active.bootstrap.cluster.label,
        trigger: qs('[data-ai-cluster-prompts]'),
        sceneId: Number(runtime.trigger.dataset.aiClusterParentSceneId || 0),
        focusedDraftId: runtime.trigger.dataset.aiClusterEntityType === 'exchange_draft'
          ? Number(runtime.trigger.dataset.aiClusterEntityId || 0)
          : 0,
        onClose: refreshPromptLibrary,
      }).catch((error) => setStatus(error.message, 'error'));
    }

    function renderProviderControls(session) {
      const providers = session.bootstrap.providers || [];
      const preferred = providers.find((item) => item.execution_mode === 'browser_local') || providers.find((item) => Number(item.is_default) === 1) || providers[0];
      session.providerId = session.providerId || String(preferred?.id || '');
      const select = qs('[data-ai-cluster-provider]');
      populateSelect(select, providers, (item) => item.name, (item) => item.id, session.providerId);
      providers.forEach((provider) => {
        const option = select?.querySelector(`option[value="${cssEscape(provider.id)}"]`);
        if (!option) return;
        option.dataset.executionMode = provider.execution_mode || '';
        option.dataset.model = provider.model || '';
        option.dataset.baseUrl = provider.base_url || '';
        option.dataset.temperature = String(provider.default_temperature ?? 0.7);
      });
      qs('[data-ai-cluster-temperature]').value = String(session.temperature ?? preferred?.default_temperature ?? 0.7);
      syncModels();
    }

    function syncChatOnly(session, announceChange = true) {
      if (!chatOnlyAvailable || !session) return;
      const checkbox = qs('[data-ai-cluster-chat-only]');
      if (checkbox) checkbox.checked = Boolean(session.chatOnly);
      const generate = qs('[data-ai-cluster-generate]');
      if (generate) {
        generate.disabled = runtime.busy || session.chatOnly;
        generate.title = session.chatOnly ? 'Turn off Chat only when you are ready to generate field proposals.' : '';
      }
      if (announceChange) {
        setStatus(session.chatOnly
          ? 'Chat-only mode is on. Discussion will not create field proposals.'
          : 'Draft-edit mode is on. The AI can now prepare field proposals.', 'ready');
      }
    }

    function populateSelect(select, rows, labelFn, valueFn, selectedValue) {
      if (!select) return;
      select.replaceChildren();
      rows.forEach((row) => {
        const option = document.createElement('option');
        option.value = String(valueFn(row));
        option.textContent = labelFn(row);
        option.selected = option.value === String(selectedValue || '');
        select.append(option);
      });
    }

    function syncModels() {
      if (!runtime.active) return;
      const providerSelect = qs('[data-ai-cluster-provider]');
      const modelSelect = qs('[data-ai-cluster-model]');
      const option = providerSelect?.selectedOptions[0];
      runtime.active.providerId = providerSelect?.value || '';
      const baseModel = String(option?.dataset.model || '').trim();
      const baseUrl = String(option?.dataset.baseUrl || '').replace(/\/+$/, '');
      populateSelect(modelSelect, baseModel ? [{ id: baseModel }] : [], (item) => item.id, (item) => item.id, runtime.active.model || baseModel);
      if (!/^https?:\/\/(?:127\.0\.0\.1|localhost|\[::1\]|::1)(?::\d+)?(?:\/|$)/i.test(baseUrl)) return;
      const requestId = runtime.modelRequestId + 1;
      runtime.modelRequestId = requestId;
      fetch(`${baseUrl}/models`, { headers: { Accept: 'application/json' } })
        .then((response) => response.ok ? response.json() : Promise.reject(new Error(`HTTP ${response.status}`)))
        .then((json) => {
          if (runtime.modelRequestId !== requestId || !runtime.active) return;
          const ids = Array.from(new Set((Array.isArray(json.data) ? json.data : []).map((item) => String(item.id || '').trim()).filter(Boolean)));
          if (baseModel && !ids.includes(baseModel)) ids.unshift(baseModel);
          const preferred = ids.find((id) => id.includes('gemma-4-26b-a4b-qat')) || runtime.active.model || baseModel || ids[0];
          populateSelect(modelSelect, ids.map((id) => ({ id })), (item) => item.id, (item) => item.id, preferred);
          runtime.active.model = preferred || '';
        })
        .catch(() => {
          if (baseModel) populateSelect(modelSelect, [{ id: baseModel }], (item) => item.id, (item) => item.id, baseModel);
        });
    }

    function saveControls() {
      if (!runtime.active) return;
      runtime.active.providerId = qs('[data-ai-cluster-provider]')?.value || '';
      runtime.active.model = qs('[data-ai-cluster-model]')?.value || '';
      runtime.active.promptId = qs('[data-ai-cluster-prompt]')?.value || '';
      runtime.active.temperature = clampTemperature(qs('[data-ai-cluster-temperature]')?.value);
      qs('[data-ai-cluster-temperature]').value = String(runtime.active.temperature);
    }

    function moveFields(session) {
      restoreFields();
      const container = qs('[data-ai-cluster-field-cards]');
      container.replaceChildren();
      session.fields.forEach((field) => {
        const card = document.createElement('article');
        card.className = 'ai-cluster-field-card';
        card.dataset.fieldKey = field.key;
        const header = document.createElement('header');
        const heading = document.createElement('div');
        const label = document.createElement('strong');
        label.textContent = field.definition.label;
        const help = document.createElement('small');
        help.textContent = field.definition.help || field.definition.role || '';
        heading.append(label, help);
        const state = document.createElement('span');
        state.className = 'ai-cluster-field-state';
        state.dataset.fieldState = '';
        header.append(heading, state);
        const controlWrap = document.createElement('div');
        controlWrap.className = 'ai-cluster-live-control';
        const placeholder = document.createComment(`ai-cluster-${field.key}`);
        field.control.parentNode.insertBefore(placeholder, field.control);
        field.control.classList.add('ai-cluster-bound-control');
        controlWrap.append(field.control);
        const actions = document.createElement('div');
        actions.className = 'ai-cluster-field-actions';
        const edit = document.createElement('button');
        edit.type = 'button';
        edit.className = 'ai-cluster-edit';
        edit.textContent = '+ AI edit';
        edit.addEventListener('click', () => openQuick(field));
        const focus = document.createElement('button');
        focus.type = 'button';
        focus.className = 'ai-cluster-focus';
        focus.dataset.fieldFocus = '';
        focus.addEventListener('click', () => setChatFocus(field));
        const lock = document.createElement('button');
        lock.type = 'button';
        lock.className = 'ai-cluster-lock';
        lock.dataset.fieldLock = '';
        lock.addEventListener('click', () => toggleLock(field.key));
        const revert = document.createElement('button');
        revert.type = 'button';
        revert.className = 'ai-cluster-revert';
        revert.dataset.fieldRevert = '';
        revert.textContent = 'Revert AI change';
        revert.addEventListener('click', () => revertField(field.key));
        actions.append(edit, focus, lock, revert);
        card.append(header, controlWrap, actions);
        container.append(card);
        field.card = card;
        field.placeholder = placeholder;
        field.onInput = () => {
          renderProposals(session);
        };
        field.control.addEventListener('input', field.onInput);
        runtime.moved.push(field);
        updateFieldCard(session, field);
      });
    }

    function restoreFields() {
      runtime.moved.forEach((field) => {
        field.control.removeEventListener('input', field.onInput);
        field.control.classList.remove('ai-cluster-bound-control');
        if (field.placeholder?.parentNode) {
          field.placeholder.parentNode.insertBefore(field.control, field.placeholder);
          field.placeholder.remove();
        }
      });
      runtime.moved = [];
    }

    function updateFieldCard(session, field) {
      if (!field.card) return;
      const locked = session.locked.has(field.key);
      const changed = (session.changed.get(field.key) || []).length > 0;
      const proposal = session.proposals.get(field.key);
      const stale = proposal ? field.control.value !== proposal.base_value : false;
      field.card.classList.toggle('is-locked', locked);
      field.card.classList.toggle('is-changed', changed);
      field.card.classList.toggle('has-proposal', Boolean(proposal));
      field.card.classList.toggle('is-stale', stale);
      const state = qs('[data-field-state]', field.card);
      state.textContent = stale ? 'Proposal stale' : proposal ? 'Change proposed' : changed ? 'AI changed' : '';
      const lock = qs('[data-field-lock]', field.card);
      lock.textContent = locked ? 'Locked' : 'Lock';
      lock.setAttribute('aria-pressed', locked ? 'true' : 'false');
      lock.title = locked ? 'Allow AI changes; manual editing remains available' : 'Prevent AI changes; manual editing remains available';
      const revert = qs('[data-field-revert]', field.card);
      revert.hidden = !changed;
      qs('.ai-cluster-edit', field.card).disabled = locked;
      const focus = qs('[data-field-focus]', field.card);
      const isFocused = session.focusedFieldKey === field.key;
      focus.disabled = locked;
      focus.textContent = isFocused ? 'Chat focused' : 'Focus chat';
      focus.setAttribute('aria-pressed', isFocused ? 'true' : 'false');
      focus.title = isFocused ? `Chat is focused on ${field.definition.label}` : `Discuss only ${field.definition.label} with the AI`;
    }

    function toggleLock(key) {
      const session = runtime.active;
      if (!session) return;
      if (session.locked.has(key)) session.locked.delete(key);
      else session.locked.add(key);
      if (session.locked.has(key) && session.focusedFieldKey === key) setChatFocus(null);
      const field = session.fields.find((item) => item.key === key);
      if (field) updateFieldCard(session, field);
      renderProposals(session);
    }

    function setChatFocus(field) {
      const session = runtime.active;
      if (!session || (field && session.locked.has(field.key))) return;
      session.focusedFieldKey = field?.key || null;
      if (field && !session.fieldChats.has(field.key)) session.fieldChats.set(field.key, []);
      session.fields.forEach((item) => updateFieldCard(session, item));
      renderChat(session);
      qs('[data-ai-cluster-message]')?.focus();
      setStatus(field
        ? `Chat focused on ${field.definition.label}. Only this field can be proposed.`
        : 'Chat returned to the full cluster.', 'ready');
    }

    function renderChat(session) {
      const container = qs('[data-ai-cluster-chat]');
      const focusedField = session.focusedFieldKey
        ? session.fields.find((field) => field.key === session.focusedFieldKey) || null
        : null;
      const chat = focusedField
        ? (session.fieldChats.get(focusedField.key) || [])
        : session.chat;
      const focusButton = qs('[data-ai-cluster-clear-focus]');
      const input = qs('[data-ai-cluster-message]');
      focusButton.hidden = !focusedField;
      focusButton.textContent = focusedField ? `Focused: ${focusedField.definition.label} ×` : '';
      input.placeholder = focusedField
        ? `Discuss ${focusedField.definition.label} in detail...`
        : chatPlaceholder;
      container.replaceChildren();
      if (!chat.length) {
        const empty = document.createElement('p');
        empty.className = 'ai-cluster-chat-empty';
        empty.textContent = focusedField
          ? `Chat is focused on ${focusedField.definition.label}. The AI can discuss and propose changes only for this field.`
          : emptyChatMessage;
        container.append(empty);
        return;
      }
      chat.forEach((message) => {
        const wrap = document.createElement('div');
        wrap.className = `ai-cluster-chat-message is-${message.role}`;
        const body = document.createElement('p');
        body.textContent = message.content;
        const time = document.createElement('time');
        time.textContent = message.time || 'Now';
        wrap.append(body, time);
        container.append(wrap);
      });
      container.scrollTop = container.scrollHeight;
    }

    async function sendChat() {
      if (runtime.busy || !runtime.active) return;
      const input = qs('[data-ai-cluster-message]');
      const message = input.value.trim();
      if (!message) {
        setStatus('Enter a request for the AI.', 'error');
        input.focus();
        return;
      }
      try {
        const focusedField = runtime.active.focusedFieldKey
          ? runtime.active.fields.find((field) => field.key === runtime.active.focusedFieldKey) || null
          : null;
        const result = await request(focusedField ? 'field_chat' : 'cluster_chat', message, focusedField?.key || null);
        const chat = focusedField
          ? (runtime.active.fieldChats.get(focusedField.key) || [])
          : runtime.active.chat;
        if (focusedField && !runtime.active.fieldChats.has(focusedField.key)) runtime.active.fieldChats.set(focusedField.key, chat);
        chat.push({ role: 'user', content: message, time: now() });
        chat.push({ role: 'assistant', content: result.assistant_message, time: now() });
        input.value = '';
        const chatOnly = chatOnlyAvailable && runtime.active.chatOnly;
        if (!chatOnly) mergeProposals(runtime.active, result.proposals || []);
        renderChat(runtime.active);
        renderProposals(runtime.active);
        setStatus(chatOnly
          ? 'Chat-only response received. No field proposals were created.'
          : result.proposals?.length ? 'Proposals ready for review.' : 'Response received. No field changes proposed.', 'ready');
      } catch (error) {
        setStatus(error.message, 'error');
      }
    }

    async function generateCluster() {
      if (runtime.busy || !runtime.active) return;
      if (chatOnlyAvailable && runtime.active.chatOnly) {
        setStatus('Turn off Chat only before generating cluster field proposals.', 'error');
        return;
      }
      if (runtime.active.focusedFieldKey) setChatFocus(null);
      const input = qs('[data-ai-cluster-message]');
      const message = input.value.trim() || 'Review the whole cluster and propose only the coordinated changes that materially improve it.';
      try {
        const result = await request('generate_cluster', message, null);
        runtime.active.chat.push({ role: 'user', content: message, time: now() });
        runtime.active.chat.push({ role: 'assistant', content: result.assistant_message, time: now() });
        if (input.value.trim()) input.value = '';
        mergeProposals(runtime.active, result.proposals || []);
        renderChat(runtime.active);
        renderProposals(runtime.active);
        setStatus(result.proposals?.length ? 'Cluster review complete. Select the changes to apply.' : 'Cluster review complete. No changes proposed.', 'ready');
      } catch (error) {
        setStatus(error.message, 'error');
      }
    }

    async function populateBlankFields(session) {
      if (session.initialPopulationAttempted) {
        setStatus('Ready. Current draft fields are synced.', 'ready');
        return;
      }
      session.initialPopulationAttempted = true;
      const blankKeys = new Set(session.fields
        .filter((field) => !String(field.control.value || '').trim())
        .map((field) => field.key));
      if (!blankKeys.size) {
        setStatus('Ready. Current draft fields are synced.', 'ready');
        return;
      }
      const message = 'Create a complete first pass for every blank exchange field. Preserve every field that already has a value, make the dramatic turn playable, and do not leave any blank field unaddressed.';
      try {
        const result = await request('generate_cluster', message, null);
        session.chat.push({ role: 'user', content: message, time: now() });
        session.chat.push({ role: 'assistant', content: result.assistant_message, time: now() });
        mergeProposals(session, result.proposals || []);
        session.proposals.forEach((proposal, key) => {
          if (!blankKeys.has(key)) proposal.accepted = false;
        });
        renderChat(session);
        renderProposals(session);
        applySelected();
      } catch (error) {
        setStatus(`Exchange field generation could not start: ${error.message}`, 'error');
      }
    }

    async function request(mode, message, targetFieldKey) {
      const session = runtime.active;
      if (!session) throw new Error('No cluster is open.');
      saveControls();
      setBusy(true);
      setStatus(mode === 'quick_edit' ? 'Generating a field replacement...' : 'AI is reviewing the connected fields...', 'loading');
      const chatOnly = chatOnlyAvailable && session.chatOnly && (mode === 'cluster_chat' || mode === 'field_chat');
      const requestMessage = chatOnly
        ? `${message}\n\nChat-only planning mode is active. Discuss the cluster without drafting edits. Return an empty proposals array.`
        : message;
      const payload = {
        schema_version: 1,
        mode,
        cluster_key: runtime.trigger.dataset.aiClusterKey,
        entity_type: runtime.trigger.dataset.aiClusterEntityType,
        entity_id: runtime.trigger.dataset.aiClusterEntityId,
        parent_scene_id: runtime.trigger.dataset.aiClusterParentSceneId || '',
        beat_key: runtime.trigger.dataset.aiClusterBeatKey || '',
        message: requestMessage,
        history: (mode === 'field_chat' && targetFieldKey
          ? (session.fieldChats.get(targetFieldKey) || [])
          : mode === 'cluster_chat' || mode === 'generate_cluster'
            ? session.chat
            : []).slice(-8).map(({ role, content }) => ({ role, content })),
        fields: Object.fromEntries(session.fields.map((field) => [field.key, field.control.value || ''])),
        locked_fields: Array.from(session.locked),
        target_field_key: targetFieldKey,
        prompt_id: Number(session.promptId || 0),
        provider_profile_id: Number(session.providerId || 0),
        model: session.model || qs('[data-ai-cluster-model]')?.value || '',
        temperature: session.temperature,
        client_request_id: window.crypto?.randomUUID?.() || `cluster-${Date.now()}-${Math.random().toString(16).slice(2)}`,
        ...(session.contextPayload || {}),
      };
      try {
        const provider = (session.bootstrap.providers || []).find((item) => Number(item.id) === Number(session.providerId));
        if (provider?.execution_mode === 'browser_local') {
          const start = await api({ action: 'start-local-run', ...payload });
          const response = await fetch(start.local_request.url, {
            method: 'POST',
            headers: start.local_request.headers,
            body: JSON.stringify(start.local_request.body),
          });
          const providerResponse = await response.json().catch(() => ({}));
          if (!response.ok) {
            const providerError = typeof providerResponse.error === 'string'
              ? providerResponse.error
              : providerResponse.error?.message || providerResponse.message || '';
            throw new Error(providerError || `Local model request failed (HTTP ${response.status}).`);
          }
          return await api({ action: 'complete-local-run', run_id: start.run_id, nonce: start.nonce, provider_response: providerResponse });
        }
        return await api({ action: 'generate', ...payload });
      } finally {
        setBusy(false);
      }
    }

    function mergeProposals(session, proposals) {
      proposals.forEach((proposal) => {
        session.proposals.set(proposal.field_key, { ...proposal, accepted: true, stale: false });
      });
      updateProposalStates(session);
    }

    function updateProposalStates(session) {
      session.proposals.forEach((proposal, key) => {
        const field = session.fields.find((item) => item.key === key);
        proposal.stale = !field || field.control.value !== proposal.base_value || session.locked.has(key);
        if (proposal.stale) proposal.accepted = false;
      });
    }

    function renderProposals(session) {
      updateProposalStates(session);
      const container = qs('[data-ai-cluster-proposals]');
      container.replaceChildren();
      if (!session.proposals.size) {
        const empty = document.createElement('p');
        empty.className = 'ai-cluster-proposal-empty';
        empty.textContent = 'No pending changes.';
        container.append(empty);
      }
      session.proposals.forEach((proposal, key) => {
        const field = session.fields.find((item) => item.key === key);
        if (!field) return;
        const card = document.createElement('article');
        card.className = `ai-cluster-proposal${proposal.stale ? ' is-stale' : ''}`;
        const label = document.createElement('label');
        label.className = 'ai-cluster-proposal-label';
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.checked = Boolean(proposal.accepted) && !proposal.stale;
        checkbox.disabled = proposal.stale;
        checkbox.setAttribute('aria-label', `Include ${field.definition.label} change`);
        checkbox.addEventListener('change', () => {
          proposal.accepted = checkbox.checked;
          renderProposalActions(session);
        });
        const title = document.createElement('strong');
        title.textContent = field.definition.label;
        label.append(checkbox, title);
        const oldValue = document.createElement('div');
        oldValue.className = 'ai-cluster-old-value';
        oldValue.textContent = proposal.base_value || '(empty)';
        const newValue = document.createElement('div');
        newValue.className = 'ai-cluster-new-value';
        newValue.textContent = proposal.proposed_value || proposal.value || '';
        const reason = document.createElement('p');
        reason.className = 'ai-cluster-proposal-reason';
        reason.textContent = proposal.stale ? 'This field changed or was locked after generation. Generate again to avoid overwriting the edit.' : (proposal.reason || proposal.rationale || 'Coordinated field improvement.');
        card.append(label, oldValue, newValue, reason);
        container.append(card);
      });
      session.fields.forEach((field) => updateFieldCard(session, field));
      renderProposalActions(session);
    }

    function renderProposalActions(session) {
      const count = Array.from(session.proposals.values()).filter((proposal) => proposal.accepted && !proposal.stale).length;
      const total = session.proposals.size;
      qs('[data-ai-cluster-proposal-count]').textContent = `${total} change${total === 1 ? '' : 's'}`;
      qsa('[data-ai-cluster-apply]').forEach((button) => {
        button.disabled = count === 0;
        button.textContent = button.classList.contains('ai-cluster-apply-bar') ? applyLabel : `Change Fields (${count})`;
      });
      qs('[data-ai-cluster-mobile-count]').textContent = total ? `${count} of ${total} changes selected` : 'No proposed changes';
      qs('[data-ai-cluster-reject]').disabled = total === 0;
    }

    function applySelected() {
      const session = runtime.active;
      if (!session) return;
      updateProposalStates(session);
      let applied = 0;
      let skipped = 0;
      Array.from(session.proposals.entries()).forEach(([key, proposal]) => {
        if (!proposal.accepted) return;
        if (applyOne(session, key, proposal)) {
          session.proposals.delete(key);
          applied += 1;
        } else {
          skipped += 1;
        }
      });
      renderProposals(session);
      const message = applied ? `${applied} field${applied === 1 ? '' : 's'} applied to the draft.${skipped ? ` ${skipped} stale or locked change${skipped === 1 ? '' : 's'} skipped.` : ''}` : 'No current selected proposals could be applied.';
      setStatus(message, applied ? 'ready' : 'error');
      announce(message);
      if (applied) showToast('Applied to draft.');
    }

    function applyOne(session, key, proposal, editedValue = null) {
      const field = session.fields.find((item) => item.key === key);
      if (!field || session.locked.has(key) || field.control.disabled || field.control.readOnly || field.control.value !== proposal.base_value) return false;
      const previous = field.control.value;
      const stack = session.changed.get(key) || [];
      stack.push(previous);
      session.changed.set(key, stack);
      field.control.value = editedValue === null ? (proposal.proposed_value || proposal.value || '') : editedValue;
      field.control.dispatchEvent(new Event('input', { bubbles: true }));
      field.control.dispatchEvent(new Event('change', { bubbles: true }));
      updateFieldCard(session, field);
      return true;
    }

    function revertField(key) {
      const session = runtime.active;
      const field = session?.fields.find((item) => item.key === key);
      const stack = session?.changed.get(key) || [];
      if (!field || !stack.length) return;
      field.control.value = stack.pop();
      field.control.dispatchEvent(new Event('input', { bubbles: true }));
      field.control.dispatchEvent(new Event('change', { bubbles: true }));
      if (!stack.length) session.changed.delete(key);
      updateFieldCard(session, field);
      announce(`${field.definition.label} reverted to its value before the latest AI apply.`);
    }

    function rejectAll() {
      if (!runtime.active) return;
      runtime.active.proposals.clear();
      renderProposals(runtime.active);
      setStatus('Pending proposals rejected. Draft fields and chat were not changed.', 'ready');
    }

    function clearChat() {
      if (!runtime.active) return;
      if (runtime.active.focusedFieldKey) runtime.active.fieldChats.set(runtime.active.focusedFieldKey, []);
      else runtime.active.chat = [];
      renderChat(runtime.active);
      setStatus('This chat was cleared. Pending proposals and draft fields were preserved.', 'ready');
    }

    function openContext() {
      runtime.contextOpen = true;
      qs('[data-ai-cluster-context-sheet]').hidden = false;
      qs('[data-ai-cluster-context-close]')?.focus();
    }

    function closeContext() {
      runtime.contextOpen = false;
      qs('[data-ai-cluster-context-sheet]').hidden = true;
      qs('[data-ai-cluster-context]')?.focus();
    }

    function renderContext(session) {
      const container = qs('[data-ai-cluster-context-builder]');
      if (!container || !window.NbbDynamicContext || !config.endpoints.contextTemplates) return;
      const queryTemplate = Number(new URLSearchParams(window.location.search).get('context_template') || 0);
      runtime.contextBuilder = window.NbbDynamicContext.mount(container, {
        compact: true,
        endpoint: config.endpoints.contextTemplates,
        csrfToken: config.csrfToken,
        sceneId: Number(runtime.trigger.dataset.aiClusterParentSceneId || 0),
        focusedDraftId: runtime.trigger.dataset.aiClusterEntityType === 'exchange_draft'
          ? Number(runtime.trigger.dataset.aiClusterEntityId || 0)
          : 0,
        templateId: session.contextPayload?.context_template_id || queryTemplate || 0,
        selectionConfig: session.contextPayload?.context_selection || null,
        onUse: ({ selection, packet }) => {
          session.contextPayload = selection;
          session.contextPacket = packet;
          const stats = packet.stats || {};
          qs('[data-ai-cluster-context]').textContent = `Context · ${stats.field_count || 0}`;
          setStatus(`Context packet ready: ${stats.field_count || 0} fields, ${stats.dialogue_line_count || 0} dialogue lines.`, 'ready');
          closeContext();
        },
      });
    }

    function openQuick(field) {
      const session = runtime.active;
      if (!session || session.locked.has(field.key)) return;
      runtime.quick = { field, origin: document.activeElement, proposal: null };
      qs('[data-ai-cluster-quick-layer]').hidden = false;
      qs('[data-ai-cluster-quick-title]').textContent = field.definition.label;
      qs('[data-ai-cluster-quick-current]').textContent = field.control.value || '(empty)';
      qs('[data-ai-cluster-quick-context]').textContent = `Uses the ${session.bootstrap.cluster.label} goal, sibling fields, locks, and canonical context. Only ${field.definition.label} may be proposed.`;
      qs('[data-ai-cluster-quick-instruction]').value = '';
      qs('[data-ai-cluster-quick-result]').hidden = true;
      qs('[data-ai-cluster-quick-apply]').disabled = true;
      qs('[data-ai-cluster-quick-instruction]').focus();
    }

    function closeQuick() {
      if (!runtime.quick) return;
      qs('[data-ai-cluster-quick-layer]').hidden = true;
      const origin = runtime.quick.origin;
      runtime.quick = null;
      origin?.focus?.();
    }

    async function generateQuick() {
      if (!runtime.quick || runtime.busy) return;
      const instruction = qs('[data-ai-cluster-quick-instruction]').value.trim();
      if (!instruction) {
        setStatus('Tell the AI what to change about this field.', 'error');
        qs('[data-ai-cluster-quick-instruction]').focus();
        return;
      }
      try {
        const result = await request('quick_edit', instruction, runtime.quick.field.key);
        const proposal = (result.proposals || [])[0] || null;
        runtime.quick.proposal = proposal;
        qs('[data-ai-cluster-quick-result]').hidden = !proposal;
        qs('[data-ai-cluster-quick-apply]').disabled = !proposal;
        if (proposal) {
          qs('[data-ai-cluster-quick-value]').value = proposal.proposed_value || proposal.value || '';
          qs('[data-ai-cluster-quick-reason]').textContent = proposal.reason || proposal.rationale || result.assistant_message || '';
          setStatus('Quick edit proposal ready.', 'ready');
        } else {
          setStatus(result.assistant_message || 'No replacement was proposed.', 'ready');
        }
      } catch (error) {
        setStatus(error.message, 'error');
      }
    }

    function applyQuick() {
      const quick = runtime.quick;
      const session = runtime.active;
      if (!quick?.proposal || !session) return;
      const value = qs('[data-ai-cluster-quick-value]').value;
      if (!applyOne(session, quick.field.key, quick.proposal, value)) {
        setStatus('This field changed or was locked after the quick proposal. Generate again.', 'error');
        return;
      }
      setStatus(`${quick.field.definition.label} applied to draft.`, 'ready');
      announce(`${quick.field.definition.label} applied to draft.`);
      closeQuick();
    }

    function setBusy(busy) {
      runtime.busy = busy;
      qs('.ai-cluster-workspace')?.setAttribute('aria-busy', busy ? 'true' : 'false');
      qsa('[data-ai-cluster-send], [data-ai-cluster-quick-generate]').forEach((button) => { button.disabled = busy; });
      const generate = qs('[data-ai-cluster-generate]');
      if (generate) generate.disabled = busy || Boolean(chatOnlyAvailable && runtime.active?.chatOnly);
    }

    function setStatus(message, kind) {
      const node = qs('[data-ai-cluster-status]');
      if (!node) return;
      node.textContent = message || '';
      node.dataset.kind = kind || '';
    }

    function announce(message) {
      qs('[data-ai-cluster-live]').textContent = '';
      window.setTimeout(() => { if (runtime.modal) qs('[data-ai-cluster-live]').textContent = message; }, 20);
    }

    function close() {
      if (!runtime.modal || runtime.modal.hidden) return;
      if (runtime.quick) closeQuick();
      if (runtime.contextOpen) closeContext();
      restoreFields();
      runtime.modal.hidden = true;
      document.body.classList.remove('has-open-modal');
      const trigger = runtime.trigger;
      runtime.active = null;
      runtime.trigger = null;
      runtime.scope = null;
      trigger?.focus?.();
    }

    function handleKeys(event) {
      if (event.key === 'Escape') {
        event.preventDefault();
        if (runtime.quick) closeQuick();
        else if (runtime.contextOpen) closeContext();
        else close();
        return;
      }
      if (event.key !== 'Tab') return;
      const trap = runtime.quick ? qs('[data-ai-cluster-quick-layer]') : runtime.contextOpen ? qs('[data-ai-cluster-context-sheet]') : qs('.ai-cluster-workspace');
      const focusable = qsa('button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [href]', trap).filter((node) => !node.hidden && node.offsetParent !== null);
      if (!focusable.length) return;
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
      else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    }

    function cssEscape(value) {
      return window.CSS?.escape ? window.CSS.escape(String(value)) : String(value).replace(/["\\]/g, '\\$&');
    }

    function clampTemperature(value) {
      const number = Number(value);
      return Number.isFinite(number) ? Math.max(0, Math.min(2, Math.round(number * 10) / 10)) : 0.7;
    }

    function now() {
      return new Intl.DateTimeFormat([], { hour: '2-digit', minute: '2-digit' }).format(new Date());
    }

    return { enhance, open, close };
  }

  function createExchangeRowsAssistController(config) {
    const runtime = {
      modal: null,
      trigger: null,
      scope: null,
      bootstrap: null,
      rows: [],
      proposalRows: null,
      chat: [],
      providerId: '',
      promptId: '',
      model: '',
      temperature: 0.7,
      chatOnly: true,
      view: { structural_beat: true, dialogue: true, adapted_beat: true },
      contextPayload: null,
      contextOpen: false,
      busy: false,
      selectedBeatKey: '',
      focus: { beatKey: '', fieldKey: '' },
    };
    const cssEscape = (value) => window.CSS?.escape ? window.CSS.escape(String(value)) : String(value).replace(/["\\]/g, '\\$&');
    const q = (selector) => runtime.modal?.querySelector(selector) || null;
    const qa = (selector, root = runtime.modal) => root ? Array.from(root.querySelectorAll(selector)) : [];

    async function api(payload) {
      const response = await fetch(config.endpoints.cluster, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': config.csrfToken },
        body: JSON.stringify({ csrf_token: config.csrfToken, ...payload }),
      });
      const json = await response.json().catch(() => ({}));
      if (!response.ok || !json.ok) throw new Error(json.error || 'Exchange Rows Assist request failed.');
      return json.data;
    }

    function populate(select, items, label, value, selected) {
      select.replaceChildren();
      items.forEach((item) => {
        const option = document.createElement('option');
        option.value = String(value(item));
        option.textContent = label(item);
        option.selected = option.value === String(selected || '');
        select.append(option);
      });
    }

    function ensureModal() {
      if (runtime.modal) return runtime.modal;
      const modal = document.createElement('div');
      modal.className = 'ai-cluster-assist ai-exchange-rows-assist';
      modal.id = 'ai-exchange-rows-assist';
      modal.hidden = true;
      modal.setAttribute('role', 'dialog');
      modal.setAttribute('aria-modal', 'true');
      modal.setAttribute('aria-labelledby', 'ai-exchange-rows-assist-title');
      modal.innerHTML = `
        <div class="ai-cluster-backdrop" data-ai-exchange-rows-close></div>
        <section class="ai-cluster-workspace" aria-busy="false">
          <header class="ai-cluster-header">
            <div class="ai-cluster-heading-group">
              <p id="ai-exchange-rows-assist-title" class="ai-cluster-eyebrow">AI Exchange Rows Assist</p>
              <div class="ai-cluster-title-row"><select aria-label="Cluster" disabled><option>Exchange rows</option></select><span class="ai-cluster-sync"><span aria-hidden="true"></span> Synced</span></div>
              <p class="ai-cluster-goal">Bulk-edit structural beats, dialogue, and adapted beats as one connected exchange.</p>
            </div>
            <div class="ai-cluster-header-actions"><button type="button" class="ai-cluster-pill" data-ai-exchange-rows-prompts>Prompts</button><button type="button" class="ai-cluster-pill" data-ai-exchange-rows-context>Custom context</button><select class="ai-cluster-pill" data-ai-exchange-rows-prompt aria-label="Prompt variant"></select><button type="button" class="ai-cluster-icon-button" data-ai-exchange-rows-close aria-label="Close AI Exchange Rows Assist" title="Close">x</button></div>
          </header>
          <div class="ai-cluster-status" data-ai-exchange-rows-status role="status"></div>
          <div class="ai-cluster-layout">
            <section class="ai-cluster-fields-pane" aria-labelledby="ai-exchange-rows-fields-heading">
              <div class="ai-cluster-section-head"><h2 id="ai-exchange-rows-fields-heading">Exchange rows</h2><div class="ai-cluster-section-actions"><span class="ai-cluster-count" data-ai-exchange-rows-count></span><details class="ai-cluster-view-menu"><summary>View</summary><label><input type="checkbox" data-ai-exchange-rows-view="structural_beat" checked> Structural</label><label><input type="checkbox" data-ai-exchange-rows-view="dialogue" checked> Dialogue</label><label><input type="checkbox" data-ai-exchange-rows-view="adapted_beat" checked> Adapted</label></details><button type="button" class="ai-cluster-subtle-button" data-ai-exchange-rows-generate>Generate bulk edit</button></div></div>
              <div class="ai-cluster-field-cards" data-ai-exchange-rows-current></div>
            </section>
            <aside class="ai-cluster-assistant-pane">
              <section class="ai-cluster-chat-panel" aria-labelledby="ai-exchange-rows-chat-heading">
                <header class="ai-cluster-panel-head"><h2 id="ai-exchange-rows-chat-heading">Rows chat</h2><div class="ai-cluster-chat-controls"><label class="ai-cluster-chat-only"><input type="checkbox" data-ai-exchange-rows-chat-only checked> Chat only</label><select data-ai-exchange-rows-provider aria-label="AI provider"></select><input type="text" data-ai-exchange-rows-model placeholder="Model" aria-label="AI model"><input type="number" min="0" max="2" step="0.1" value="0.7" data-ai-exchange-rows-temperature title="Temperature" aria-label="Temperature"></div></header>
                <div class="ai-cluster-chat" data-ai-exchange-rows-chat aria-live="polite"></div>
                <div class="ai-cluster-composer"><label class="sr-only" for="ai-exchange-rows-message">Ask AI Exchange Rows Assist</label><textarea id="ai-exchange-rows-message" rows="2" data-ai-exchange-rows-message placeholder="Ask the AI to coordinate this exchange…"></textarea><button type="button" class="ai-cluster-send" data-ai-exchange-rows-send>Send</button></div>
              </section>
              <section class="ai-cluster-proposal-panel" aria-labelledby="ai-exchange-rows-proposal-heading">
                <header class="ai-cluster-panel-head"><h2 id="ai-exchange-rows-proposal-heading">Proposed bulk edit</h2><span class="ai-cluster-count" data-ai-exchange-rows-proposal-count>No changes</span></header>
                <div class="ai-cluster-proposals" data-ai-exchange-rows-proposal><p class="ai-cluster-proposal-empty">Generate a bulk pass to review every row together.</p></div>
                <footer class="ai-cluster-proposal-actions"><button type="button" class="ai-cluster-change" data-ai-exchange-rows-apply disabled>Apply all unlocked rows</button></footer>
              </section>
            </aside>
          </div>
          <aside class="ai-cluster-side-sheet" data-ai-exchange-rows-context-sheet hidden>
            <header class="ai-cluster-panel-head"><div><p class="ai-cluster-eyebrow">Packet builder</p><h2>Custom context</h2></div><button type="button" class="ai-cluster-icon-button" data-ai-exchange-rows-context-close aria-label="Close context">x</button></header>
            <p class="ai-cluster-context-note">Current unsaved row values take priority over saved context values.</p>
            <div class="ai-cluster-context-list" data-ai-exchange-rows-context-builder></div>
          </aside>
        </section>`;
      document.body.append(modal);
      runtime.modal = modal;
      modal.addEventListener('click', (event) => { if (event.target === modal) close(); });
      qsaBind(modal, '[data-ai-exchange-rows-close]', close);
      q('[data-ai-exchange-rows-prompts]')?.addEventListener('click', openPromptLibrary);
      q('[data-ai-exchange-rows-context]')?.addEventListener('click', openContext);
      q('[data-ai-exchange-rows-context-close]')?.addEventListener('click', closeContext);
      q('[data-ai-exchange-rows-generate]')?.addEventListener('click', () => run('generate_cluster'));
      q('[data-ai-exchange-rows-send]')?.addEventListener('click', () => run('cluster_chat'));
      qa('[data-ai-exchange-rows-view]').forEach((control) => control.addEventListener('change', () => {
        runtime.view[control.dataset.aiExchangeRowsView] = control.checked;
        renderCurrentRows();
        renderProposal();
      }));
      q('[data-ai-exchange-rows-chat-only]')?.addEventListener('change', (event) => {
        runtime.chatOnly = event.target.checked;
        syncChatOnly();
      });
      q('[data-ai-exchange-rows-provider]')?.addEventListener('change', syncProvider);
      q('[data-ai-exchange-rows-model]')?.addEventListener('input', (event) => { runtime.model = event.target.value.trim(); });
      q('[data-ai-exchange-rows-temperature]')?.addEventListener('input', (event) => {
        runtime.temperature = Math.max(0, Math.min(2, Number(event.target.value) || 0.7));
      });
      q('[data-ai-exchange-rows-apply]')?.addEventListener('click', applyProposal);
      document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || modal.hidden) return;
        event.preventDefault();
        if (runtime.contextOpen) closeContext(); else close();
      });
      return modal;
    }

    function qsaBind(root, selector, handler) {
      root.querySelectorAll(selector).forEach((node) => node.addEventListener('click', handler));
    }

    function currentRows() {
      if (!runtime.scope) return [];
      const draftId = Number(runtime.trigger?.dataset.aiClusterEntityId || 0);
      return qa('.dw-beat[data-key]', runtime.scope).map((node, index) => {
        const beatKey = String(node.dataset.key || '');
        const source = window.NbbDialogueWriterRows?.getRow(draftId, beatKey) || {};
        return {
          beat_key: beatKey,
          row_number: index + 1,
          structural_beat: node.querySelector('textarea[data-in="beat-original"]')?.value || '',
          dialogue: node.querySelector('textarea[data-in="beat-line"]')?.value || '',
          adapted_beat: node.querySelector('textarea[data-in="beat-adapted"]')?.value || '',
          speaker_slot: node.querySelector('select[data-a="beat-slot"]')?.value || '',
          speaker_options: Array.from(node.querySelector('select[data-a="beat-slot"]')?.options || []).map((option) => ({ value: option.value, label: option.textContent || option.value })),
          versions: {
            structural_beat: Array.isArray(source.beat?.field_versions?.structural_beat) ? source.beat.field_versions.structural_beat : [],
            dialogue: Array.isArray(source.line?.versions) ? source.line.versions : [],
            adapted_beat: Array.isArray(source.beat?.field_versions?.adapted_beat) ? source.beat.field_versions.adapted_beat : [],
          },
          field_locks: {
            structural_beat: Number(source.beat?.original_beat_locked || 0) === 1,
            dialogue: Number(source.line?.is_locked || 0) === 1,
            adapted_beat: Number(source.beat?.adapted_beat_locked || 0) === 1,
          },
          locked: Boolean(node.querySelector('input[data-a="beat-lock"]')?.checked),
        };
      }).filter((row) => row.beat_key);
    }

    function editableRows() {
      return runtime.rows.map(({ beat_key, structural_beat, dialogue, adapted_beat, speaker_slot, locked, field_locks }) => ({ beat_key, structural_beat, dialogue, adapted_beat, speaker_slot, locked, field_locks }));
    }

    function fieldIsLocked(row, fieldKey) {
      return Boolean(row.locked || row.field_locks?.[fieldKey]);
    }

    function isFocused(beatKey, fieldKey = '') {
      return runtime.focus.beatKey === beatKey && runtime.focus.fieldKey === fieldKey;
    }

    function setFocus(beatKey, fieldKey = '') {
      const clear = isFocused(beatKey, fieldKey);
      runtime.focus = clear ? { beatKey: '', fieldKey: '' } : { beatKey, fieldKey };
      renderCurrentRows();
      if (clear) {
        setStatus('AI focus cleared. The complete exchange is in scope.', 'ready');
        return;
      }
      const rowNumber = runtime.rows.findIndex((row) => row.beat_key === beatKey) + 1;
      setStatus(fieldKey
        ? `AI focus: Row ${rowNumber} · ${fieldKey.replaceAll('_', ' ')} only.`
        : `AI focus: Row ${rowNumber} only.`, 'ready');
    }

    function focusInstruction() {
      if (!runtime.focus.beatKey) return '';
      const rowNumber = runtime.rows.findIndex((row) => row.beat_key === runtime.focus.beatKey) + 1;
      if (runtime.focus.fieldKey) {
        return `FOCUS CONSTRAINT: Work only on Row ${rowNumber}'s ${runtime.focus.fieldKey.replaceAll('_', ' ')}. Keep every other field in every row exactly unchanged. Return the complete ordered row set.`;
      }
      return `FOCUS CONSTRAINT: Work only on Row ${rowNumber}. Keep every field in every other row exactly unchanged. Return the complete ordered row set.`;
    }

    function focusAllows(beatKey, fieldKey) {
      return !runtime.focus.beatKey
        || (runtime.focus.beatKey === beatKey && (!runtime.focus.fieldKey || runtime.focus.fieldKey === fieldKey));
    }

    function updateSourceRow(row, key, value) {
      const field = { structural_beat: 'beat-original', dialogue: 'beat-line', adapted_beat: 'beat-adapted' }[key];
      const source = key === 'speaker_slot'
        ? runtime.scope?.querySelector(`.dw-beat[data-key="${cssEscape(row.beat_key)}"] select[data-a="beat-slot"]`)
        : field && runtime.scope?.querySelector(`.dw-beat[data-key="${cssEscape(row.beat_key)}"] textarea[data-in="${field}"]`);
      if (!source || source.value === value) return;
      source.value = value;
      if (key !== 'speaker_slot') source.dispatchEvent(new Event('input', { bubbles: true }));
      source.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function syncBundle(bundle) {
      const draftId = Number(runtime.trigger?.dataset.aiClusterEntityId || bundle?.draft?.id || 0);
      window.NbbDialogueWriterRows?.replaceBundle(draftId, bundle);
      const freshTrigger = document.querySelector(`[data-ai-exchange-rows-assist-open][data-ai-cluster-entity-id="${draftId}"]`);
      if (freshTrigger) runtime.trigger = freshTrigger;
      runtime.scope = freshTrigger?.closest('[data-ai-cluster-scope]') || runtime.scope;
      runtime.rows = currentRows();
      if (runtime.focus.beatKey && !runtime.rows.some((row) => row.beat_key === runtime.focus.beatKey)) {
        runtime.focus = { beatKey: '', fieldKey: '' };
      }
      renderCurrentRows();
    }

    async function navigateVersion(row, fieldKey, direction) {
      if (runtime.busy || fieldIsLocked(row, fieldKey)) return;
      const versions = Array.isArray(row.versions?.[fieldKey]) ? row.versions[fieldKey] : [];
      const selectedIndex = Math.max(0, versions.findIndex((version) => Number(version.is_selected)));
      const next = versions[selectedIndex + direction];
      if (!next) return;
      setBusy(true);
      setStatus(`Selecting ${fieldKey.replaceAll('_', ' ')} version ${Number(next.version_number || selectedIndex + direction + 1)}…`, 'loading');
      try {
        window.NbbDialogueWriterRows?.cancelPending(Number(runtime.trigger.dataset.aiClusterEntityId), row.beat_key);
        const bundle = await draftApi('select_row_field_version', {
          draft_id: Number(runtime.trigger.dataset.aiClusterEntityId),
          beat_key: row.beat_key,
          field_key: fieldKey,
          version_id: Number(next.id),
        });
        syncBundle(bundle);
        setStatus('Version selected and set as current.', 'ready');
      } catch (error) {
        setStatus(error.message, 'error');
      } finally {
        setBusy(false);
      }
    }

    async function addProposalVersion(row, fieldKey, value, button) {
      if (runtime.busy || fieldIsLocked(row, fieldKey)) return;
      button.disabled = true;
      button.textContent = 'Adding…';
      try {
        window.NbbDialogueWriterRows?.cancelPending(Number(runtime.trigger.dataset.aiClusterEntityId), row.beat_key);
        const result = await draftApi('save_row_field_version', {
          draft_id: Number(runtime.trigger.dataset.aiClusterEntityId),
          beat_key: row.beat_key,
          field_key: fieldKey,
          value,
          source_type: 'ai_cluster',
          make_current: false,
          speaker_slot: row.speaker_slot || '',
        });
        if (!row.version_ids) row.version_ids = {};
        row.version_ids[fieldKey] = Number(result.version_id || 0);
        syncBundle(result.bundle);
        button.textContent = 'Version added';
        setStatus(`${fieldKey.replaceAll('_', ' ')} saved as a version. It is not current until applied.`, 'ready');
      } catch (error) {
        button.disabled = false;
        button.textContent = 'Add as version';
        setStatus(error.message, 'error');
      }
    }

    async function runRowAction(row, action) {
      if (runtime.busy || !window.NbbDialogueWriterRows) return;
      setBusy(true);
      setStatus(`${action.replaceAll('-', ' ')}…`, 'loading');
      try {
        window.NbbDialogueWriterRows.cancelPending(Number(runtime.trigger.dataset.aiClusterEntityId), row.beat_key);
        await window.NbbDialogueWriterRows.rowAction(Number(runtime.trigger.dataset.aiClusterEntityId), row.beat_key, action);
        const draftId = Number(runtime.trigger.dataset.aiClusterEntityId);
        const freshTrigger = document.querySelector(`[data-ai-exchange-rows-assist-open][data-ai-cluster-entity-id="${draftId}"]`);
        if (freshTrigger) runtime.trigger = freshTrigger;
        runtime.scope = freshTrigger?.closest('[data-ai-cluster-scope]') || runtime.scope;
        runtime.rows = currentRows();
        if (runtime.focus.beatKey && !runtime.rows.some((item) => item.beat_key === runtime.focus.beatKey)) {
          runtime.focus = { beatKey: '', fieldKey: '' };
        }
        runtime.proposalRows = null;
        renderCurrentRows();
        renderProposal();
        setStatus('Exchange rows updated.', 'ready');
      } catch (error) {
        setStatus(error.message, 'error');
      } finally {
        setBusy(false);
      }
    }

    async function setLock(row, fieldKey, locked) {
      if (runtime.busy) return;
      setBusy(true);
      setStatus(`${locked ? 'Locking' : 'Unlocking'} ${fieldKey ? fieldKey.replaceAll('_', ' ') : 'row'}…`, 'loading');
      try {
        const draftId = Number(runtime.trigger.dataset.aiClusterEntityId);
        window.NbbDialogueWriterRows?.cancelPending(draftId, row.beat_key);
        const bundle = await draftApi(fieldKey ? 'set_row_field_lock' : 'set_row_lock', {
          draft_id: draftId,
          beat_key: row.beat_key,
          field_key: fieldKey || '',
          locked,
        });
        syncBundle(bundle);
        setStatus(`${fieldKey ? fieldKey.replaceAll('_', ' ') : 'Row'} ${locked ? 'locked' : 'unlocked'}.`, 'ready');
      } catch (error) {
        setStatus(error.message, 'error');
      } finally {
        setBusy(false);
      }
    }

    function rowCard(row, index, onChange, proposal = false) {
      const card = document.createElement('article');
      const selected = !proposal && runtime.selectedBeatKey === row.beat_key;
      const focusedRow = runtime.focus.beatKey === row.beat_key;
      card.className = `ai-cluster-field-card${selected ? ' is-selected' : ''}${focusedRow ? ' is-focused' : ''}`;
      card.dataset.beatKey = row.beat_key;
      if (!proposal) {
        card.tabIndex = 0;
        card.setAttribute('aria-expanded', selected ? 'true' : 'false');
        const toggleSelected = () => {
          runtime.selectedBeatKey = runtime.selectedBeatKey === row.beat_key ? '' : row.beat_key;
          renderCurrentRows();
        };
        card.addEventListener('click', (event) => {
          if (event.target.closest('button, input, select, textarea, label')) return;
          toggleSelected();
        });
        card.addEventListener('keydown', (event) => {
          if (!['Enter', ' '].includes(event.key) || event.target !== card) return;
          event.preventDefault();
          toggleSelected();
        });
      }
      const heading = document.createElement('header');
      const headingText = document.createElement('div');
      const title = document.createElement('strong');
      title.textContent = `Row ${index + 1}`;
      headingText.append(title);
      heading.append(headingText);
      if (!proposal) {
        const headingActions = document.createElement('div');
        headingActions.className = 'ai-cluster-row-head-actions';
        const speaker = document.createElement('label');
        speaker.className = 'ai-cluster-row-speaker';
        const select = document.createElement('select');
        select.setAttribute('aria-label', `Row ${index + 1} speaker`);
        (row.speaker_options || []).forEach((option) => {
          const item = document.createElement('option');
          item.value = option.value;
          item.textContent = option.label;
          item.selected = item.value === row.speaker_slot;
          select.append(item);
        });
        select.disabled = row.locked;
        select.addEventListener('change', () => onChange('speaker_slot', select.value));
        speaker.append(select);
        const rowLock = document.createElement('label');
        rowLock.className = 'ai-cluster-row-lock';
        const rowLockInput = document.createElement('input');
        rowLockInput.type = 'checkbox';
        rowLockInput.checked = row.locked;
        rowLockInput.addEventListener('change', () => setLock(row, '', rowLockInput.checked));
        rowLock.append(rowLockInput, document.createTextNode('Lock'));
        const rowFocus = document.createElement('label');
        rowFocus.className = 'ai-cluster-row-focus';
        const rowFocusInput = document.createElement('input');
        rowFocusInput.type = 'checkbox';
        rowFocusInput.checked = isFocused(row.beat_key);
        rowFocusInput.addEventListener('change', () => setFocus(row.beat_key));
        rowFocus.append(rowFocusInput, document.createTextNode('Focus'));
        headingActions.append(speaker, rowLock, rowFocus);
        heading.append(headingActions);
      }
      card.append(heading);
      if (!proposal && selected) {
        const toolbar = document.createElement('div');
        toolbar.className = 'ai-cluster-row-toolbar';
        const actions = [
          ['edit', 'Edit', false],
          ['archive', 'Archive', false],
          ['move-up', 'Move up', index === 0],
          ['move-down', 'Move down', index === runtime.rows.length - 1],
          ['insert-above', 'Insert above', false],
          ['insert-below', 'Insert below', false],
        ];
        actions.forEach(([action, label, disabled]) => {
          const button = document.createElement('button');
          button.type = 'button';
          button.className = `ai-cluster-row-tool${action === 'archive' ? ' is-danger' : ''}`;
          button.textContent = label;
          button.title = label;
          button.disabled = Boolean(disabled || (action === 'edit' && row.locked));
          button.addEventListener('click', () => {
            if (action === 'edit') {
              card.classList.add('is-editing');
              (card.querySelector('textarea:not([disabled])') || card.querySelector('select:not([disabled])'))?.focus();
              return;
            }
            runRowAction(row, action);
          });
          toolbar.append(button);
        });
        card.append(toolbar);
      }
      [['structural_beat', 'Structural beat'], ['dialogue', 'Dialogue'], ['adapted_beat', 'Adapted beat']].forEach(([key, label]) => {
        if (!runtime.view[key]) return;
        const field = document.createElement('div');
        field.className = `ai-cluster-row-field${isFocused(row.beat_key, key) ? ' is-focused' : ''}`;
        const fieldHead = document.createElement('span');
        fieldHead.className = 'ai-cluster-field-version-head';
        const fieldLabel = document.createElement('span');
        fieldLabel.textContent = label;
        fieldHead.append(fieldLabel);
        if (proposal) {
          const addVersion = document.createElement('button');
          addVersion.type = 'button';
          addVersion.className = 'ai-cluster-version-add';
          addVersion.textContent = row.version_ids?.[key] ? 'Version added' : 'Add as version';
          addVersion.disabled = Boolean(fieldIsLocked(row, key) || row.version_ids?.[key]);
          addVersion.addEventListener('click', () => addProposalVersion(row, key, input.value, addVersion));
          fieldHead.append(addVersion);
        } else {
          const lockField = document.createElement('label');
          lockField.className = 'ai-cluster-compact-check';
          const lockInput = document.createElement('input');
          lockInput.type = 'checkbox';
          lockInput.checked = Boolean(row.field_locks?.[key]);
          lockInput.disabled = row.locked;
          lockInput.setAttribute('aria-label', `Lock ${label.toLowerCase()}`);
          lockInput.addEventListener('change', () => setLock(row, key, lockInput.checked));
          lockField.append(lockInput, document.createTextNode('Lock'));
          const focusField = document.createElement('label');
          focusField.className = 'ai-cluster-compact-check';
          const focusInput = document.createElement('input');
          focusInput.type = 'checkbox';
          focusInput.checked = isFocused(row.beat_key, key);
          focusInput.setAttribute('aria-label', `Focus AI on ${label.toLowerCase()}`);
          focusInput.addEventListener('change', () => setFocus(row.beat_key, key));
          focusField.append(focusInput, document.createTextNode('Focus'));
          const versions = Array.isArray(row.versions?.[key]) ? row.versions[key] : [];
          const selectedIndex = Math.max(0, versions.findIndex((version) => Number(version.is_selected)));
          const nav = document.createElement('span');
          nav.className = 'ai-cluster-version-nav';
          const previous = document.createElement('button');
          previous.type = 'button';
          previous.textContent = '‹';
          previous.title = `Previous ${label.toLowerCase()} version`;
          previous.disabled = fieldIsLocked(row, key) || selectedIndex <= 0;
          previous.addEventListener('click', () => navigateVersion(row, key, -1));
          const count = document.createElement('span');
          count.textContent = `${versions.length ? selectedIndex + 1 : 1}/${versions.length || 1}`;
          const next = document.createElement('button');
          next.type = 'button';
          next.textContent = '›';
          next.title = `Next ${label.toLowerCase()} version`;
          next.disabled = fieldIsLocked(row, key) || !versions.length || selectedIndex >= versions.length - 1;
          next.addEventListener('click', () => navigateVersion(row, key, 1));
          nav.append(previous, count, next);
          const fieldActions = document.createElement('span');
          fieldActions.className = 'ai-cluster-field-version-actions';
          fieldActions.append(lockField, focusField, nav);
          fieldHead.append(fieldActions);
        }
        const controlWrap = document.createElement('div');
        controlWrap.className = 'ai-cluster-live-control';
        const input = document.createElement('textarea');
        input.rows = 2;
        input.className = 'ai-cluster-bound-control';
        input.setAttribute('aria-label', label);
        input.value = row[key] || '';
        input.disabled = fieldIsLocked(row, key);
        input.addEventListener('input', () => onChange(key, input.value));
        controlWrap.append(input);
        field.append(fieldHead, controlWrap);
        card.append(field);
      });
      return card;
    }

    function renderCurrentRows() {
      const container = q('[data-ai-exchange-rows-current]');
      if (!container) return;
      container.replaceChildren();
      runtime.rows.forEach((row, index) => container.append(rowCard(row, index, (key, value) => {
        row[key] = value;
        updateSourceRow(row, key, value);
      })));
      q('[data-ai-exchange-rows-count]').textContent = `${runtime.rows.length} row${runtime.rows.length === 1 ? '' : 's'}`;
    }

    function renderProposal() {
      const container = q('[data-ai-exchange-rows-proposal]');
      const apply = q('[data-ai-exchange-rows-apply]');
      container.replaceChildren();
      if (!runtime.proposalRows) {
        container.innerHTML = '<p class="ai-cluster-proposal-empty">Generate a bulk pass to review every row together.</p>';
        apply.disabled = true;
        q('[data-ai-exchange-rows-proposal-count]').textContent = 'No changes';
        return;
      }
      runtime.proposalRows.forEach((row, index) => container.append(rowCard(row, index, (key, value) => { row[key] = value; }, true)));
      apply.disabled = runtime.proposalRows.length === 0;
      q('[data-ai-exchange-rows-proposal-count]').textContent = `${runtime.proposalRows.length} row${runtime.proposalRows.length === 1 ? '' : 's'}`;
    }

    function renderChat() {
      const container = q('[data-ai-exchange-rows-chat]');
      container.replaceChildren();
      runtime.chat.slice(-8).forEach((entry) => {
        const message = document.createElement('article');
        message.className = `ai-cluster-chat-message is-${entry.role}`;
        const body = document.createElement('p');
        body.textContent = entry.content;
        message.append(body);
        container.append(message);
      });
    }

    function setStatus(message, kind = '') {
      const node = q('[data-ai-exchange-rows-status]');
      if (!node) return;
      node.textContent = message || '';
      node.dataset.kind = kind;
    }

    function setBusy(busy) {
      runtime.busy = busy;
      q('.ai-cluster-workspace')?.setAttribute('aria-busy', busy ? 'true' : 'false');
      q('[data-ai-exchange-rows-generate]').disabled = busy || runtime.chatOnly;
      q('[data-ai-exchange-rows-send]').disabled = busy;
    }

    function syncChatOnly() {
      q('[data-ai-exchange-rows-generate]').disabled = runtime.busy || runtime.chatOnly;
      q('[data-ai-exchange-rows-generate]').title = runtime.chatOnly ? 'Turn off Chat only when you are ready to generate draft edits.' : '';
      setStatus(runtime.chatOnly ? 'Chat-only mode is on. The AI can discuss the rows but will not prepare draft edits.' : 'Draft-edit mode is on. Generate a bulk pass when you are ready.', 'ready');
    }

    function syncProvider() {
      const select = q('[data-ai-exchange-rows-provider]');
      const provider = (runtime.bootstrap?.providers || []).find((item) => String(item.id) === String(select?.value || ''));
      runtime.providerId = select?.value || '';
      if (provider && !runtime.model) q('[data-ai-exchange-rows-model]').value = provider.model || '';
      runtime.model = q('[data-ai-exchange-rows-model]')?.value.trim() || '';
    }

    function validProposal(value) {
      const rows = typeof value === 'string' ? JSON.parse(value) : value;
      if (!Array.isArray(rows) || rows.length !== runtime.rows.length) throw new Error('The AI proposal did not return the complete exchange row set.');
      return rows.map((row, index) => {
        const expected = runtime.rows[index];
        if (!row || String(row.beat_key || '') !== expected.beat_key) throw new Error('The AI proposal changed the row order or beat keys. Generate again.');
        return {
          beat_key: expected.beat_key,
          structural_beat: focusAllows(expected.beat_key, 'structural_beat') ? String(row.structural_beat || '') : expected.structural_beat,
          dialogue: focusAllows(expected.beat_key, 'dialogue') ? String(row.dialogue || '') : expected.dialogue,
          adapted_beat: focusAllows(expected.beat_key, 'adapted_beat') ? String(row.adapted_beat || '') : expected.adapted_beat,
          speaker_slot: expected.speaker_slot || '',
          version_ids: {},
          field_locks: { ...(expected.field_locks || {}) },
          locked: expected.locked,
        };
      });
    }

    async function request(mode, message) {
      const focusedMessage = [message, focusInstruction(), runtime.chatOnly ? 'Chat-only planning mode is active. Discuss the exchange rows, but return an empty changes array and do not prepare draft edits.' : ''].filter(Boolean).join('\n\n');
      const payload = {
        schema_version: 1,
        mode,
        cluster_key: runtime.trigger.dataset.aiClusterKey,
        entity_type: runtime.trigger.dataset.aiClusterEntityType,
        entity_id: runtime.trigger.dataset.aiClusterEntityId,
        parent_scene_id: runtime.trigger.dataset.aiClusterParentSceneId || '',
        message: focusedMessage,
        history: runtime.chat.slice(-8).map(({ role, content }) => ({ role, content })),
        fields: { rows_json: JSON.stringify(editableRows()) },
        locked_fields: [],
        target_field_key: null,
        prompt_id: Number(q('[data-ai-exchange-rows-prompt]')?.value || 0),
        provider_profile_id: Number(runtime.providerId || 0),
        model: runtime.model,
        temperature: runtime.temperature,
        client_request_id: window.crypto?.randomUUID?.() || `exchange-rows-${Date.now()}`,
        ...(runtime.contextPayload || {}),
      };
      const provider = (runtime.bootstrap?.providers || []).find((item) => Number(item.id) === Number(runtime.providerId));
      if (provider?.execution_mode !== 'browser_local') return api({ action: 'generate', ...payload });
      const start = await api({ action: 'start-local-run', ...payload });
      const response = await fetch(start.local_request.url, { method: 'POST', headers: start.local_request.headers, body: JSON.stringify(start.local_request.body) });
      const providerResponse = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(providerResponse.error?.message || providerResponse.error || `Local model request failed (HTTP ${response.status}).`);
      return api({ action: 'complete-local-run', run_id: start.run_id, nonce: start.nonce, provider_response: providerResponse });
    }

    async function run(mode) {
      if (runtime.busy || !runtime.rows.length) return;
      const input = q('[data-ai-exchange-rows-message]');
      const message = input.value.trim() || 'Review every exchange row as one escalating sequence. Improve structural beats, dialogue, and adapted beats wherever that produces a clearer, more playable exchange.';
      setBusy(true);
      setStatus('AI is coordinating the exchange rows…', 'loading');
      try {
        const result = await request(mode, message);
        runtime.chat.push({ role: 'user', content: message }, { role: 'assistant', content: result.assistant_message || 'Bulk row review complete.' });
        if (input.value.trim()) input.value = '';
        const proposal = runtime.chatOnly ? null : (result.proposals || []).find((item) => item.field_key === 'rows_json');
        runtime.proposalRows = proposal ? validProposal(proposal.proposed_value || proposal.value) : null;
        renderChat();
        renderProposal();
        setStatus(runtime.proposalRows ? 'Bulk proposal ready. Review it, then apply all unlocked rows.' : (result.assistant_message || 'No bulk edits were proposed.'), 'ready');
      } catch (error) {
        setStatus(error.message || 'The bulk row request failed.', 'error');
      } finally {
        setBusy(false);
      }
    }

    async function applyProposal() {
      if (!runtime.proposalRows || !runtime.scope) return;
      let skipped = 0;
      const changes = [];
      runtime.proposalRows.forEach((row) => {
        const source = runtime.scope.querySelector(`.dw-beat[data-key="${cssEscape(row.beat_key)}"]`);
        if (!source || source.querySelector('input[data-a="beat-lock"]')?.checked) { skipped += 1; return; }
        [['structural_beat', 'beat-original'], ['dialogue', 'beat-line'], ['adapted_beat', 'beat-adapted']].forEach(([key, field]) => {
          const control = source.querySelector(`textarea[data-in="${field}"]`);
          const base = runtime.rows.find((item) => item.beat_key === row.beat_key);
          if (!control || !base || control.value !== base[key]) { skipped += 1; return; }
          if (!focusAllows(row.beat_key, key)) return;
          if (fieldIsLocked(base, key)) { skipped += 1; return; }
          if (control.value === row[key] && !row.version_ids?.[key]) return;
          changes.push({
            beat_key: row.beat_key,
            field_key: key,
            value: row[key],
            version_id: Number(row.version_ids?.[key] || 0),
            source_type: 'ai_cluster',
            speaker_slot: row.speaker_slot || base.speaker_slot || '',
          });
        });
      });
      if (!changes.length) {
        setStatus('No changed proposal fields are available to apply.', 'error');
        return;
      }
      setBusy(true);
      setStatus(`Applying ${changes.length} generated field version${changes.length === 1 ? '' : 's'}…`, 'loading');
      try {
        window.NbbDialogueWriterRows?.cancelPending(Number(runtime.trigger.dataset.aiClusterEntityId));
        const bundle = await draftApi('apply_row_field_versions', {
          draft_id: Number(runtime.trigger.dataset.aiClusterEntityId),
          changes,
        });
        syncBundle(bundle);
        runtime.proposalRows = null;
        renderProposal();
        const message = `${changes.length} generated field version${changes.length === 1 ? '' : 's'} set as current.${skipped ? ` ${skipped} stale or locked field${skipped === 1 ? '' : 's'} skipped.` : ''}`;
        setStatus(message, 'ready');
        showToast('Generated versions applied to the draft.');
      } catch (error) {
        setStatus(error.message, 'error');
      } finally {
        setBusy(false);
      }
    }

    function openContext() {
      runtime.contextOpen = true;
      q('[data-ai-exchange-rows-context-sheet]').hidden = false;
      const container = q('[data-ai-exchange-rows-context-builder]');
      if (!container || !window.NbbDynamicContext || !config.endpoints.contextTemplates) return;
      container.replaceChildren();
      window.NbbDynamicContext.mount(container, {
        compact: true,
        endpoint: config.endpoints.contextTemplates,
        csrfToken: config.csrfToken,
        sceneId: Number(runtime.trigger.dataset.aiClusterParentSceneId || 0),
        focusedDraftId: Number(runtime.trigger.dataset.aiClusterEntityId || 0),
        selectionConfig: runtime.contextPayload?.context_selection || null,
        onUse: ({ selection, packet }) => {
          runtime.contextPayload = selection;
          q('[data-ai-exchange-rows-context]').textContent = `Context · ${packet.stats?.field_count || 0}`;
          closeContext();
        },
      });
    }

    function closeContext() {
      runtime.contextOpen = false;
      q('[data-ai-exchange-rows-context-sheet]').hidden = true;
    }

    async function refreshPromptLibrary() {
      if (!runtime.trigger) return;
      try {
        const data = await api({ action: 'bootstrap', cluster_key: 'exchange.rows', entity_id: runtime.trigger.dataset.aiClusterEntityId, parent_scene_id: runtime.trigger.dataset.aiClusterParentSceneId || '' });
        runtime.bootstrap.prompts = data.prompts || [];
        const prompts = runtime.bootstrap.prompts;
        const selected = prompts.find((item) => String(item.id) === String(runtime.promptId)) || prompts.find((item) => Number(item.is_default) === 1) || prompts[0];
        populate(q('[data-ai-exchange-rows-prompt]'), prompts, (item) => item.name, (item) => item.id, selected?.id);
        runtime.promptId = q('[data-ai-exchange-rows-prompt]').value;
        setStatus('Prompt library refreshed.', 'ready');
      } catch (error) {
        setStatus(error.message, 'error');
      }
    }

    function openPromptLibrary() {
      if (!runtime.trigger || !window.NbbAiPromptLibrary?.open) {
        setStatus('Prompt library is unavailable.', 'error');
        return;
      }
      window.NbbAiPromptLibrary.open({
        fieldKey: 'cluster.exchange_rows',
        label: 'Exchange Rows Assistant',
        trigger: q('[data-ai-exchange-rows-prompts]'),
        sceneId: Number(runtime.trigger.dataset.aiClusterParentSceneId || 0),
        focusedDraftId: Number(runtime.trigger.dataset.aiClusterEntityId || 0),
        onClose: refreshPromptLibrary,
      }).catch((error) => setStatus(error.message, 'error'));
    }

    async function open(trigger) {
      ensureModal();
      runtime.trigger = trigger;
      runtime.scope = trigger.closest('[data-ai-cluster-scope]');
      runtime.rows = currentRows();
      runtime.proposalRows = null;
      runtime.chat = [];
      runtime.contextPayload = null;
      runtime.chatOnly = true;
      runtime.selectedBeatKey = '';
      runtime.focus = { beatKey: '', fieldKey: '' };
      runtime.modal.hidden = false;
      document.body.classList.add('has-open-modal');
      renderCurrentRows();
      renderProposal();
      renderChat();
      setStatus('Loading AI options…', 'loading');
      try {
        runtime.bootstrap = await api({ action: 'bootstrap', cluster_key: trigger.dataset.aiClusterKey, entity_id: trigger.dataset.aiClusterEntityId, parent_scene_id: trigger.dataset.aiClusterParentSceneId || '' });
        const prompts = runtime.bootstrap.prompts || [];
        const providers = runtime.bootstrap.providers || [];
        const defaultPrompt = prompts.find((item) => Number(item.is_default) === 1) || prompts[0];
        const defaultProvider = providers.find((item) => item.execution_mode === 'browser_local') || providers.find((item) => Number(item.is_default) === 1) || providers[0];
        populate(q('[data-ai-exchange-rows-prompt]'), prompts, (item) => item.name, (item) => item.id, defaultPrompt?.id);
        populate(q('[data-ai-exchange-rows-provider]'), providers, (item) => `${item.name} (${item.execution_mode})`, (item) => item.id, defaultProvider?.id);
        runtime.providerId = q('[data-ai-exchange-rows-provider]').value;
        runtime.promptId = q('[data-ai-exchange-rows-prompt]').value;
        runtime.model = '';
        syncProvider();
        q('[data-ai-exchange-rows-chat-only]').checked = true;
        syncChatOnly();
        q('[data-ai-exchange-rows-message]')?.focus();
      } catch (error) {
        setStatus(error.message || 'Could not load AI options.', 'error');
      }
    }

    function close() {
      if (!runtime.modal || runtime.modal.hidden) return;
      closeContext();
      runtime.modal.hidden = true;
      document.body.classList.remove('has-open-modal');
      const trigger = runtime.trigger;
      runtime.trigger = null;
      runtime.scope = null;
      trigger?.focus?.();
    }

    function enhance(root) {
      const scope = root?.querySelectorAll ? root : document;
      const triggers = [
        ...(scope.matches?.('[data-ai-exchange-rows-assist-open]') ? [scope] : []),
        ...scope.querySelectorAll('[data-ai-exchange-rows-assist-open]'),
      ];
      triggers.forEach((trigger) => {
        if (trigger.dataset.aiExchangeRowsAssistEnhanced === '1') return;
        trigger.dataset.aiExchangeRowsAssistEnhanced = '1';
        trigger.addEventListener('click', (event) => { event.preventDefault(); event.stopPropagation(); open(trigger); });
      });
    }

    return { enhance, open, close };
  }

  function setupAiClusterAssist(root) {
    const config = window.NBB_AI_ASSIST;
    if (!config?.endpoints?.cluster) return;
    if (!window.NbbAiClusterAssist) window.NbbAiClusterAssist = createAiClusterAssistController(config);
    window.NbbAiClusterAssist.enhance(root);
  }

  function setupExchangeAssist(root) {
    const config = window.NBB_AI_ASSIST;
    if (!config?.endpoints?.cluster) return;
    if (!window.NbbExchangeAssist) {
      window.NbbExchangeAssist = createAiClusterAssistController(config, {
        triggerSelector: '[data-ai-exchange-assist-open]',
        enhancementFlag: 'aiExchangeAssistEnhanced',
        modalClass: 'ai-cluster-assist ai-exchange-assist',
        modalId: 'ai-exchange-assist',
        assistantName: 'AI Exchange Assist',
        fieldsHeading: 'Exchange fields',
        chatHeading: 'Exchange chat',
        chatPlaceholder: 'Ask the AI to shape this exchange...',
        generateLabel: 'Generate exchange',
        applyLabel: 'Apply to exchange fields',
        proposalHeading: 'Proposed exchange changes',
        emptyChatMessage: 'Ask for a coordinated adjustment, or generate a complete exchange review.',
        populateBlankFieldsOnOpen: false,
        chatOnlyAvailable: true,
      });
    }
    window.NbbExchangeAssist.enhance(root);
  }

  function setupExchangeRowAssist(root) {
    const config = window.NBB_AI_ASSIST;
    if (!config?.endpoints?.cluster) return;
    if (!window.NbbExchangeRowAssist) {
      window.NbbExchangeRowAssist = createAiClusterAssistController(config, {
        triggerSelector: '[data-ai-exchange-row-assist-open]',
        enhancementFlag: 'aiExchangeRowAssistEnhanced',
        modalClass: 'ai-cluster-assist ai-exchange-row-assist',
        modalId: 'ai-exchange-row-assist',
        assistantName: 'AI Row Assist',
        fieldsHeading: 'Exchange row',
        chatHeading: 'Row chat',
        chatPlaceholder: 'Ask the AI to shape this row...',
        generateLabel: 'Generate row',
        applyLabel: 'Apply to row',
        proposalHeading: 'Proposed row changes',
        emptyChatMessage: 'Ask for a coordinated adjustment, or generate a complete pass for this row.',
      });
    }
    window.NbbExchangeRowAssist.enhance(root);
  }

  function setupExchangeRowsAssist(root) {
    const config = window.NBB_AI_ASSIST;
    if (!config?.endpoints?.cluster) return;
    if (!window.NbbExchangeRowsAssist) window.NbbExchangeRowsAssist = createExchangeRowsAssistController(config);
    window.NbbExchangeRowsAssist.enhance(root);
  }

  setupExchangeRecipeForms(document);
  setupSisterAiAssistFields(document);
  setupSisterAiAssistBatches(document);
  setupAiClusterAssist(document);
  setupExchangeAssist(document);
  setupExchangeRowAssist(document);
  setupExchangeRowsAssist(document);
  const aiAssistObserver = new MutationObserver((mutations) => {
    mutations.forEach((mutation) => {
      mutation.addedNodes.forEach((node) => {
        if (node.nodeType === Node.ELEMENT_NODE) {
          setupExchangeRecipeForms(node);
          setupSisterAiAssistFields(node);
          setupSisterAiAssistBatches(node);
          setupAiClusterAssist(node);
          setupExchangeAssist(node);
          setupExchangeRowAssist(node);
          setupExchangeRowsAssist(node);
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
