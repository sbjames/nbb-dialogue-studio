(function () {
  'use strict';
  const BOOT = window.NBB_DGEN_DRAFTS;
  if (!BOOT) return;

  const $ = (selector, root) => (root || document).querySelector(selector);
  const $$ = (selector, root) => Array.from((root || document).querySelectorAll(selector));
  const esc = (value) => String(value == null ? '' : value).replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
  const state = {
    sceneId: 0,
    drafts: [],
    stack: [],
    bundle: null,
    stackBundles: new Map(),
    selectedBeatKey: '',
    selectedLineKey: '',
    contextIds: new Set(),
    saveTimer: 0,
    lineSaveTimer: 0,
    saving: false,
    aiPending: null,
    generalized: null,
  };

  async function api(action, payload) {
    const response = await fetch(BOOT.draftApiUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action, csrf_token: BOOT.csrfToken, ...(payload || {}) }),
    });
    let json;
    try { json = await response.json(); } catch (_error) { throw new Error(`Draft endpoint returned invalid JSON (HTTP ${response.status}).`); }
    if (!json.ok) throw new Error(json.error || 'Draft request failed.');
    return json.data;
  }

  function status(message, kind) {
    const element = $('[data-dgen-status]');
    element.textContent = message || '';
    element.className = `dgen-status${kind ? ` ${kind}` : ''}`;
  }

  function saveState(message, kind) {
    const element = $('[data-dgen-save-state]');
    element.textContent = message;
    element.className = `dgen-save-state${kind ? ` ${kind}` : ''}`;
  }

  function scene() {
    return BOOT.scenes.find((item) => Number(item.id) === state.sceneId) || null;
  }

  function recipeByKey(key) {
    return BOOT.recipes.find((item) => item.key === key) || null;
  }

  function characterByName(name) {
    return BOOT.characters.find((item) => item.name === name) || null;
  }

  function activeBeats(bundle) {
    return (bundle?.beats || []).filter((beat) => Number(beat.is_active) === 1).sort((a, b) => Number(a.beat_order) - Number(b.beat_order));
  }

  function lineByBeatKey(bundle, beatKey) {
    return (bundle?.lines || []).find((line) => line.beat_key === beatKey) || null;
  }

  function visibleLineTextForBeat(beatKey) {
    const row = $$('[data-draft-beat-row]').find((item) => item.dataset.key === beatKey);
    return row ? String($('[data-beat-line]', row)?.value || '').trim() : '';
  }

  function normalizedSlot(value) {
    const slot = String(value || '').trim().toUpperCase();
    return ['A', 'B', 'C', 'D'].includes(slot) ? slot : '';
  }

  function normalizedName(value) {
    return String(value || '').trim().toLowerCase();
  }

  function speakerSlotForName(name) {
    const directSlot = normalizedSlot(name);
    if (directSlot) return directSlot;
    const wanted = normalizedName(name);
    if (!wanted) return '';
    const speakers = speakerMapFromUi();
    const match = Object.entries(speakers).find(([_slot, speaker]) => normalizedName(speaker?.name) === wanted);
    return match ? normalizedSlot(match[0]) : '';
  }

  function dialogueSpeakerSlot(bundle, beatKey) {
    const line = lineByBeatKey(bundle, beatKey);
    return normalizedSlot(line?.speaker_slot) || speakerSlotForName(line?.speaker);
  }

  function inferSpeakerMapFromDialogue(bundle) {
    const current = bundle?.draft?.speaker_map || {};
    const speakers = { ...current };
    const usedNames = new Set(Object.values(speakers).map((speaker) => normalizedName(speaker?.name)).filter(Boolean));
    (bundle?.lines || []).forEach((line) => {
      const slot = normalizedSlot(line.speaker_slot);
      const name = String(line.speaker || '').trim();
      if (!slot || !name || speakers[slot]?.name) return;
      const character = characterByName(name);
      speakers[slot] = { name, voice: character?.voice || '' };
      usedNames.add(normalizedName(name));
    });
    (bundle?.lines || []).forEach((line) => {
      const name = String(line.speaker || '').trim();
      if (!name || usedNames.has(normalizedName(name))) return;
      const nextSlot = ['A', 'B', 'C', 'D'].find((slot) => !speakers[slot]?.name);
      if (!nextSlot) return;
      const character = characterByName(name);
      speakers[nextSlot] = { name, voice: character?.voice || '' };
      usedNames.add(normalizedName(name));
    });
    return speakers;
  }

  function speakerMapsDiffer(a, b) {
    return ['A', 'B', 'C', 'D'].some((slot) => String(a?.[slot]?.name || '') !== String(b?.[slot]?.name || ''));
  }

  function slotLabel(slot) {
    const normalized = normalizedSlot(slot);
    return normalized || 'Any';
  }

  function beatsWithDialogueSpeakers(bundle, beats) {
    let changed = false;
    const synced = beats.map((beat) => {
      const slot = dialogueSpeakerSlot(bundle, beat.beat_key);
      if (!slot || normalizedSlot(beat.speaker_slot) === slot) return beat;
      changed = true;
      return { ...beat, speaker_slot: slot };
    });
    return { changed, beats: synced };
  }

  function speakerNameForSlot(slot) {
    return speakerMapFromUi()[slot]?.name || '';
  }

  function clipped(value, limit) {
    const text = String(value || '').trim();
    return text.length > limit ? `${text.slice(0, limit)} [truncated]` : text;
  }

  function compactScene() {
    const current = scene() || {};
    return {
      id: Number(current.id || 0),
      title: current.title || '',
      summary: clipped(current.summary, 320),
      pressure: clipped(current.pressure, 220),
      emotional_core: clipped(current.emotional_core, 220),
    };
  }

  function compactRecipe(snapshot) {
    const recipe = snapshot || {};
    return {
      title: recipe.title || '',
      summary: clipped(recipe.summary || recipe.use_for, 280),
      required_pivot: clipped(recipe.required_pivot, 160),
      risk_notes: clipped(recipe.risk_notes, 160),
    };
  }

  function compactSpeakers(speakers) {
    const result = {};
    Object.entries(speakers || {}).forEach(([slot, speaker]) => {
      if (!speaker?.name) return;
      result[slot] = { name: speaker.name, voice: clipped(speaker.voice, 800) };
    });
    return result;
  }

  function compactContext(items) {
    return (items || []).slice(0, 6).map((item) => ({ id: item.id, type: item.type, title: item.title, text: clipped(item.text, 700) }));
  }

  function selectedContext() {
    return BOOT.contextBlocks.filter((block) => state.contextIds.has(block.id)).map((block) => ({ id: block.id, type: block.type, title: block.title, text: block.text }));
  }

  function speakerMapFromUi() {
    const speakers = {};
    $$('[data-speaker-slot]').forEach((select) => {
      const slot = select.dataset.speakerSlot;
      const character = characterByName(select.value);
      speakers[slot] = { name: select.value, voice: character?.voice || '' };
    });
    return speakers;
  }

  function renderScenes() {
    $('[data-dgen-scene]').innerHTML = '<option value="">Choose scene</option>' + BOOT.scenes.map((item) =>
      `<option value="${item.id}">Act ${esc(item.act || '?')} / ${esc(item.scene_number || '?')} - ${esc(item.title)}</option>`
    ).join('');
  }

  function renderRecipes() {
    const select = $('[data-dgen-recipe]');
    const value = select.value;
    select.innerHTML = '<option value="">Choose a recipe</option>' + BOOT.recipes.map((recipe) =>
      `<option value="${esc(recipe.key)}">${esc(recipe.title)}</option>`
    ).join('');
    if (BOOT.recipes.some((recipe) => recipe.key === value)) select.value = value;
  }

  function renderDraftOptions() {
    const select = $('[data-dgen-draft]');
    const current = state.bundle ? String(state.bundle.draft.id) : '';
    select.innerHTML = '<option value="">New exchange draft</option>' + state.drafts.map((draft) =>
      `<option value="${draft.id}">${esc(draft.title)} - ${esc(String(draft.workflow_status).replaceAll('_', ' '))}</option>`
    ).join('');
    select.value = current;
  }

  function renderSpeakers() {
    const saved = state.bundle?.draft?.speaker_map || {};
    $('[data-dgen-speakers]').innerHTML = ['A', 'B', 'C', 'D'].map((slot) => {
      const selected = saved[slot]?.name || '';
      const options = '<option value="">(none)</option>' + BOOT.characters.map((character) =>
        `<option value="${esc(character.name)}"${character.name === selected ? ' selected' : ''}>${esc(character.name)}</option>`
      ).join('');
      return `<label class="field dgen-speaker-field"><span class="dgen-slot-badge">${slot}</span><select data-speaker-slot="${slot}">${options}</select></label>`;
    }).join('');
    renderSpeakerSummary();
  }

  function renderSpeakerSummary() {
    const map = speakerMapFromUi();
    $('[data-dgen-speaker-summary]').textContent = ['A', 'B', 'C', 'D'].map((slot) => `${slot}: ${map[slot]?.name || '(none)'}`).join('  ');
  }

  function renderContext() {
    const query = $('[data-dgen-context-search]').value.trim().toLowerCase();
    const matches = BOOT.contextBlocks.filter((block) => !query || `${block.title} ${block.type} ${block.text}`.toLowerCase().includes(query)).slice(0, 80);
    $('[data-dgen-context-results]').innerHTML = matches.map((block) =>
      `<label class="dgen-context-choice"><input type="checkbox" data-context-id="${esc(block.id)}"${state.contextIds.has(block.id) ? ' checked' : ''}><span><strong>${esc(block.title)}</strong><small>${esc(block.type)}</small></span></label>`
    ).join('') || '<p class="muted">No matching context.</p>';
    $('[data-dgen-context-count]').textContent = `${state.contextIds.size} selected`;
  }

  function renderDraft() {
    const hasDraft = Boolean(state.bundle);
    const beatsReady = hasDraft && activeBeats(state.bundle).length > 0 && activeBeats(state.bundle).every((beat) => String(beat.adapted_beat || '').trim());
    $('[data-dgen-rename-draft]').disabled = !hasDraft;
    $('[data-dgen-archive-draft]').disabled = !hasDraft;
    $('[data-dgen-promote]').disabled = !beatsReady;
    $('[data-dgen-promote]').textContent = hasDraft && state.bundle.draft.promoted_exchange_id ? 'Update stacked exchange' : 'Add to exchange stack';
    $('[data-dgen-save-beats]').disabled = !hasDraft;
    $('[data-dgen-add-beat]').disabled = !hasDraft;
    $('[data-dgen-remap-speakers]').disabled = !hasDraft;
    $('[data-dgen-ai-lines-to-beats]').disabled = !hasDraft || !activeBeats(state.bundle).some((beat) => !Number(beat.is_locked));
    $('[data-dgen-ai-adapt]').disabled = !hasDraft || !activeBeats(state.bundle).length;
    if (!hasDraft) {
      $('[data-dgen-user-notes]').value = '';
      $('[data-dgen-object]').value = '';
      state.contextIds = new Set();
      renderSpeakers();
      renderContext();
      renderBeats();
      saveState(state.sceneId ? 'Select a recipe' : 'Choose a scene', '');
      return;
    }
    $('[data-dgen-user-notes]').value = state.bundle.draft.user_instructions || '';
    $('[data-dgen-object]').value = state.bundle.draft.object_context || '';
    state.contextIds = new Set((state.bundle.draft.context_snapshot || []).map((item) => item.id));
    const snapshot = state.bundle.draft.recipe_snapshot || {};
    $('[data-dgen-recipe-summary]').textContent = snapshot.title ? `${snapshot.title}: ${snapshot.summary || ''}` : 'Blank draft';
    const sourceKey = state.bundle.draft.source_template_id ? `template:${state.bundle.draft.source_template_id}` : (state.bundle.draft.source_recipe_id ? `recipe:${state.bundle.draft.source_recipe_id}` : '');
    $('[data-dgen-recipe]').value = sourceKey;
    renderSpeakers();
    renderContext();
    renderBeats();
    saveState(String(state.bundle.draft.workflow_status).replaceAll('_', ' '), state.bundle.draft.workflow_status === 'out_of_sync' ? 'warn' : 'ok');
  }

  function readBeatRows() {
    if (!state.bundle) return [];
    return $$('[data-draft-beat-row]').map((row, index) => ({
      id: Number(row.dataset.id || 0),
      beat_key: row.dataset.key,
      row_version: Number(row.dataset.version || 0),
      source_beat_order: Number(row.dataset.sourceOrder || index + 1),
      beat_order: index + 1,
      original_beat: $('[data-beat-original]', row).value.trim(),
      adapted_beat: $('[data-beat-adapted]', row).value.trim(),
      speaker_slot: $('[data-beat-slot]', row).value,
      is_locked: $('[data-beat-lock]', row).checked ? 1 : 0,
      is_active: 1,
    }));
  }

  function renderBeats() {
    const beats = activeBeats(state.bundle);
    const archived = (state.bundle?.beats || []).filter((beat) => Number(beat.is_active) !== 1);
    const activeMarkup = beats.map((beat, index) => {
      const selected = state.selectedBeatKey === beat.beat_key;
      const line = lineByBeatKey(state.bundle, beat.beat_key);
      const lineMeta = line
        ? `<small>${esc(line.speaker || slotLabel(line.speaker_slot) || 'Speaker')}${Number(line.is_locked) ? ' - locked' : ''}${Number(line.version_count || 0) > 1 ? ` - ${esc(line.version_count)} versions` : ''}</small>`
        : '<small>No dialogue line yet.</small>';
      const controls = selected ? `<div class="dgen-row-tools">
        <button type="button" class="btn" data-beat-action="above">Add above</button>
        <button type="button" class="btn" data-beat-action="below">Add below</button>
        <button type="button" class="btn" data-beat-action="up"${index === 0 ? ' disabled' : ''}>Move up</button>
        <button type="button" class="btn" data-beat-action="down"${index === beats.length - 1 ? ' disabled' : ''}>Move down</button>
        <button type="button" class="btn" data-beat-action="ai"${Number(beat.is_locked) ? ' disabled' : ''}>AI Assist selected beat</button>
        <button type="button" class="btn" data-beat-action="line-to-beats"${Number(beat.is_locked) ? ' disabled' : ''}>AI Assist from line</button>
        <button type="button" class="btn danger" data-beat-action="archive">Archive</button>
      </div>` : '';
      return `<article class="dgen-draft-beat-row${selected ? ' is-selected' : ''}" data-draft-beat-row data-id="${beat.id}" data-key="${esc(beat.beat_key)}" data-version="${beat.row_version}" data-source-order="${beat.source_beat_order || index + 1}">
        <button type="button" class="dgen-row-select" data-beat-select aria-label="Select beat ${index + 1}">${index + 1}</button>
        <label class="field"><span>Original structural beat</span><textarea rows="2" data-beat-original${selected ? '' : ' readonly'}>${esc(beat.original_beat || '')}</textarea></label>
        <label class="field"><span>Adapted beat</span><textarea rows="2" data-beat-adapted${selected && !Number(beat.is_locked) ? '' : ' readonly'}>${esc(beat.adapted_beat || '')}</textarea></label>
        <label class="field dgen-beat-slot-field"><span>Speaker</span><select data-beat-slot${selected ? '' : ' disabled'}><option value="">Any</option>${['A', 'B', 'C', 'D'].map((slot) => `<option${normalizedSlot(beat.speaker_slot) === slot ? ' selected' : ''}>${slot}</option>`).join('')}</select></label>
        <label class="dgen-lock-control"><input type="checkbox" data-beat-lock${Number(beat.is_locked) ? ' checked' : ''}${selected ? '' : ' disabled'}> Lock</label>
        <label class="field dgen-beat-dialogue-field"><span>Dialogue line</span><textarea rows="2" data-beat-line="${esc(beat.beat_key)}"${selected && !Number(line?.is_locked) ? '' : ' readonly'} placeholder="Add the dialogue line for this beat.">${esc(line?.body || '')}</textarea>${lineMeta}</label>
        ${controls}
      </article>`;
    }).join('') || '<p class="muted">Select a recipe to populate original beats, or create a blank draft and add a beat.</p>';
    const archivedMarkup = archived.length ? `<section class="dgen-archived-beats">
      <h3>Archived beats</h3>
      ${archived.map((beat) => `<div class="dgen-archived-beat"><span>${esc(beat.original_beat || beat.adapted_beat || 'Untitled beat')}</span><button type="button" class="btn" data-beat-restore="${esc(beat.beat_key)}">Restore</button></div>`).join('')}
    </section>` : '';
    $('[data-dgen-beats]').innerHTML = activeMarkup + archivedMarkup;
  }

  async function refreshScene(preferredDraftId) {
    if (!state.sceneId) {
      state.drafts = [];
      state.stack = [];
      state.bundle = null;
      renderDraftOptions();
      renderDraft();
      renderStack();
      renderDialogue();
      return;
    }
    saveState('Loading...', '');
    const data = await api('list', { scene_id: state.sceneId });
    state.drafts = data.drafts || [];
    state.stack = data.stack || [];
    const draftId = Number(preferredDraftId || state.bundle?.draft?.id || 0);
    if (draftId && state.drafts.some((draft) => Number(draft.id) === draftId)) {
      state.bundle = await api('load', { draft_id: draftId });
      state.bundle = await syncLoadedSpeakersAndBeatsFromDialogue(state.bundle);
    } else {
      state.bundle = null;
    }
    renderDraftOptions();
    renderDraft();
    await refreshStackBundles();
  }

  async function loadDraft(draftId) {
    state.selectedBeatKey = '';
    state.selectedLineKey = '';
    state.bundle = draftId ? await api('load', { draft_id: Number(draftId) }) : null;
    state.bundle = await syncLoadedSpeakersAndBeatsFromDialogue(state.bundle);
    renderDraftOptions();
    renderDraft();
  }

  async function createDraft(recipeKey) {
    if (!state.sceneId) {
      status('Choose a scene first.', 'bad');
      return;
    }
    const recipe = recipeByKey(recipeKey);
    const data = await api('create', {
      scene_id: state.sceneId,
      source_kind: recipe?.kind || 'none',
      source_id: Number(recipe?.id || 0),
      title: recipe?.title || 'Untitled exchange draft',
      meta: { speakers: speakerMapFromUi(), context: selectedContext(), instructions: $('[data-dgen-user-notes]').value, object_context: $('[data-dgen-object]').value },
    });
    state.bundle = data;
    await refreshScene(Number(data.draft.id));
    status(`Draft "${data.draft.title}" created and saved.`, 'ok');
  }

  function scheduleMetaSave() {
    if (!state.bundle) return;
    clearTimeout(state.saveTimer);
    saveState('Saving...', 'busy');
    state.saveTimer = window.setTimeout(saveMeta, 650);
  }

  async function saveMeta() {
    if (!state.bundle || state.saving) return;
    state.saving = true;
    try {
      state.bundle = await api('save_meta', {
        draft_id: Number(state.bundle.draft.id),
        data: {
          row_version: Number(state.bundle.draft.row_version),
          title: state.bundle.draft.title,
          speakers: speakerMapFromUi(),
          context: selectedContext(),
          instructions: $('[data-dgen-user-notes]').value,
          object_context: $('[data-dgen-object]').value,
        },
      });
      saveState(String(state.bundle.draft.workflow_status).replaceAll('_', ' '), state.bundle.draft.workflow_status === 'out_of_sync' ? 'warn' : 'ok');
      renderDraftOptions();
    } catch (error) {
      saveState('Save failed - retry', 'bad');
      status(error.message, 'bad');
    } finally {
      state.saving = false;
    }
  }

  async function syncLoadedSpeakersAndBeatsFromDialogue(bundle) {
    if (!bundle) return bundle;
    const speakers = inferSpeakerMapFromDialogue(bundle);
    if (speakerMapsDiffer(bundle.draft.speaker_map || {}, speakers)) {
      saveState('Syncing dialogue speakers...', 'busy');
      bundle = await api('save_meta', {
        draft_id: Number(bundle.draft.id),
        data: {
          row_version: Number(bundle.draft.row_version),
          title: bundle.draft.title,
          speakers,
          context: bundle.draft.context_snapshot || [],
          instructions: bundle.draft.user_instructions || '',
          object_context: bundle.draft.object_context || '',
        },
      });
    }
    return syncLoadedBeatSpeakersFromDialogue(bundle);
  }

  async function saveBeats(beats, confirmLocked) {
    if (!state.bundle) return;
    saveState('Saving beats...', 'busy');
    try {
      state.bundle = await api('save_beats', {
        draft_id: Number(state.bundle.draft.id),
        beats,
        archive_missing: true,
        confirm_locked: Boolean(confirmLocked),
      });
      renderDraft();
      await refreshScene(Number(state.bundle.draft.id));
      status('Beat plan saved.', 'ok');
    } catch (error) {
      saveState('Save failed - retry', 'bad');
      status(error.message, 'bad');
    }
  }

  async function syncBeatSpeakersFromDialogue() {
    if (!state.bundle) return null;
    const { changed, beats: synced } = beatsWithDialogueSpeakers(state.bundle, readBeatRows());
    if (!changed) return state.bundle;
    saveState('Syncing beat speakers...', 'busy');
    state.bundle = await api('save_beats', {
      draft_id: Number(state.bundle.draft.id),
      beats: synced,
      archive_missing: true,
      confirm_locked: false,
    });
    await refreshScene(Number(state.bundle.draft.id));
    status('Beat speakers synced from dialogue.', 'ok');
    return state.bundle;
  }

  async function syncLoadedBeatSpeakersFromDialogue(bundle) {
    if (!bundle) return bundle;
    const { changed, beats } = beatsWithDialogueSpeakers(bundle, activeBeats(bundle));
    if (!changed) return bundle;
    saveState('Syncing beat speakers...', 'busy');
    return api('save_beats', {
      draft_id: Number(bundle.draft.id),
      beats,
      archive_missing: true,
      confirm_locked: false,
    });
  }

  async function saveLineFromBeatField(field) {
    if (!state.bundle) return;
    const beatKey = field.dataset.beatLine;
    const beat = activeBeats(state.bundle).find((item) => item.beat_key === beatKey);
    if (!beat) return;
    const text = field.value.trim();
    if (!text) {
      status('Dialogue line cannot be blank.', 'bad');
      return;
    }
    const current = lineByBeatKey(state.bundle, beatKey);
    if (current && Number(current.is_locked)) {
      status('Unlock the dialogue line before editing it.', 'bad');
      renderBeats();
      return;
    }
    const slot = current?.speaker_slot || beat.speaker_slot || '';
    saveState('Saving dialogue...', 'busy');
    try {
      state.bundle = await api('save_lines', {
        draft_id: Number(state.bundle.draft.id),
        lines: [{
          beat_key: beatKey,
          speaker_slot: slot,
          speaker: current?.speaker || speakerNameForSlot(slot),
          text,
          action: current?.stage_direction || '',
          locked: false,
        }],
        source_type: 'manual',
      });
      await refreshScene(Number(state.bundle.draft.id));
      status('Dialogue line saved.', 'ok');
    } catch (error) {
      saveState('Save failed - retry', 'bad');
      status(error.message, 'bad');
    }
  }

  function newBeat() {
    return { beat_key: `beat_${crypto.randomUUID().replaceAll('-', '')}`, row_version: 0, original_beat: 'Custom structural beat', adapted_beat: '', speaker_slot: '', is_locked: 0, is_active: 1 };
  }

  function draftAiContext(bundle, includeLines) {
    return {
      scene: compactScene(),
      draft: {
        id: Number(bundle.draft.id),
        draft_key: bundle.draft.draft_key,
        title: bundle.draft.title,
        recipe: compactRecipe(bundle.draft.recipe_snapshot),
        instructions: clipped(bundle.draft.user_instructions, 500),
        object_context: clipped(bundle.draft.object_context, 300),
      },
      speakers: compactSpeakers(bundle.draft.speaker_map || speakerMapFromUi()),
      context: compactContext(bundle.draft.context_snapshot || selectedContext()),
      beats: activeBeats(bundle).map((beat) => ({ beat_key: beat.beat_key, beat_order: Number(beat.beat_order), speaker_slot: beat.speaker_slot || null, original_beat: clipped(beat.original_beat, 400), adapted_beat: clipped(beat.adapted_beat, 400), is_locked: Boolean(Number(beat.is_locked)) })),
      lines: includeLines === false ? [] : (bundle.lines || []).map((line) => ({ beat_key: line.beat_key, speaker_slot: line.speaker_slot, speaker: line.speaker, text: clipped(line.body, 260), action: clipped(line.stage_direction, 160), is_locked: Boolean(Number(line.is_locked)) })),
    };
  }

  function lineToBeatsAiContext(bundle, beatKey, lineText) {
    const beat = activeBeats(bundle).find((item) => item.beat_key === beatKey) || {};
    const line = lineByBeatKey(bundle, beatKey);
    const mappedSlot = dialogueSpeakerSlot(bundle, beatKey) || normalizedSlot(beat.speaker_slot);
    return {
      scene: compactScene(),
      draft: {
        id: Number(bundle.draft.id),
        draft_key: bundle.draft.draft_key,
        title: bundle.draft.title,
        instructions: clipped(bundle.draft.user_instructions, 240),
        object_context: clipped(bundle.draft.object_context, 180),
      },
      speakers: Object.fromEntries(Object.entries(compactSpeakers(bundle.draft.speaker_map || speakerMapFromUi())).map(([slot, speaker]) => [slot, speaker.name])),
      selected_beat_key: beatKey,
      selected_dialogue_line: clipped(lineText, 500),
      selected_dialogue_speaker: line?.speaker || speakerNameForSlot(mappedSlot),
      selected_dialogue_speaker_slot: mappedSlot || null,
      current_beat: {
        beat_key: beatKey,
        beat_order: Number(beat.beat_order || 0),
        speaker_slot: mappedSlot || null,
        original_beat: clipped(beat.original_beat, 240),
        adapted_beat: clipped(beat.adapted_beat, 240),
      },
      instruction: 'Infer this line as beat text. original_beat must be generic structural language using A/B/C/D. adapted_beat must be scene-specific and explain why this exact dialogue line belongs here.',
    };
  }

  function linesToBeatsAiContext(bundle) {
    return {
      scene: compactScene(),
      draft: {
        id: Number(bundle.draft.id),
        draft_key: bundle.draft.draft_key,
        title: bundle.draft.title,
        instructions: clipped(bundle.draft.user_instructions, 240),
        object_context: clipped(bundle.draft.object_context, 180),
      },
      speakers: Object.fromEntries(Object.entries(compactSpeakers(bundle.draft.speaker_map || speakerMapFromUi())).map(([slot, speaker]) => [slot, speaker.name])),
      beats: activeBeats(bundle).map((beat) => {
        const line = lineByBeatKey(bundle, beat.beat_key);
        const dialogueLine = visibleLineTextForBeat(beat.beat_key) || line?.body || '';
        const mappedSlot = dialogueSpeakerSlot(bundle, beat.beat_key) || normalizedSlot(beat.speaker_slot);
        return {
          beat_key: beat.beat_key,
          beat_order: Number(beat.beat_order),
          speaker_slot: mappedSlot || null,
          dialogue_speaker: line?.speaker || speakerNameForSlot(mappedSlot),
          dialogue_speaker_slot: mappedSlot || null,
          original_beat: clipped(beat.original_beat, 240),
          adapted_beat: clipped(beat.adapted_beat, 240),
          dialogue_line: clipped(dialogueLine, 500),
          is_locked: Boolean(Number(beat.is_locked)),
        };
      }),
      instruction: 'For every unlocked beat, infer both original_beat and adapted_beat from its dialogue_line. original_beat must be reusable structural language using A/B/C/D. adapted_beat must be scene-specific and explain why that line belongs there. Preserve locked beats exactly.',
    };
  }

  function stackAiContext(bundles) {
    const speakerProfiles = {};
    const contextItems = new Map();
    const exchanges = bundles.map((bundle) => {
      const speakers = compactSpeakers(bundle.draft.speaker_map || {});
      Object.values(speakers).forEach((speaker) => { speakerProfiles[speaker.name] = speaker.voice; });
      const context = compactContext(bundle.draft.context_snapshot || []);
      context.forEach((item) => contextItems.set(String(item.id), item));
      return {
        draft_key: bundle.draft.draft_key,
        title: bundle.draft.title,
        recipe: compactRecipe(bundle.draft.recipe_snapshot),
        instructions: clipped(bundle.draft.user_instructions, 500),
        object_context: clipped(bundle.draft.object_context, 300),
        speaker_map: Object.fromEntries(Object.entries(speakers).map(([slot, speaker]) => [slot, speaker.name])),
        context_ids: context.map((item) => item.id),
        beats: activeBeats(bundle).map((beat) => ({ beat_key: beat.beat_key, order: Number(beat.beat_order), speaker_slot: beat.speaker_slot || null, original: clipped(beat.original_beat, 320), adapted: clipped(beat.adapted_beat, 320), locked: Boolean(Number(beat.is_locked)) })),
        lines: (bundle.lines || []).map((line) => ({ beat_key: line.beat_key, speaker_slot: line.speaker_slot, speaker: line.speaker, text: clipped(line.body, 260), action: clipped(line.stage_direction, 160), locked: Boolean(Number(line.is_locked)) })),
      };
    });
    return { scene: compactScene(), speaker_profiles: speakerProfiles, context_items: Array.from(contextItems.values()), exchanges };
  }

  function launchAi(fieldKey, label, payload, pending) {
    const target = $('[data-dgen-ai-target]');
    const trigger = $('[data-dgen-ai-trigger]');
    state.aiPending = pending;
    target.value = JSON.stringify(payload);
    trigger.dataset.aiFieldKey = fieldKey;
    trigger.dataset.aiFieldLabel = label;
    trigger.dataset.aiEntityId = String(state.bundle?.draft?.id || state.sceneId || '');
    trigger.setAttribute('data-ai-parent-scene-id', String(state.sceneId || ''));
    if (state.bundle) trigger.setAttribute('data-ai-parent-draft-id', String(state.bundle.draft.id));
    trigger.click();
  }

  function parseAiJson(text) {
    let clean = String(text || '').trim();
    clean = clean.replace(/^```(?:json)?\s*/i, '').replace(/\s*```$/, '');
    const start = clean.indexOf('{');
    const end = clean.lastIndexOf('}');
    if (start >= 0 && end >= start) clean = clean.slice(start, end + 1);
    const parsed = JSON.parse(clean);
    if (!parsed || typeof parsed !== 'object') throw new Error('AI Assist did not return a JSON object.');
    return parsed;
  }

  async function applyAiResult(parsed, pending) {
    if (pending.type === 'beats' || pending.type === 'beat') {
      const bundle = await api('load', { draft_id: pending.draftId });
      const beats = activeBeats(bundle);
      const proposals = Array.isArray(parsed.beats) ? parsed.beats : [];
      const selectedBeat = pending.type === 'beat' ? beats.find((beat) => beat.beat_key === pending.beatKey) : null;
      if (selectedBeat && Number(selectedBeat.is_locked)) throw new Error('Unlock the adapted beat before rewriting it.');
      const expected = pending.type === 'beat' ? [pending.beatKey] : beats.filter((beat) => !Number(beat.is_locked)).map((beat) => beat.beat_key);
      const allKeys = pending.type === 'beat' ? expected : beats.map((beat) => beat.beat_key);
      const keys = proposals.map((beat) => String(beat.beat_key || ''));
      const matches = (wanted) => keys.length === wanted.length && wanted.every((key, index) => keys[index] === key);
      if (!matches(expected) && !matches(allKeys)) throw new Error('AI beat result omitted, duplicated, or reordered a beat key.');
      const currentByKey = new Map(beats.map((beat) => [beat.beat_key, beat]));
      if (proposals.some((proposal) => {
        const current = currentByKey.get(String(proposal.beat_key || ''));
        return current && Number(current.is_locked) && String(proposal.adapted_beat || '').trim() !== String(current.adapted_beat || '').trim();
      })) throw new Error('AI beat result attempted to change a locked beat.');
      if (proposals.some((beat) => !Number(currentByKey.get(String(beat.beat_key || ''))?.is_locked) && !String(beat.adapted_beat || '').trim())) throw new Error('AI beat result contains an empty adapted beat.');
      const byKey = new Map(proposals.map((beat) => [String(beat.beat_key), beat]));
      const updated = beats.map((beat) => {
        const proposal = byKey.get(beat.beat_key);
        if (!proposal || Number(beat.is_locked)) return beat;
        return { ...beat, speaker_slot: proposal.speaker_slot || beat.speaker_slot || '', adapted_beat: String(proposal.adapted_beat || '').trim() };
      });
      state.bundle = await api('save_beats', { draft_id: pending.draftId, beats: updated, archive_missing: true });
      await refreshScene(pending.draftId);
      status(pending.type === 'beat' ? 'Selected adapted beat rewritten.' : 'Adapted beat plan applied.', 'ok');
      return;
    }
    if (pending.type === 'line_to_beats') {
      const bundle = await api('load', { draft_id: pending.draftId });
      const beats = activeBeats(bundle);
      const proposals = Array.isArray(parsed.beats) ? parsed.beats : [];
      if (proposals.length !== 1 || String(proposals[0]?.beat_key || '') !== pending.beatKey) throw new Error('AI beat result did not return exactly the selected beat key.');
      const currentByKey = new Map(beats.map((beat) => [beat.beat_key, beat]));
      const current = currentByKey.get(pending.beatKey);
      if (!current) throw new Error('Selected beat no longer exists.');
      if (Number(current.is_locked)) throw new Error('Unlock the adapted beat before deriving beat text from the dialogue line.');
      const proposal = proposals[0];
      const original = String(proposal.original_beat || proposal.structural_beat || '').trim();
      const adapted = String(proposal.adapted_beat || '').trim();
      if (!original || !adapted) throw new Error('AI result must include both original_beat and adapted_beat.');
      const updated = beats.map((beat) => beat.beat_key === pending.beatKey ? {
        ...beat,
        speaker_slot: dialogueSpeakerSlot(bundle, beat.beat_key) || normalizedSlot(proposal.speaker_slot) || normalizedSlot(beat.speaker_slot),
        original_beat: original,
        adapted_beat: adapted,
      } : beat);
      state.bundle = await api('save_beats', { draft_id: pending.draftId, beats: updated, archive_missing: true });
      await refreshScene(pending.draftId);
      status('Original and adapted beats updated from the dialogue line.', 'ok');
      return;
    }
    if (pending.type === 'lines_to_beats') {
      const bundle = await api('load', { draft_id: pending.draftId });
      const beats = activeBeats(bundle);
      const proposals = Array.isArray(parsed.beats) ? parsed.beats : [];
      const expected = beats.filter((beat) => !Number(beat.is_locked)).map((beat) => beat.beat_key);
      const allKeys = beats.map((beat) => beat.beat_key);
      const keys = proposals.map((beat) => String(beat.beat_key || ''));
      const matches = (wanted) => keys.length === wanted.length && wanted.every((key, index) => keys[index] === key);
      if (!matches(expected) && !matches(allKeys)) throw new Error('AI beat result omitted, duplicated, or reordered a beat key.');
      const currentByKey = new Map(beats.map((beat) => [beat.beat_key, beat]));
      if (proposals.some((proposal) => {
        const current = currentByKey.get(String(proposal.beat_key || ''));
        if (!current || !Number(current.is_locked)) return false;
        return String(proposal.original_beat || '').trim() !== String(current.original_beat || '').trim()
          || String(proposal.adapted_beat || '').trim() !== String(current.adapted_beat || '').trim();
      })) throw new Error('AI beat result attempted to change a locked beat.');
      const byKey = new Map(proposals.map((beat) => [String(beat.beat_key), beat]));
      const updated = beats.map((beat) => {
        const proposal = byKey.get(beat.beat_key);
        if (!proposal || Number(beat.is_locked)) return beat;
        const original = String(proposal.original_beat || proposal.structural_beat || '').trim();
        const adapted = String(proposal.adapted_beat || '').trim();
        if (!original || !adapted) throw new Error('AI result must include original_beat and adapted_beat for every unlocked beat.');
        return {
          ...beat,
          speaker_slot: dialogueSpeakerSlot(bundle, beat.beat_key) || normalizedSlot(proposal.speaker_slot) || normalizedSlot(beat.speaker_slot),
          original_beat: original,
          adapted_beat: adapted,
        };
      });
      state.bundle = await api('save_beats', { draft_id: pending.draftId, beats: updated, archive_missing: true });
      await refreshScene(pending.draftId);
      status('Original and adapted beat plan updated from dialogue lines.', 'ok');
      return;
    }
    if (pending.type === 'dialogue') {
      const exchanges = Array.isArray(parsed.exchanges) ? parsed.exchanges : [];
      if (exchanges.length !== pending.draftIds.length) throw new Error('AI dialogue result omitted or added an exchange.');
      const groups = [];
      for (let index = 0; index < pending.draftIds.length; index += 1) {
        const draftId = pending.draftIds[index];
        const bundle = await api('load', { draft_id: draftId });
        const result = exchanges[index];
        if (String(result.draft_key || '') !== String(bundle.draft.draft_key)) throw new Error('AI dialogue result returned an unknown or out-of-order draft key.');
        const beats = activeBeats(bundle);
        const lines = Array.isArray(result.lines) ? result.lines : [];
        const expectedKeys = beats.map((beat) => beat.beat_key);
        if (lines.length !== expectedKeys.length || expectedKeys.some((key, lineIndex) => String(lines[lineIndex]?.beat_key || '') !== key)) throw new Error(`Dialogue for ${bundle.draft.title} does not contain exactly one ordered line per beat.`);
        const lockedByKey = new Map((bundle.lines || []).filter((line) => Number(line.is_locked)).map((line) => [line.beat_key, line]));
        const normalized = lines.map((line) => {
          const locked = lockedByKey.get(String(line.beat_key));
          return locked ? { beat_key: locked.beat_key, speaker_slot: locked.speaker_slot, speaker: locked.speaker, text: locked.body, action: locked.stage_direction || '', locked: true } : line;
        });
        groups.push({ draft_id: draftId, lines: normalized });
      }
      await api('save_stack_lines', { groups });
      await refreshScene(state.bundle?.draft?.id || pending.draftIds[0]);
      status('Grouped exchange dialogue applied. Locked lines were preserved.', 'ok');
      return;
    }
    if (pending.type === 'line') {
      const lines = Array.isArray(parsed.lines) ? parsed.lines : [];
      if (lines.length !== 1 || String(lines[0].beat_key || '') !== pending.beatKey) throw new Error('AI line result did not return exactly the selected beat key.');
      state.bundle = await api('save_lines', { draft_id: pending.draftId, lines, source_type: 'generated' });
      await refreshScene(pending.draftId);
      status('Dialogue line regenerated as a new version.', 'ok');
      return;
    }
    if (pending.type === 'generalize') {
      const bundle = await api('load', { draft_id: pending.draftId });
      const beats = activeBeats(bundle);
      const proposals = Array.isArray(parsed.beats) ? parsed.beats : [];
      if (proposals.length !== beats.length || beats.some((beat, index) => String(proposals[index]?.beat_key || '') !== beat.beat_key)) throw new Error('Generalized recipe did not preserve every beat key in order.');
      state.generalized = { title: String(parsed.title || `${bundle.draft.title} recipe`), use_for: String(parsed.use_for || ''), beats: proposals.map((proposal) => String(proposal.generalized_beat || '')) };
      renderGeneralizedReview();
    }
  }

  function renderGeneralizedReview() {
    if (!state.generalized) return;
    $('[data-dgen-generalized-title]').value = state.generalized.title;
    $('[data-dgen-generalized-use]').value = state.generalized.use_for;
    $('[data-dgen-generalized-beats]').innerHTML = state.generalized.beats.map((beat, index) => `<label class="field">Generalized beat ${index + 1}<textarea rows="2" data-generalized-beat>${esc(beat)}</textarea></label>`).join('');
    $('[data-dgen-recipe-review]').hidden = false;
  }

  async function refreshStackBundles() {
    state.stackBundles = new Map();
    await Promise.all(state.stack.map(async (item) => {
      state.stackBundles.set(Number(item.draft_id), await api('load', { draft_id: Number(item.draft_id) }));
    }));
    renderStack();
    renderDialogue();
  }

  function renderStack() {
    $('[data-dgen-ai-stack]').disabled = !state.stack.length;
    $('[data-dgen-save-scene]').disabled = !state.sceneId || !state.drafts.some((draft) => Number(draft.beat_count || 0) > 0);
    $('[data-dgen-stack]').innerHTML = state.stack.map((item, index) => `<article class="dgen-stack-card" data-stack-draft="${item.draft_id}">
      <span class="dgen-stack-order">${index + 1}</span>
      <div><strong>${esc(item.title)}</strong><p class="muted">${item.beat_count} beats - ${item.line_count} lines - ${esc(String(item.workflow_status).replaceAll('_', ' '))}</p></div>
      <div class="toolbar">
        <button type="button" class="btn" data-stack-action="open">Reopen</button>
        <button type="button" class="btn" data-stack-action="up"${index === 0 ? ' disabled' : ''}>Up</button>
        <button type="button" class="btn" data-stack-action="down"${index === state.stack.length - 1 ? ' disabled' : ''}>Down</button>
        <button type="button" class="btn" data-stack-action="regen">AI regenerate exchange</button>
        <button type="button" class="btn" data-stack-action="generalize">Generalize recipe</button>
        ${item.workflow_status === 'out_of_sync' ? '<button type="button" class="btn primary" data-stack-action="update">Update stacked exchange</button>' : ''}
      </div>
    </article>`).join('') || '<p class="muted">Prepare an adapted beat plan, then add it to this scene stack.</p>';
  }

  function renderDialogue() {
    $('[data-dgen-dialogue]').innerHTML = state.stack.map((item) => {
      const bundle = state.stackBundles.get(Number(item.draft_id));
      const lines = bundle?.lines || [];
      const lineHtml = lines.map((line) => {
        const selected = state.selectedLineKey === `${item.draft_id}:${line.beat_key}`;
        const versions = selected && Array.isArray(line.versions) && line.versions.length > 1 ? `<div class="dgen-line-versions">${line.versions.map((version) => `<button type="button" class="btn${Number(version.is_selected) ? ' primary' : ''}" data-line-version="${version.id}" data-line-id="${line.id}">v${version.version_number}</button>`).join('')}</div>` : '';
        const tools = selected ? `<div class="dgen-row-tools">
          <button type="button" class="btn" data-line-action="edit">Edit</button>
          <button type="button" class="btn" data-line-action="lock">${Number(line.is_locked) ? 'Unlock' : 'Lock'}</button>
          <button type="button" class="btn" data-line-action="regen"${Number(line.is_locked) ? ' disabled' : ''}>AI regenerate line</button>
        </div>${versions}` : '';
        return `<article class="dgen-draft-line${selected ? ' is-selected' : ''}" data-line-beat="${esc(line.beat_key)}" data-line-id="${line.id}">
          <button type="button" class="dgen-row-select" data-line-select>${esc(slotLabel(line.speaker_slot))}</button>
          <div class="dgen-line-content"><span class="dgen-beat-label">${esc(line.original_beat || '')}</span><small>${esc(line.adapted_beat || '')}</small><strong>${esc(line.speaker || slotLabel(line.speaker_slot))}</strong><p>${esc(line.body)}</p>${line.stage_direction ? `<em>${esc(line.stage_direction)}</em>` : ''}${Number(line.is_locked) ? '<span class="badge">Locked</span>' : ''}</div>
          ${tools}
        </article>`;
      }).join('') || '<p class="muted">No dialogue yet. Generate the stack after its adapted beats are ready.</p>';
      return `<section class="dgen-exchange-dialogue" data-dialogue-draft="${item.draft_id}"><header><span class="dgen-stack-order">${item.exchange_order}</span><h3>${esc(item.title)}</h3><span class="badge">${item.beat_count} beats</span></header>${lineHtml}</section>`;
    }).join('') || '<p class="muted">The scene stack is empty.</p>';
  }

  async function generateDialogueFor(draftIds, label) {
    const bundles = [];
    for (const draftId of draftIds) bundles.push(await api('load', { draft_id: Number(draftId) }));
    const missing = bundles.find((bundle) => activeBeats(bundle).some((beat) => !String(beat.adapted_beat || '').trim()));
    if (missing) throw new Error(`Adapt every beat in "${missing.draft.title}" before generating dialogue.`);
    launchAi('exchange_draft.dialogue', label, stackAiContext(bundles), { type: 'dialogue', draftIds: bundles.map((bundle) => Number(bundle.draft.id)) });
  }

  function bind() {
    $('[data-dgen-scene]').addEventListener('change', async (event) => {
      state.sceneId = Number(event.target.value || 0);
      state.bundle = null;
      const current = scene();
      $('[data-dgen-scene-preview]').textContent = current ? (current.summary || current.pressure || '') : 'Select a scene to begin.';
      $('[data-dgen-edit-scene]').href = current ? `scene-setup.php?scene_id=${current.id}` : 'scene-setup.php';
      try { await refreshScene(); } catch (error) { status(error.message, 'bad'); }
    });
    $('[data-dgen-draft]').addEventListener('change', (event) => loadDraft(Number(event.target.value || 0)).catch((error) => status(error.message, 'bad')));
    $('[data-dgen-new-draft]').addEventListener('click', () => createDraft('').catch((error) => status(error.message, 'bad')));
    $('[data-dgen-recipe]').addEventListener('change', async (event) => {
      const key = event.target.value;
      if (!key) return;
      if (state.bundle && !window.confirm('Create a new persistent draft from this recipe? The current draft will remain saved.')) {
        renderDraft();
        return;
      }
      try { await createDraft(key); } catch (error) { status(error.message, 'bad'); }
    });
    $('[data-dgen-rename-draft]').addEventListener('click', () => {
      if (!state.bundle) return;
      const title = window.prompt('Exchange draft title:', state.bundle.draft.title);
      if (!title) return;
      state.bundle.draft.title = title.trim();
      scheduleMetaSave();
    });
    $('[data-dgen-archive-draft]').addEventListener('click', async () => {
      if (!state.bundle || !window.confirm('Archive this draft? A stacked exchange will also be deprecated.')) return;
      try {
        const data = await api('archive', { draft_id: Number(state.bundle.draft.id) });
        state.drafts = data.drafts || [];
        state.stack = data.stack || [];
        state.bundle = null;
        renderDraftOptions(); renderDraft(); await refreshStackBundles();
      } catch (error) { status(error.message, 'bad'); }
    });
    $('[data-dgen-promote]').addEventListener('click', async () => {
      if (!state.bundle) return;
      try {
        saveState('Updating exchange stack...', 'busy');
        state.bundle = await api('promote', { draft_id: Number(state.bundle.draft.id) });
        await refreshScene(Number(state.bundle.draft.id));
        status('Exchange stack updated. Canonical GPT-facing data is now synchronized.', 'ok');
      } catch (error) { status(error.message, 'bad'); saveState('Stack update failed', 'bad'); }
    });
    $('[data-dgen-speakers]').addEventListener('change', () => { renderSpeakerSummary(); scheduleMetaSave(); });
    $('[data-dgen-user-notes]').addEventListener('input', scheduleMetaSave);
    $('[data-dgen-object]').addEventListener('input', scheduleMetaSave);
    $('[data-dgen-context-search]').addEventListener('input', renderContext);
    $('[data-dgen-context-results]').addEventListener('change', (event) => {
      const input = event.target.closest('[data-context-id]');
      if (!input) return;
      if (input.checked) state.contextIds.add(input.dataset.contextId); else state.contextIds.delete(input.dataset.contextId);
      renderContext(); scheduleMetaSave();
    });
    $('[data-dgen-add-beat]').addEventListener('click', () => {
      const beats = readBeatRows(); beats.push(newBeat()); saveBeats(beats, false);
    });
    $('[data-dgen-beats]').addEventListener('click', async (event) => {
      const restoreButton = event.target.closest('[data-beat-restore]');
      if (restoreButton) {
        const archived = (state.bundle?.beats || []).find((beat) => beat.beat_key === restoreButton.dataset.beatRestore);
        if (!archived) return;
        const beats = readBeatRows();
        beats.push({
          id: Number(archived.id || 0),
          beat_key: archived.beat_key,
          row_version: Number(archived.row_version || 0),
          source_beat_order: Number(archived.source_beat_order || beats.length + 1),
          beat_order: beats.length + 1,
          original_beat: archived.original_beat || '',
          adapted_beat: archived.adapted_beat || '',
          speaker_slot: archived.speaker_slot || '',
          is_locked: Number(archived.is_locked) ? 1 : 0,
          is_active: 1,
        });
        saveBeats(beats, Boolean(Number(archived.is_locked)));
        return;
      }
      const row = event.target.closest('[data-draft-beat-row]');
      if (!row) return;
      if (event.target.closest('[data-beat-select]')) {
        state.selectedBeatKey = state.selectedBeatKey === row.dataset.key ? '' : row.dataset.key;
        renderBeats(); return;
      }
      const actionButton = event.target.closest('[data-beat-action]');
      if (!actionButton) return;
      const beats = readBeatRows();
      const index = beats.findIndex((beat) => beat.beat_key === row.dataset.key);
      const action = actionButton.dataset.beatAction;
      if (action === 'above') beats.splice(index, 0, newBeat());
      if (action === 'below') beats.splice(index + 1, 0, newBeat());
      if (action === 'up' && index > 0) [beats[index - 1], beats[index]] = [beats[index], beats[index - 1]];
      if (action === 'down' && index < beats.length - 1) [beats[index + 1], beats[index]] = [beats[index], beats[index + 1]];
      if (action === 'archive') {
        if (beats[index].is_locked && !window.confirm('This adapted beat is locked. Delete it and its dialogue anyway?')) return;
        beats.splice(index, 1);
      }
      if (action === 'ai') {
        const bundle = state.bundle;
        const context = draftAiContext(bundle, false);
        context.selected_beat_key = row.dataset.key;
        launchAi('exchange_draft.beat', 'Rewrite selected adapted beat', context, { type: 'beat', draftId: Number(bundle.draft.id), beatKey: row.dataset.key });
        return;
      }
      if (action === 'line-to-beats') {
        const lineText = String($('[data-beat-line]', row)?.value || '').trim();
        if (!lineText) {
          status('Add a dialogue line before deriving beats from it.', 'bad');
          return;
        }
        const bundle = await syncBeatSpeakersFromDialogue();
        if (!bundle) return;
        const context = lineToBeatsAiContext(bundle, row.dataset.key, lineText);
        launchAi('exchange_draft.line_to_beats', 'Derive beats from selected dialogue line', context, { type: 'line_to_beats', draftId: Number(bundle.draft.id), beatKey: row.dataset.key });
        return;
      }
      saveBeats(beats, action === 'archive' || action === 'up' || action === 'down');
    });
    $('[data-dgen-beats]').addEventListener('input', (event) => {
      if (event.target.matches('[data-beat-line]')) {
        clearTimeout(state.lineSaveTimer);
        saveState('Saving dialogue...', 'busy');
        state.lineSaveTimer = window.setTimeout(() => saveLineFromBeatField(event.target), 700);
        return;
      }
      clearTimeout(state.saveTimer);
      saveState('Saving beats...', 'busy');
      state.saveTimer = window.setTimeout(() => saveBeats(readBeatRows(), false), 700);
    });
    $('[data-dgen-beats]').addEventListener('change', (event) => {
      if (event.target.matches('[data-beat-lock], [data-beat-slot]')) saveBeats(readBeatRows(), false);
    });
    $('[data-dgen-ai-adapt]').addEventListener('click', () => {
      if (!state.bundle) return;
      launchAi('exchange_draft.beats', 'Adapt complete exchange beat plan', draftAiContext(state.bundle, false), { type: 'beats', draftId: Number(state.bundle.draft.id) });
    });
    $('[data-dgen-save-beats]').addEventListener('click', () => saveBeats(readBeatRows(), false));
    $('[data-dgen-remap-speakers]').addEventListener('click', async () => {
      if (!state.bundle) return;
      try {
        const fresh = await api('load', { draft_id: Number(state.bundle.draft.id) });
        state.bundle = await syncLoadedSpeakersAndBeatsFromDialogue(fresh);
        renderDraft();
        status('Exchange speakers remapped from dialogue.', 'ok');
      } catch (error) {
        saveState('Remap failed', 'bad');
        status(error.message, 'bad');
      }
    });
    $('[data-dgen-ai-lines-to-beats]').addEventListener('click', async () => {
      if (!state.bundle) return;
      const missing = activeBeats(state.bundle).find((beat) => !Number(beat.is_locked) && !String(visibleLineTextForBeat(beat.beat_key) || lineByBeatKey(state.bundle, beat.beat_key)?.body || '').trim());
      if (missing) {
        status('Add dialogue lines before building beats from lines.', 'bad');
        return;
      }
      const bundle = await syncBeatSpeakersFromDialogue();
      if (!bundle) return;
      launchAi('exchange_draft.lines_to_beats', 'Build original and adapted beats from dialogue lines', linesToBeatsAiContext(bundle), { type: 'lines_to_beats', draftId: Number(bundle.draft.id) });
    });
    $('[data-dgen-save-scene]').addEventListener('click', async () => {
      if (!state.sceneId) return;
      const currentDraftId = Number(state.bundle?.draft?.id || 0);
      try {
        saveState('Saving scene version...', 'busy');
        const data = await api('save_scene_version', { scene_id: state.sceneId });
        state.drafts = data.drafts || [];
        state.stack = data.stack || [];
        await refreshScene(currentDraftId);
        status(`Scene version saved: ${Number(data.saved_count || 0)} exchanges, plans, beats, and dialogue synchronized.`, 'ok');
      } catch (error) {
        saveState('Scene save failed', 'bad');
        status(error.message, 'bad');
      }
    });
    $('[data-dgen-ai-stack]').addEventListener('click', () => generateDialogueFor(state.stack.map((item) => Number(item.draft_id)), 'Generate exchange stack dialogue').catch((error) => status(error.message, 'bad')));
    $('[data-dgen-stack]').addEventListener('click', async (event) => {
      const card = event.target.closest('[data-stack-draft]');
      const button = event.target.closest('[data-stack-action]');
      if (!card || !button) return;
      const draftId = Number(card.dataset.stackDraft);
      const index = state.stack.findIndex((item) => Number(item.draft_id) === draftId);
      const action = button.dataset.stackAction;
      try {
        if (action === 'open') { await loadDraft(draftId); return; }
        if (action === 'up' && index > 0) [state.stack[index - 1], state.stack[index]] = [state.stack[index], state.stack[index - 1]];
        if (action === 'down' && index < state.stack.length - 1) [state.stack[index + 1], state.stack[index]] = [state.stack[index], state.stack[index + 1]];
        if (action === 'up' || action === 'down') {
          state.stack = await api('reorder_stack', { scene_id: state.sceneId, draft_ids: state.stack.map((item) => Number(item.draft_id)) });
          renderStack(); renderDialogue(); return;
        }
        if (action === 'regen') { await generateDialogueFor([draftId], 'Regenerate exchange dialogue'); return; }
        if (action === 'update') { state.bundle = await api('promote', { draft_id: draftId }); await refreshScene(draftId); return; }
        if (action === 'generalize') {
          const bundle = await api('load', { draft_id: draftId });
          launchAi('exchange_draft.generalize', 'Generalize exchange as recipe', draftAiContext(bundle), { type: 'generalize', draftId });
        }
      } catch (error) { status(error.message, 'bad'); }
    });
    $('[data-dgen-dialogue]').addEventListener('click', async (event) => {
      const exchange = event.target.closest('[data-dialogue-draft]');
      const row = event.target.closest('[data-line-beat]');
      if (!exchange || !row) return;
      const draftId = Number(exchange.dataset.dialogueDraft);
      const beatKey = row.dataset.lineBeat;
      if (event.target.closest('[data-line-select]')) {
        const key = `${draftId}:${beatKey}`;
        state.selectedLineKey = state.selectedLineKey === key ? '' : key;
        renderDialogue(); return;
      }
      const version = event.target.closest('[data-line-version]');
      if (version) {
        try { await api('select_line_version', { draft_id: draftId, line_id: Number(version.dataset.lineId), version_id: Number(version.dataset.lineVersion) }); await refreshScene(state.bundle?.draft?.id || draftId); } catch (error) { status(error.message, 'bad'); }
        return;
      }
      const button = event.target.closest('[data-line-action]');
      if (!button) return;
      const bundle = await api('load', { draft_id: draftId });
      const line = bundle.lines.find((item) => item.beat_key === beatKey);
      if (!line) return;
      try {
        if (button.dataset.lineAction === 'edit') {
          if (Number(line.is_locked)) throw new Error('Unlock the line before editing it.');
          const text = window.prompt('Dialogue line:', line.body);
          if (text == null || !text.trim()) return;
          await api('save_lines', { draft_id: draftId, lines: [{ beat_key: beatKey, speaker_slot: line.speaker_slot, speaker: line.speaker, text: text.trim(), action: line.stage_direction || '', locked: false }], source_type: 'manual' });
          await refreshScene(state.bundle?.draft?.id || draftId);
        }
        if (button.dataset.lineAction === 'lock') {
          await api('save_lines', { draft_id: draftId, lines: [{ beat_key: beatKey, speaker_slot: line.speaker_slot, speaker: line.speaker, text: line.body, action: line.stage_direction || '', locked: !Number(line.is_locked) }], source_type: 'manual' });
          await refreshScene(state.bundle?.draft?.id || draftId);
        }
        if (button.dataset.lineAction === 'regen') {
          const context = draftAiContext(bundle); context.selected_beat_key = beatKey;
          launchAi('exchange_draft.line', 'Regenerate selected dialogue line', context, { type: 'line', draftId, beatKey });
        }
      } catch (error) { status(error.message, 'bad'); }
    });
    $('[data-dgen-ai-target]').addEventListener('input', async (event) => {
      if (!state.aiPending) return;
      const pending = state.aiPending;
      state.aiPending = null;
      try {
        status('Validating AI Assist result...', 'busy');
        await applyAiResult(parseAiJson(event.target.value), pending);
      } catch (error) { status(error.message, 'bad'); }
    });
    $$('[data-dgen-review-close]').forEach((button) => button.addEventListener('click', () => { $('[data-dgen-recipe-review]').hidden = true; }));
    $('[data-dgen-save-generalized]').addEventListener('click', async () => {
      try {
        const result = await api('save_generalized_recipe', {
          title: $('[data-dgen-generalized-title]').value,
          use_for: $('[data-dgen-generalized-use]').value,
          beats: $$('[data-generalized-beat]').map((field) => field.value),
        });
        const raw = JSON.parse(result.beats_json || '[]');
        BOOT.recipes.push({ key: `template:${result.id}`, kind: 'template', id: Number(result.id), title: result.title, summary: result.use_for || '', beats: raw.map((beat) => typeof beat === 'object' ? (beat.label || beat.beat || '') : String(beat)) });
        BOOT.recipes.sort((a, b) => a.title.localeCompare(b.title));
        renderRecipes();
        $('[data-dgen-recipe-review]').hidden = true;
        status(`Reusable recipe "${result.title}" saved.`, 'ok');
      } catch (error) { status(error.message, 'bad'); }
    });
  }

  function init() {
    renderScenes();
    renderRecipes();
    renderDraftOptions();
    renderSpeakers();
    renderContext();
    renderDraft();
    renderStack();
    renderDialogue();
    bind();
  }

  init();
})();
