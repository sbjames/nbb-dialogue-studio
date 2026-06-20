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

  const songAltModal = document.getElementById('line-alt-modal');
  if (songAltModal) {
    const songAltForm = songAltModal.querySelector('form');
    const lineKeyInput = songAltModal.querySelector('input[name="line_key"]');
    const lyricInput = songAltModal.querySelector('textarea[name="alternate_text"]');
    const chordInput = songAltModal.querySelector('input[name="alternate_chord_text"]');
    const labelInput = songAltModal.querySelector('input[name="alternate_label"]');
    const notesInput = songAltModal.querySelector('textarea[name="alternate_notes"]');
    const closeButtons = songAltModal.querySelectorAll('.line-alt-close');

    function closeSongAltModal() {
      songAltModal.hidden = true;
    }

    document.querySelectorAll('[data-song-alt-open]').forEach((button) => {
      button.addEventListener('click', () => {
        if (!songAltForm || !lineKeyInput) return;
        const lineKey = button.getAttribute('data-line-key') || '';
        if (!lineKey) {
          showToast('Save lyrics before adding an alternate.');
          return;
        }
        lineKeyInput.value = lineKey;
        if (lyricInput) lyricInput.value = '';
        if (chordInput) chordInput.value = '';
        if (labelInput) labelInput.value = 'Alternate';
        if (notesInput) notesInput.value = '';
        songAltModal.hidden = false;
        if (lyricInput) lyricInput.focus();
      });
    });

    closeButtons.forEach((button) => {
      button.addEventListener('click', closeSongAltModal);
    });

    songAltModal.addEventListener('click', (event) => {
      if (event.target === songAltModal) {
        closeSongAltModal();
      }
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
    });
    presetFormSelect?.addEventListener('change', () => syncPresetFields(presetFormSelect.value));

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

    applyConfig({ scene_id: selectedSceneId(), mode: selectedMode(), blocks: defaultBlocks() });
  }
})();
