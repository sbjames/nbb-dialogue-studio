(function () {
  'use strict';
  const BOOT = window.NBB_DGEN;
  if (!BOOT) return;

  const $ = (sel, root) => (root || document).querySelector(sel);
  const $$ = (sel, root) => Array.from((root || document).querySelectorAll(sel));
  const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const DEFAULT_MODEL = 'story max 2';
  const SLOT_COLORS = { A: '#00d4ff', B: '#ff6b9d', C: '#ffd700', D: '#9d6bff' };

  const state = {
    llm: Object.assign({}, BOOT.llm),
    speakers: { A: { name: '', role: '', include: true, voiceOverride: null }, B: { name: '', role: '', include: true, voiceOverride: null }, C: { name: '', role: '', include: true, voiceOverride: null }, D: { name: '', role: '', include: true, voiceOverride: null } },
    stack: [], // {id,type,title,text,tokens,include}
    lines: [], // {speaker_slot,speaker,beat,text,action,locked,status}
    selectedLine: null,
    editingLine: null,
    generationId: 0,
    promptTemplates: BOOT.promptTemplates || [],
    contextTemplates: BOOT.contextTemplates || [],
    recipes: [].concat(BOOT.recipes || [], (BOOT.recipeTemplates || []).map((r) => Object.assign({}, r, { id: 'tpl:' + r.id, recipeKind: 'exchange_template' }))),
    recipeStack: [],
    exchangeTargets: new Set(['1']),
    exchangePlanDrafts: [],
    exchangePlanEdited: false,
    generationStack: new Set(['exchange_plan', 'recipe', 'current_lines', 'context_stack']),
    sceneLoadRequestId: 0,
    contextCurrentSceneOnly: false,
    pmId: 0,
  };

  // ---------- API ----------
  async function api(action, payload) {
    const body = Object.assign({ action, csrf_token: BOOT.csrfToken, llm: currentLlm() }, payload || {});
    const res = await fetch(BOOT.apiUrl, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
    let json;
    try { json = await res.json(); } catch (e) { throw new Error('Server returned invalid JSON (HTTP ' + res.status + ').'); }
    if (!json.ok) { const err = new Error(json.error || 'Request failed.'); err.raw = json.raw; throw err; }
    return json.data;
  }

  function setStatus(msg, kind) {
    const el = $('[data-dgen-status]');
    el.textContent = msg || '';
    el.className = 'dgen-status' + (kind ? ' ' + kind : '');
  }

  function showRaw(raw) {
    const panel = $('[data-dgen-raw-panel]');
    panel.hidden = !raw;
    $('[data-dgen-raw]').textContent = raw || '';
  }

  function modal(title, body) {
    $('[data-dgen-modal-title]').textContent = title;
    $('[data-dgen-modal-body]').textContent = body;
    $('[data-dgen-modal]').hidden = false;
  }

  // ---------- LLM settings ----------
  const LLM_FIELDS = {
    base_url: '[data-dgen-llm-base]', model: '[data-dgen-llm-model]', temperature: '[data-dgen-llm-temperature]',
    max_tokens: '[data-dgen-llm-max-tokens]', top_p: '[data-dgen-llm-top-p]', timeout: '[data-dgen-llm-timeout]',
    presence_penalty: '[data-dgen-llm-presence]', frequency_penalty: '[data-dgen-llm-frequency]',
  };
  function renderLlm() { Object.keys(LLM_FIELDS).forEach((k) => { $(LLM_FIELDS[k]).value = state.llm[k] || (k === 'model' ? DEFAULT_MODEL : ''); }); }
  function currentLlm() {
    const out = {};
    Object.keys(LLM_FIELDS).forEach((k) => {
      const v = $(LLM_FIELDS[k]).value;
      out[k] = ['base_url', 'model'].includes(k) ? v.trim() : Number(v);
    });
    return out;
  }

  async function testConnection() {
    const badge = $('[data-dgen-conn-status]');
    badge.textContent = 'Testing…'; badge.className = 'dgen-conn-badge';
    try {
      const data = await api('test_connection');
      badge.textContent = data.model_present ? 'Local LLM Connected' : 'Connected (check model)';
      badge.classList.add('ok');
      const preferred = data.models.find((m) => /story\s*max\s*2/i.test(m)) || '';
      if (!$('[data-dgen-llm-model]').value.trim() && preferred) $('[data-dgen-llm-model]').value = preferred;
      const activeModel = currentLlm().model;
      const options = '<option value="">(model)</option>' + data.models.map((m) => '<option' + (m === activeModel ? ' selected' : '') + '>' + esc(m) + '</option>').join('');
      $('[data-dgen-model-quick]').innerHTML = options;
      $('#dgen-model-list').innerHTML = data.models.map((m) => '<option value="' + esc(m) + '">').join('');
    } catch (e) {
      badge.textContent = 'Connection failed'; badge.classList.add('bad');
      setStatus(e.message, 'bad');
    }
  }

  // ---------- Speakers ----------
  function characterOptions(selected) {
    return '<option value="">(none)</option>' + BOOT.characters.map((c) => '<option value="' + esc(c.name) + '"' + (c.name === selected ? ' selected' : '') + '>' + esc(c.name) + '</option>').join('');
  }

  function characterByName(name) {
    return BOOT.characters.find((c) => c.name === name) || null;
  }

  function roleFromCharacter(char) {
    if (!char || !char.voice) return '';
    const lines = String(char.voice).split(/\n+/).map((line) => line.trim()).filter(Boolean);
    const archetype = lines.find((line) => /^Archetype:/i.test(line));
    const wants = lines.find((line) => /^Wants:/i.test(line));
    if (archetype && wants) return archetype.replace(/^Archetype:\s*/i, '') + '; ' + wants.replace(/^Wants:\s*/i, 'wants ');
    if (archetype) return archetype.replace(/^Archetype:\s*/i, '');
    if (wants) return wants.replace(/^Wants:\s*/i, 'Wants ');
    return lines[0] || '';
  }

  function setSpeakerName(slot, name) {
    const sp = state.speakers[slot];
    sp.name = name;
    sp.voiceOverride = null;
    if (!sp.role.trim()) {
      sp.role = roleFromCharacter(characterByName(name));
    }
  }

  function syncSpeakersFromLines(lines) {
    const names = Array.from(new Set((lines || []).map((line) => String(line.speaker || '').trim()).filter(Boolean))).slice(0, 4);
    names.forEach((name, index) => {
      const slot = ['A', 'B', 'C', 'D'][index];
      if (!slot) return;
      setSpeakerName(slot, name);
      state.speakers[slot].include = true;
    });
    renderSpeakers();
  }

  function renderSpeakerSummary() {
    const el = $('[data-dgen-speaker-summary]');
    if (!el) return;
    el.textContent = ['A', 'B', 'C', 'D'].map((slot) => {
      const name = state.speakers[slot].name || '(none)';
      return slot + ': ' + name;
    }).join('  ');
  }

  function renderSpeakers() {
    const chosen = ['A', 'B', 'C', 'D'].map((s) => state.speakers[s].name).filter(Boolean);
    $('[data-dgen-speakers]').innerHTML = ['A', 'B', 'C', 'D'].map((slot) => {
      const sp = state.speakers[slot];
      const required = slot === 'A' || slot === 'B';
      const dupe = sp.name && chosen.filter((n) => n === sp.name).length > 1;
      return '<div class="dgen-speaker" style="--slot-color:' + SLOT_COLORS[slot] + '">' +
        '<div class="dgen-speaker-head">' +
        '<span class="dgen-slot-badge">' + slot + '</span>' +
        '<select class="dgen-speaker-name-select" data-speaker-name="' + slot + '">' + characterOptions(sp.name) + '</select>' +
        (required ? '<em class="dgen-speaker-required">*</em>' : '') +
        '<label class="dgen-check dgen-speaker-include"><input type="checkbox" data-speaker-include="' + slot + '"' + (sp.include ? ' checked' : '') + '></label>' +
        '<button type="button" class="btn dgen-icon-btn dgen-speaker-notes" data-speaker-voice="' + slot + '"' + (sp.name ? '' : ' disabled') + ' title="Edit voice notes for LLM context" aria-label="Edit voice notes for speaker ' + slot + '">✎</button>' +
        '</div>' +
        '<input data-speaker-role="' + slot + '" placeholder="Role / function" value="' + esc(sp.role) + '">' +
        (dupe ? '<p class="dgen-warn">Duplicate character selected.</p>' : '') +
        '</div>';
    }).join('');
    renderSpeakerSummary();
  }

  function speakerPayload() {
    const out = {};
    ['A', 'B', 'C', 'D'].forEach((slot) => {
      const sp = state.speakers[slot];
      const char = characterByName(sp.name);
      const context = sp.voiceOverride !== null ? sp.voiceOverride : (char ? char.voice : '');
      out[slot] = { name: sp.name, role: sp.role, include: sp.include && !!sp.name, context };
    });
    return out;
  }

  function openVoiceNotes(slot) {
    const sp = state.speakers[slot];
    const char = characterByName(sp.name);
    const body = $('[data-dgen-modal-body]');
    $('[data-dgen-modal-title]').textContent = 'Voice & Notes: ' + (sp.name || slot);
    body.innerHTML = '<label class="field">LLM voice context<textarea rows="12" data-dgen-voice-edit="' + slot + '">' + esc(sp.voiceOverride !== null ? sp.voiceOverride : (char ? char.voice : '')) + '</textarea></label>' +
      '<p class="muted">This edits the context sent for this generation session only.</p>' +
      '<div class="dialogue-actions"><button type="button" class="btn primary" data-dgen-save-voice-notes="' + slot + '">Use These Notes</button>' +
      '<button type="button" class="btn" data-dgen-reset-voice-notes="' + slot + '">Reset To Character</button></div>';
    $('[data-dgen-modal]').hidden = false;
  }

  // ---------- Recipe ----------
  function recipeById(id) {
    return state.recipes.find((r) => String(r.id) === String(id)) || null;
  }

  function recipeEntryId(entry) {
    return typeof entry === 'object' && entry ? entry.id : entry;
  }

  function recipeFromEntry(entry) {
    return recipeById(recipeEntryId(entry));
  }

  function normalizeRecipeEntry(entry) {
    if (typeof entry === 'object' && entry) return entry;
    const r = recipeById(entry);
    return { id: String(entry), rawPlan: recipePlanFrom(r), adaptedPlan: '', guidance: '', open: true };
  }

  function selectedRecipe() {
    const id = $('[data-dgen-recipe]').value;
    return recipeById(id);
  }

  function exchangeTemplateRecipes() {
    return (BOOT.recipeTemplates || []).map((r) => Object.assign({}, r, { id: 'tpl:' + r.id, recipeKind: 'exchange_template' }));
  }

  function refreshRecipeList(data) {
    if (data && Array.isArray(data.recipeTemplates)) BOOT.recipeTemplates = data.recipeTemplates;
    if (data && Array.isArray(data.recipes)) BOOT.recipes = data.recipes;
    state.recipes = [].concat(BOOT.recipes || [], exchangeTemplateRecipes());
    state.recipes = state.recipes.map((recipe) => recipe.beats ? recipe : Object.assign(recipe, { beats: [] }));
  }

  function recipeEditorUrl() {
    const r = selectedRecipe();
    const params = new URLSearchParams();
    const sceneId = Number($('[data-dgen-scene]').value || 0);
    if (sceneId > 0) params.set('scene_id', String(sceneId));
    if (r && String(r.id).startsWith('tpl:')) {
      params.set('edit_template_id', String(r.id).replace('tpl:', ''));
      return 'exchange-recipe-editor.php?' + params.toString() + '#template-form';
    }
    const plan = ($('[data-dgen-adapted-plan]').value.trim() || $('[data-dgen-raw-plan]').value.trim() || recipePlanText()).trim();
    const objectText = $('[data-dgen-object]') ? $('[data-dgen-object]').value.trim() : '';
    if (r) {
      params.set('prefill_title', r.title || 'Exchange recipe');
      params.set('prefill_label', r.label || r.title || 'Exchange recipe');
      params.set('prefill_category', r.category || 'exchange_recipe');
      params.set('prefill_use_for', r.summary || '');
      params.set('prefill_beats', (r.beats || []).join('\n') || plan);
      params.set('prefill_required_pivot', r.required_pivot || '');
      params.set('prefill_risk_notes', r.risk_notes || '');
    } else if (plan) {
      params.set('prefill_title', 'Exchange recipe ' + new Date().toISOString().slice(0, 10));
      params.set('prefill_label', 'Exchange recipe from dialogue generator');
      params.set('prefill_category', 'exchange_recipe');
      params.set('prefill_use_for', $('[data-dgen-user-notes]').value.trim() || 'Generated from the dialogue generator exchange plan.');
      params.set('prefill_beats', plan);
    }
    if (objectText) {
      params.set('prefill_risk_notes', [params.get('prefill_risk_notes') || '', 'Object / secret / evidence: ' + objectText].filter(Boolean).join('\n'));
    }
    const query = params.toString();
    return 'exchange-recipe-editor.php' + (query ? '?' + query : '') + '#template-form';
  }

  function syncRecipeEditorLink() {
    const link = $('[data-dgen-edit-recipes]');
    if (link) link.href = recipeEditorUrl();
  }

  function renderRecipeOptions() {
    $('[data-dgen-recipe]').innerHTML = '<option value="">(no recipe)</option>' +
      state.recipes.map((r) => '<option value="' + esc(String(r.id)) + '">' + esc(r.title) + '</option>').join('');
  }

  function renderRecipePreview() {
    const r = selectedRecipe();
    $('[data-dgen-recipe-beats]').innerHTML = r ? r.beats.map((b) => '<span class="dgen-chip">' + esc(b) + '</span>').join('') : '';
    $('[data-dgen-recipe-preview]').textContent = r ? (r.summary || '') : '';
    syncRecipeEditorLink();
  }

  function renderRecipeStack() {
    const holder = $('[data-dgen-recipe-stack]');
    if (!holder) return;
    state.recipeStack = state.recipeStack.map(normalizeRecipeEntry);
    holder.innerHTML = state.recipeStack.length ? state.recipeStack.map((entry, index) => {
      const r = recipeFromEntry(entry);
      if (!r) return '';
      const rawPlan = entry.rawPlan != null ? entry.rawPlan : recipePlanFrom(r);
      const adaptedPlan = entry.adaptedPlan || '';
      const guidance = entry.guidance || '';
      return '<details class="dgen-recipe-stack-item" data-dgen-recipe-card="' + index + '"' + (entry.open === false ? '' : ' open') + '>' +
        '<summary class="dgen-recipe-stack-summary">' +
        '<span class="dgen-stack-order">' + (index + 1) + '</span>' +
        '<span class="dgen-recipe-stack-title"><strong>' + esc(r.title) + '</strong><span class="muted">' + (r.beats && r.beats.length ? esc(r.beats.length + ' beats') : 'summary') + '</span></span>' +
        '</summary>' +
        '<div class="dgen-recipe-stack-body">' +
        '<label class="field">Exchange plan<textarea rows="5" data-dgen-recipe-raw="' + index + '">' + esc(rawPlan) + '</textarea></label>' +
        '<label class="field">Adapted plan<textarea rows="5" data-dgen-recipe-adapted="' + index + '" placeholder="Adapted version for this recipe/exchange.">' + esc(adaptedPlan) + '</textarea></label>' +
        '<label class="field dgen-recipe-guidance">LLM instructions for this exchange<textarea rows="3" data-dgen-recipe-guidance="' + index + '" placeholder="Specific instructions for generating this exchange.">' + esc(guidance) + '</textarea></label>' +
        '<div class="dgen-recipe-card-actions">' +
        '<button type="button" class="btn" data-dgen-recipe-preview-stack="' + index + '">Preview</button>' +
        '<button type="button" class="btn primary" data-dgen-recipe-adapt="' + index + '">Adapt Exchange</button>' +
        '<button type="button" class="btn" data-dgen-recipe-save-plan="' + index + '">Save As New Recipe</button>' +
        '<button type="button" class="btn" data-dgen-recipe-up="' + index + '">Move Up</button>' +
        '<button type="button" class="btn" data-dgen-recipe-down="' + index + '">Move Down</button>' +
        '<button type="button" class="btn danger" data-dgen-recipe-remove="' + index + '">Remove</button>' +
        '</div>' +
        '</div></details>';
    }).join('') : '<p class="muted">No recipes stacked yet. Select a recipe and add it.</p>';
  }

  function recipePlanFrom(r) {
    if (!r) return '';
    if (r.beats.length) return r.beats.join('\n');
    return r.summary || r.title || '';
  }

  function recipePlanText() {
    if (!state.recipeStack.length) return recipePlanFrom(selectedRecipe());
    return state.recipeStack.map((entry, index) => {
      const normalized = normalizeRecipeEntry(entry);
      const r = recipeFromEntry(normalized);
      if (!r) return '';
      const guidance = String(normalized.guidance || '').trim();
      return 'Recipe ' + (index + 1) + ': ' + r.title + '\n' +
        (normalized.rawPlan != null ? normalized.rawPlan : recipePlanFrom(r)) +
        (guidance ? '\n\nLLM guidance for this exchange:\n' + guidance : '');
    }).filter(Boolean).join('\n\n');
  }

  function recipeAdaptedPlanText() {
    return state.recipeStack.map((entry, index) => {
      const normalized = normalizeRecipeEntry(entry);
      const r = recipeFromEntry(normalized);
      if (!r || !String(normalized.adaptedPlan || '').trim()) return '';
      return 'Recipe ' + (index + 1) + ': ' + r.title + '\n' + normalized.adaptedPlan;
    }).filter(Boolean).join('\n\n');
  }

  function syncPlanFieldsFromRecipeStack(updateExchangeStack) {
    if (!state.recipeStack.length) return;
    $('[data-dgen-raw-plan]').value = recipePlanText();
    const adapted = recipeAdaptedPlanText();
    if (adapted) $('[data-dgen-adapted-plan]').value = adapted;
    if (updateExchangeStack) {
      state.exchangePlanEdited = false;
      renderExchangePlanStack(true);
    }
  }

  function applyAdaptedTextToRecipeStack(text) {
    if (!state.recipeStack.length) return;
    const parts = String(text || '').split(/\n(?=Recipe\s+\d+\s*:)/i).map((part) => part.trim()).filter(Boolean);
    if (parts.length > 1) {
      parts.slice(0, state.recipeStack.length).forEach((part, index) => {
        state.recipeStack[index] = normalizeRecipeEntry(state.recipeStack[index]);
        state.recipeStack[index].adaptedPlan = part.replace(/^Recipe\s+\d+\s*:\s*[^\n]*\n?/i, '').trim();
      });
    } else if (state.recipeStack.length === 1) {
      state.recipeStack[0] = normalizeRecipeEntry(state.recipeStack[0]);
      state.recipeStack[0].adaptedPlan = String(text || '').trim();
    }
  }

  function fillPlanFromRecipe(force) {
    const plan = recipePlanText();
    if (!plan) return false;
    const rawPlan = $('[data-dgen-raw-plan]');
    if (!force && rawPlan.value.trim()) return false;
    rawPlan.value = plan;
    rawPlan.dispatchEvent(new Event('input', { bubbles: true }));
    return true;
  }

  function recipeTextFrom(r) {
    if (!r) return '';
    return r.title + (r.beats.length ? '\nBeats: ' + r.beats.join(' -> ') : '') + (r.summary ? '\n' + r.summary : '');
  }

  function recipeText() {
    if (!state.recipeStack.length) return recipeTextFrom(selectedRecipe());
    return state.recipeStack.map((entry, index) => {
      const r = recipeFromEntry(entry);
      return r ? 'Recipe ' + (index + 1) + ':\n' + recipeTextFrom(r) : '';
    }).filter(Boolean).join('\n\n');
  }

  // ---------- Scene ----------
  function selectedScene() {
    const id = Number($('[data-dgen-scene]').value || 0);
    return BOOT.scenes.find((s) => s.id === id) || null;
  }

  function sceneContextText() {
    const s = selectedScene();
    if (!s) return '';
    const beat = $('[data-dgen-beat]').value.trim();
    return ['Scene: ' + s.title + ' (Act ' + (s.act || '?') + ', Scene ' + (s.scene_number || '?') + ')',
      s.summary ? 'Summary: ' + s.summary : '', s.pressure ? 'Pressure: ' + s.pressure : '',
      s.emotional_core ? 'Emotional core: ' + s.emotional_core : '', beat ? 'Beat / moment: ' + beat : '']
      .filter(Boolean).join('\n');
  }

  async function loadSceneDialogue() {
    const scene = selectedScene();
    state.sceneLoadRequestId += 1;
    const requestId = state.sceneLoadRequestId;
    if (!scene) {
      state.lines = [];
      state.generationId = 0;
      renderLines();
      return;
    }
    setStatus('Loading saved scene dialogue…', 'busy');
    try {
      const data = await api('get_scene_dialogue', { scene_id: scene.id });
      if (requestId !== state.sceneLoadRequestId) return;
      state.lines = Array.isArray(data.lines) ? data.lines : [];
      state.generationId = Number(data.generation_id || 0);
      state.selectedLine = null;
      state.editingLine = null;
      renderLines();
      if (state.lines.length) {
        syncSpeakersFromLines(state.lines);
        setStatus('Loaded ' + state.lines.length + ' lines from ' + (data.label || 'the selected scene') + '. Click a line to lock or edit it.', 'ok');
      } else {
        setStatus('No saved dialogue found for "' + scene.title + '".', 'warn');
      }
    } catch (e) {
      if (requestId !== state.sceneLoadRequestId) return;
      state.lines = [];
      state.generationId = 0;
      renderLines();
      setStatus(e.message, 'bad');
    }
  }

  // ---------- Context builder ----------
  function renderContextResults() {
    const query = $('[data-dgen-context-search]').value.trim().toLowerCase();
    const type = $('[data-dgen-context-type-filter]').value;
    const filterToCurrentScene = !!state.contextCurrentSceneOnly;
    const currentSceneId = Number(selectedScene()?.id || 0);
    const inStack = new Set(state.stack.map((i) => i.id));
    const matches = BOOT.contextBlocks.filter((b) =>
      (!type || b.type === type) &&
      (!filterToCurrentScene || !currentSceneId || Number(b.scene_id || 0) === currentSceneId) &&
      (!query || (b.title + ' ' + b.text).toLowerCase().includes(query))
    ).slice(0, 60);
    $('[data-dgen-context-results]').innerHTML = matches.map((b) =>
      '<div class="dgen-ctx-item"><div class="dgen-ctx-copy"><span class="dgen-ctx-type">' + esc(b.type) + '</span> ' +
      '<span class="dgen-ctx-title">' + esc(b.title) + '</span><span class="muted">~' + b.tokens + ' tok</span></div>' +
      '<span class="dgen-ctx-actions">' +
      '<button type="button" data-ctx-preview="' + esc(b.id) + '" title="Preview">👁</button>' +
      '<button type="button" data-ctx-add="' + esc(b.id) + '" title="Add"' + (inStack.has(b.id) ? ' disabled' : '') + '>＋</button>' +
      '</span></div>'
    ).join('') || '<p class="muted">No matching context.</p>';
  }

  function renderStack() {
    const total = state.stack.reduce((sum, i) => sum + (i.include ? i.tokens : 0), 0);
    $('[data-dgen-stack-tokens]').textContent = state.stack.length ? '(' + state.stack.length + ' items, ~' + total + ' tokens)' : '';
    $('[data-dgen-context-stack]').innerHTML = state.stack.map((item, idx) =>
      '<div class="dgen-stack-item' + (item.include ? '' : ' excluded') + '">' +
      '<span class="dgen-stack-order">' + (idx + 1) + '</span>' +
      '<span class="dgen-ctx-type">' + esc(item.type) + '</span>' +
      '<span class="dgen-ctx-title">' + esc(item.title) + '</span>' +
      '<span class="muted">~' + item.tokens + '</span>' +
      '<span class="dgen-ctx-actions">' +
      '<button type="button" data-stack-up="' + idx + '" title="Move up">↑</button>' +
      '<button type="button" data-stack-down="' + idx + '" title="Move down">↓</button>' +
      '<button type="button" data-stack-toggle="' + idx + '" title="Include/exclude">' + (item.include ? '☑' : '☐') + '</button>' +
      '<button type="button" data-stack-preview="' + idx + '" title="Preview">👁</button>' +
      '<button type="button" data-stack-remove="' + idx + '" title="Remove">✕</button>' +
      '</span></div>'
    ).join('') || '<p class="muted">Search and add context blocks. They are sent to the LLM in this order.</p>';
    renderContextResults();
  }

  function renderContextTemplateOptions() {
    $('[data-dgen-load-context-template]').innerHTML = '<option value="">Load Context Template…</option>' +
      state.contextTemplates.map((t) => '<option value="' + t.id + '">' + esc(t.name) + '</option>').join('');
  }

  function renderExchangeTargets() {
    const holder = $('[data-dgen-exchange-targets]');
    if (!holder) return;
    const count = Math.max(1, Math.min(10, Number($('[data-dgen-multi-count]').value || 1)));
    for (const value of Array.from(state.exchangeTargets)) {
      if (Number(value) > count) state.exchangeTargets.delete(value);
    }
    if (!state.exchangeTargets.size) state.exchangeTargets.add('1');
    holder.innerHTML = Array.from({ length: count }, (_, i) => {
      const value = String(i + 1);
      return '<label class="dgen-check dgen-exchange-target"><input type="checkbox" data-dgen-exchange-target="' + value + '"' + (state.exchangeTargets.has(value) ? ' checked' : '') + '> Exchange ' + value + '</label>';
    }).join('');
  }

  function exchangeCount() {
    if ($('[data-dgen-mode]').value !== 'multi_exchange') return 1;
    return Math.max(1, Math.min(10, Number($('[data-dgen-multi-count]').value || 1)));
  }

  function sourcePlanText() {
    return $('[data-dgen-adapted-plan]').value.trim() || $('[data-dgen-raw-plan]').value.trim();
  }

  function splitExchangePlans(text, count) {
    const clean = String(text || '').trim();
    const out = Array.from({ length: count }, () => '');
    if (!clean) return out;
    const labeledParts = clean.split(/\n(?=Exchange\s+\d+\s*:)/i).map((part) => part.trim()).filter(Boolean);
    const parts = labeledParts.length > 1 ? labeledParts : clean.split(/\n\s*\n+/).map((part) => part.trim()).filter(Boolean);
    if (parts.length > 1) {
      parts.slice(0, count).forEach((part, index) => { out[index] = part.replace(/^Exchange\s+\d+\s*:\s*/i, '').trim(); });
      return out;
    }
    out[0] = clean.replace(/^Exchange\s+\d+\s*:\s*/i, '').trim();
    return out;
  }

  function renderExchangePlanStack(forceFromSource) {
    const holder = $('[data-dgen-exchange-plan-stack]');
    if (!holder) return;
    const count = exchangeCount();
    const shouldUseSource = forceFromSource || !state.exchangePlanEdited || !state.exchangePlanDrafts.length;
    const next = shouldUseSource ? splitExchangePlans(sourcePlanText(), count) : state.exchangePlanDrafts.slice(0, count);
    while (next.length < count) next.push('');
    state.exchangePlanDrafts = next;
    holder.innerHTML = next.map((plan, index) =>
      '<label class="dgen-exchange-plan-box">Exchange ' + (index + 1) +
      '<textarea rows="4" data-dgen-exchange-plan="' + index + '" placeholder="Write or adjust this exchange plan.">' + esc(plan) + '</textarea></label>'
    ).join('<div class="dgen-exchange-plan-spacer" aria-hidden="true"></div>');
  }

  function exchangePlanStackText() {
    return state.exchangePlanDrafts
      .map((plan, index) => [index + 1, String(plan || '').trim()])
      .filter((entry) => entry[1] !== '')
      .map(([index, plan]) => 'Exchange ' + index + ':\n' + plan)
      .join('\n\n');
  }

  function renderGenerationStack() {
    const holder = $('[data-dgen-generation-stack]');
    if (!holder) return;
    const options = [
      ['exchange_plan', 'Exchange plan'],
      ['recipe', 'Recipe'],
      ['current_lines', 'Current lines'],
      ['locked_lines', 'Locked lines only'],
      ['context_stack', 'Context stack'],
    ];
    holder.innerHTML = options.map(([value, label]) =>
      '<label class="dgen-check dgen-stack-choice"><input type="checkbox" data-dgen-stack-choice="' + value + '"' + (state.generationStack.has(value) ? ' checked' : '') + '> ' + label + '</label>'
    ).join('');
  }

  // ---------- Prompt templates ----------
  function generationTemplateType() {
    return $('[data-dgen-mode]').value === 'multi_exchange' ? 'multi_exchange' : 'single_exchange';
  }

  function renderPromptTemplateOptions() {
    const type = generationTemplateType();
    const list = state.promptTemplates.filter((t) => t.type === type);
    $('[data-dgen-prompt-template]').innerHTML = list.map((t) =>
      '<option value="' + t.id + '"' + (Number(t.is_current) ? ' selected' : '') + '>' + esc(t.name) + (Number(t.is_current) ? ' ★' : '') + '</option>'
    ).join('') || '<option value="">(none for ' + esc(type) + ')</option>';
  }

  function renderPmSelect() {
    $('[data-dgen-pm-select]').innerHTML = '<option value="0">(new template)</option>' +
      state.promptTemplates.map((t) => '<option value="' + t.id + '"' + (t.id == state.pmId ? ' selected' : '') + '>[' + esc(t.type) + '] ' + esc(t.name) + '</option>').join('');
    const t = state.promptTemplates.find((x) => x.id == state.pmId);
    $('[data-dgen-pm-name]').value = t ? t.name : '';
    $('[data-dgen-pm-type]').value = t ? t.type : 'single_exchange';
    $('[data-dgen-pm-body]').value = t ? t.body : '';
    $('[data-dgen-pm-current]').checked = t ? !!Number(t.is_current) : false;
  }

  // ---------- Lines ----------
  const STATUS_LABELS = { generated: 'GENERATED', edited: 'EDITED', locked: 'LOCKED', accepted: 'ACCEPTED' };

  function lineSnapshot(line, label) {
    return {
      label,
      speaker_slot: line.speaker_slot || 'A',
      speaker: line.speaker || '',
      beat: line.beat || '',
      text: line.text || '',
      action: line.action || '',
    };
  }

  function ensureLineVersions(line) {
    if (!Array.isArray(line.versions) || !line.versions.length) {
      line.versions = [lineSnapshot(line, 'Original')];
      line.activeVersion = 0;
    }
  }

  function sameVersion(a, b) {
    return ['speaker_slot', 'speaker', 'beat', 'text', 'action'].every((key) => String(a[key] || '') === String(b[key] || ''));
  }

  function normalizedLineText(line) {
    return String(line && line.text ? line.text : '').trim().replace(/\s+/g, ' ').toLowerCase();
  }

  function addLineVersion(line, nextLine) {
    ensureLineVersions(line);
    const next = lineSnapshot(nextLine, 'Version ' + (line.versions.length + 1));
    const existingIndex = line.versions.findIndex((version) => sameVersion(version, next));
    const versionIndex = existingIndex >= 0 ? existingIndex : line.versions.push(next) - 1;
    Object.assign(line, next, { activeVersion: versionIndex, status: 'edited' });
  }

  function applyLineVersion(idx, versionIndex) {
    const line = state.lines[idx];
    if (!line || !Array.isArray(line.versions) || !line.versions[versionIndex]) return;
    Object.assign(line, line.versions[versionIndex], { activeVersion: versionIndex, status: 'edited' });
    renderLines();
  }

  function renderLines() {
    $('[data-dgen-line-count]').textContent = state.lines.length ? '(' + state.lines.length + ' lines)' : '';
    $('[data-dgen-lines]').innerHTML = state.lines.map((line, idx) => {
      const color = SLOT_COLORS[line.speaker_slot] || '#8a8d99';
      const selected = state.selectedLine === idx;
      const editing = state.editingLine === idx;
      const status = line.locked ? 'locked' : (line.status || 'generated');
      let body;
      if (editing) {
        body = '<textarea class="dgen-edit-textarea" data-line-edit-text>' + esc(line.text) + '</textarea>' +
          '<input class="dgen-edit-action" data-line-edit-action placeholder="Stage direction (optional)" value="' + esc(line.action || '') + '">' +
          '<div class="dgen-edit-buttons"><button type="button" class="dgen-save-btn" data-line-save="' + idx + '">✓ Save</button>' +
          '<button type="button" class="dgen-cancel-btn" data-line-cancel>✕ Cancel</button></div>';
      } else {
        const meta = (line.beat || line.action) ? '<div class="dgen-line-meta">' +
          (line.beat ? '<span class="dgen-beat-label">' + esc(line.beat) + '</span>' : '') +
          (line.action ? '<span class="dgen-stage-dir">Stage: ' + esc(line.action) + '</span>' : '') +
          '</div>' : '';
        const versions = selected && Array.isArray(line.versions) && line.versions.length > 1 ? '<div class="dgen-line-versions"><span>Versions</span>' +
          line.versions.map((version, versionIndex) => '<button type="button" class="' + (Number(line.activeVersion || 0) === versionIndex ? 'is-active' : '') + '" data-line-version="' + idx + '" data-line-version-index="' + versionIndex + '">' + esc(version.label || ('Version ' + (versionIndex + 1))) + '</button>').join('') +
          '</div>' : '';
        body = meta +
          '<p class="dgen-dialog-text' + (selected ? ' selected' : '') + '" data-line-select="' + idx + '">' + esc(line.text) + '</p>' +
          (selected ? '<div class="dgen-menu-buttons">' +
            '<button type="button" class="dgen-menu-btn edit" data-line-menu="edit" title="Edit">✎</button>' +
            '<button type="button" class="dgen-menu-btn lock" data-line-menu="lock" title="Lock/unlock">' + (line.locked ? '🔓' : '🔒') + '</button>' +
            '<button type="button" class="dgen-menu-btn regen" data-line-menu="regen" title="Regenerate line">↻</button>' +
            '<button type="button" class="dgen-menu-btn move" data-line-menu="up" title="Move up">↑</button>' +
            '<button type="button" class="dgen-menu-btn move" data-line-menu="down" title="Move down">↓</button>' +
            '<button type="button" class="dgen-menu-btn delete" data-line-menu="delete" title="Delete">🗑</button>' +
            '</div>' + versions : '');
      }
      return '<div class="dgen-script-line" data-line-index="' + idx + '">' +
        '<div class="dgen-line-head"><span class="dgen-slot-badge" style="background:' + color + '">' + esc(line.speaker_slot) + '</span>' +
        '<span class="dgen-character-name" style="color:' + color + '">' + esc(line.speaker || '?') + '</span>' +
        (Array.isArray(line.versions) && line.versions.length > 1 ? '<span class="dgen-version-badge">v' + line.versions.length + '</span>' : '') +
        '<span class="dgen-line-status ' + status + '">' + (STATUS_LABELS[status] || status.toUpperCase()) + '</span></div>' +
        body + '</div>';
    }).join('') || '<p class="muted">No dialogue yet. Configure the sections above and click Generate Dialogue.</p>';
  }

  function currentLinesForPayload() {
    if (state.generationStack.has('current_lines')) return state.lines;
    if (state.generationStack.has('locked_lines')) return state.lines.filter((line) => line.locked);
    return [];
  }

  // ---------- Generation payload ----------
  function basePayload() {
    const includeExchangePlan = state.generationStack.has('exchange_plan');
    const includeRecipe = state.generationStack.has('recipe');
    const includeContext = state.generationStack.has('context_stack');
    const stackedPlan = exchangePlanStackText();
    const recipeStackRaw = recipePlanText();
    const recipeStackAdapted = recipeAdaptedPlanText();
    const activeRecipeIds = state.recipeStack.length ? state.recipeStack.map(recipeEntryId) : [$('[data-dgen-recipe]').value].filter(Boolean);
    const primaryRecipeId = activeRecipeIds.find((id) => /^\d+$/.test(String(id))) || 0;
    return {
      scene_id: Number($('[data-dgen-scene]').value || 0),
      recipe_id: includeRecipe ? Number(primaryRecipeId) : 0,
      prompt_template_id: Number($('[data-dgen-prompt-template]').value || 0),
      source_mode: $('[data-dgen-source-mode]').value,
      mode: $('[data-dgen-mode]').value,
      speakers: speakerPayload(),
      scene_context: sceneContextText(),
      context_stack: includeContext ? state.stack : [],
      recipe_text: includeRecipe ? recipeText() : '',
      raw_plan: includeExchangePlan ? (state.recipeStack.length ? recipeStackRaw : (stackedPlan || $('[data-dgen-raw-plan]').value)) : '',
      adapted_plan: includeExchangePlan ? (recipeStackAdapted || $('[data-dgen-adapted-plan]').value) : '',
      user_notes: $('[data-dgen-user-notes]').value,
      object_text: $('[data-dgen-object]') ? $('[data-dgen-object]').value : '',
      current_lines: currentLinesForPayload(),
      generation_stack: Array.from(state.generationStack),
      multi: {
        count: Number($('[data-dgen-multi-count]').value || 3),
        lines_per_exchange: Number($('[data-dgen-multi-lines]').value || 8),
        target_exchanges: Array.from(state.exchangeTargets).map(Number).sort((a, b) => a - b),
        escalate: $('[data-dgen-multi-escalate]').checked,
        keep_recipe: $('[data-dgen-multi-keep-recipe]').checked,
        allow_tactic_shift: $('[data-dgen-multi-tactic]').checked,
        continue_from_current: $('[data-dgen-multi-continue]').checked,
      },
    };
  }

  function validateSpeakers() {
    if (!state.speakers.A.name || !state.speakers.B.name) {
      setStatus('Speaker A and Speaker B are required.', 'bad');
      return false;
    }
    return true;
  }

  async function runGeneration(action, extra) {
    if (!validateSpeakers()) return;
    setStatus('Generating with local LLM… this can take a while.', 'busy');
    $('[data-dgen-generate]').disabled = true;
    try {
      const data = await api(action, Object.assign(basePayload(), extra || {}));
      const lines = Array.isArray(data.lines) ? data.lines : [];
      const warnings = Array.isArray(data.warnings) ? data.warnings : [];
      if (!lines.length) {
        throw new Error('The server returned no generated lines.');
      }
      state.lines = lines;
      state.generationId = data.generation_id;
      state.selectedLine = null;
      state.editingLine = null;
      renderLines();
      showRaw(data.raw);
      setStatus((data.title ? '"' + data.title + '" — ' : '') + 'Generated ' + lines.length + ' lines.' +
        (warnings.length ? ' ⚠ ' + warnings.join(' ') : '') +
        (data.notes ? ' Notes: ' + data.notes : ''), warnings.length ? 'warn' : 'ok');
      refreshHistory();
    } catch (e) {
      setStatus(e.message + (e.raw ? ' (raw response shown below — you can retry).' : ' You can retry after checking the model server.'), 'bad');
      showRaw(e.raw || '');
    } finally {
      $('[data-dgen-generate]').disabled = false;
    }
  }

  async function refreshHistory() {
    try {
      const data = await api('get_history');
      renderHistory(data.history);
    } catch (e) { /* non-fatal */ }
  }

  function renderHistory(history) {
    $('[data-dgen-history]').innerHTML = (history || []).map((h) =>
      '<button type="button" class="dgen-history-item" data-history-id="' + h.id + '">' +
      esc(h.created_at) + ' — ' + esc(h.mode) + ' <span class="dgen-line-status ' + esc(h.status) + '">' + esc(h.status) + '</span></button>'
    ).join('') || '<p class="muted">No generations yet.</p>';
  }

  // ---------- Events ----------
  function bind() {
    $('[data-dgen-test-connection]').addEventListener('click', testConnection);
    $('[data-dgen-model-quick]').addEventListener('change', (e) => { if (e.target.value) $('[data-dgen-llm-model]').value = e.target.value; });
    $('[data-dgen-open-llm]').addEventListener('click', () => { $('[data-dgen-llm-modal]').hidden = false; });
    $('[data-dgen-close-llm]').addEventListener('click', () => { $('[data-dgen-llm-modal]').hidden = true; });
    $('[data-dgen-llm-modal]').addEventListener('click', (e) => { if (e.target === e.currentTarget) e.currentTarget.hidden = true; });
    $('[data-dgen-save-settings]').addEventListener('click', async () => {
      try { await api('save_settings'); setStatus('LLM settings saved.', 'ok'); } catch (e) { setStatus(e.message, 'bad'); }
    });

    $('[data-dgen-scene]').addEventListener('change', () => {
      const s = selectedScene();
      $('[data-dgen-scene-preview]').textContent = s ? (s.summary || s.pressure || '') : '';
      $('[data-dgen-edit-scene]').href = s ? 'scene-setup.php?scene_id=' + encodeURIComponent(s.id) : 'scene-setup.php';
      loadSceneDialogue();
      renderContextResults();
    });

    $('[data-dgen-speakers]').addEventListener('change', (e) => {
      const name = e.target.closest('[data-speaker-name]');
      const role = e.target.closest('[data-speaker-role]');
      const include = e.target.closest('[data-speaker-include]');
      if (name) setSpeakerName(name.dataset.speakerName, name.value);
      if (role) state.speakers[role.dataset.speakerRole].role = role.value;
      if (include) state.speakers[include.dataset.speakerInclude].include = include.checked;
      renderSpeakers();
    });
    $('[data-dgen-speakers]').addEventListener('click', (e) => {
      const btn = e.target.closest('[data-speaker-voice]');
      if (!btn) return;
      openVoiceNotes(btn.dataset.speakerVoice);
    });

    $('[data-dgen-recipe]').addEventListener('change', () => {
      renderRecipePreview();
      fillPlanFromRecipe(false);
    });
    $('[data-dgen-add-recipe]').addEventListener('click', () => {
      const r = selectedRecipe();
      if (!r) { setStatus('Select a recipe before adding it to the stack.', 'bad'); return; }
      state.recipeStack.push({ id: String(r.id), rawPlan: recipePlanFrom(r), adaptedPlan: '', guidance: '', open: true });
      renderRecipeStack();
      syncPlanFieldsFromRecipeStack(true);
      setStatus('Added "' + r.title + '" to the recipe stack.', 'ok');
    });
    $('[data-dgen-recipe-stack]').addEventListener('click', (e) => {
      const preview = e.target.closest('[data-dgen-recipe-preview-stack]');
      const adapt = e.target.closest('[data-dgen-recipe-adapt]');
      const save = e.target.closest('[data-dgen-recipe-save-plan]');
      const up = e.target.closest('[data-dgen-recipe-up]');
      const down = e.target.closest('[data-dgen-recipe-down]');
      const remove = e.target.closest('[data-dgen-recipe-remove]');
      if (preview || adapt || save || up || down || remove) e.preventDefault();
      if (preview) {
        const r = recipeFromEntry(state.recipeStack[Number(preview.dataset.dgenRecipePreviewStack)]);
        if (r) modal(r.title, recipeTextFrom(r));
        return;
      }
      if (adapt) {
        const i = Number(adapt.dataset.dgenRecipeAdapt);
        const entry = normalizeRecipeEntry(state.recipeStack[i]);
        const r = recipeFromEntry(entry);
        if (!r) return;
        if (!validateSpeakers()) return;
        const rawPlan = String(entry.rawPlan || '').trim();
        if (!rawPlan) { setStatus('Write an exchange plan before adapting it.', 'bad'); return; }
        setStatus('Adapting "' + r.title + '"…', 'busy');
        api('adapt_plan', Object.assign(basePayload(), {
          recipe_id: /^\d+$/.test(String(entry.id)) ? Number(entry.id) : 0,
          recipe_text: recipeTextFrom(r),
          raw_plan: rawPlan + (entry.guidance ? '\n\nLLM guidance for this exchange:\n' + entry.guidance : ''),
          adapted_plan: '',
          user_notes: [$('[data-dgen-user-notes]').value, entry.guidance ? 'Exchange-specific guidance: ' + entry.guidance : ''].filter(Boolean).join('\n\n'),
        })).then((data) => {
          state.recipeStack[i] = Object.assign(entry, { adaptedPlan: data.adapted_plan, open: true });
          renderRecipeStack();
          syncPlanFieldsFromRecipeStack(true);
          setStatus('Adapted "' + r.title + '".', 'ok');
        }).catch((err) => {
          setStatus(err.message, 'bad');
          if (err.raw) showRaw(err.raw);
        });
        return;
      }
      if (save) {
        const i = Number(save.dataset.dgenRecipeSavePlan);
        const entry = normalizeRecipeEntry(state.recipeStack[i]);
        const r = recipeFromEntry(entry);
        if (!r) return;
        const plan = String(entry.adaptedPlan || entry.rawPlan || '').trim();
        if (!plan) { setStatus('There is no exchange plan to save.', 'bad'); return; }
        const title = prompt('New exchange recipe title:', r.title + ' variant');
        if (!title) return;
        api('save_plan_as_recipe', {
          title,
          plan,
          use_for: $('[data-dgen-user-notes]').value.trim(),
          object_text: $('[data-dgen-object]') ? $('[data-dgen-object]').value.trim() : '',
        }).then((data) => {
          refreshRecipeList(data);
          renderRecipeOptions();
          renderRecipeStack();
          setStatus('Saved "' + title + '" as a new exchange recipe.', 'ok');
        }).catch((err) => setStatus(err.message, 'bad'));
        return;
      }
      if (up) {
        const i = Number(up.dataset.dgenRecipeUp);
        if (i > 0) [state.recipeStack[i - 1], state.recipeStack[i]] = [state.recipeStack[i], state.recipeStack[i - 1]];
      } else if (down) {
        const i = Number(down.dataset.dgenRecipeDown);
        if (i < state.recipeStack.length - 1) [state.recipeStack[i + 1], state.recipeStack[i]] = [state.recipeStack[i], state.recipeStack[i + 1]];
      } else if (remove) {
        state.recipeStack.splice(Number(remove.dataset.dgenRecipeRemove), 1);
      } else {
        return;
      }
      renderRecipeStack();
      syncPlanFieldsFromRecipeStack(true);
    });
    $('[data-dgen-recipe-stack]').addEventListener('input', (e) => {
      const raw = e.target.closest('[data-dgen-recipe-raw]');
      const adapted = e.target.closest('[data-dgen-recipe-adapted]');
      const guidance = e.target.closest('[data-dgen-recipe-guidance]');
      if (!raw && !adapted && !guidance) return;
      const index = Number((raw || adapted || guidance).dataset.dgenRecipeRaw || (raw || adapted || guidance).dataset.dgenRecipeAdapted || (raw || adapted || guidance).dataset.dgenRecipeGuidance);
      state.recipeStack[index] = normalizeRecipeEntry(state.recipeStack[index]);
      if (raw) state.recipeStack[index].rawPlan = raw.value;
      if (adapted) state.recipeStack[index].adaptedPlan = adapted.value;
      if (guidance) state.recipeStack[index].guidance = guidance.value;
      syncPlanFieldsFromRecipeStack(true);
    });
    $('[data-dgen-recipe-stack]').addEventListener('toggle', (e) => {
      const card = e.target.closest('[data-dgen-recipe-card]');
      if (!card) return;
      const index = Number(card.dataset.dgenRecipeCard);
      state.recipeStack[index] = normalizeRecipeEntry(state.recipeStack[index]);
      state.recipeStack[index].open = card.open;
    }, true);
    $('[data-dgen-edit-scene]').addEventListener('click', (e) => {
      const s = selectedScene();
      e.currentTarget.href = s ? 'scene-setup.php?scene_id=' + encodeURIComponent(s.id) : 'scene-setup.php';
    });
    $('[data-dgen-recipe-to-plan]').addEventListener('click', () => {
      if (fillPlanFromRecipe(true)) {
        setStatus('Recipe stack copied into the exchange plan. Edit it before generation if needed.', 'ok');
      } else {
        setStatus('Select or stack a recipe with beats or summary first.', 'bad');
      }
    });

    // Context builder
    $('[data-dgen-context-search]').addEventListener('input', renderContextResults);
    $('[data-dgen-context-type-filter]').addEventListener('change', renderContextResults);
    $('[data-dgen-context-current-scene]').addEventListener('change', (e) => {
      state.contextCurrentSceneOnly = !!e.target.checked;
      renderContextResults();
    });
    $('[data-dgen-context-results]').addEventListener('click', (e) => {
      const add = e.target.closest('[data-ctx-add]');
      const preview = e.target.closest('[data-ctx-preview]');
      const id = (add || preview || {}).dataset ? (add || preview).dataset.ctxAdd || (add || preview).dataset.ctxPreview : null;
      if (!id) return;
      const block = BOOT.contextBlocks.find((b) => b.id === id);
      if (!block) return;
      if (add) { state.stack.push(Object.assign({}, block, { include: true })); renderStack(); }
      else modal(block.title, block.text);
    });
    $('[data-dgen-context-stack]').addEventListener('click', (e) => {
      const btn = e.target.closest('button'); if (!btn) return;
      const d = btn.dataset;
      if (d.stackUp !== undefined) { const i = +d.stackUp; if (i > 0) { [state.stack[i - 1], state.stack[i]] = [state.stack[i], state.stack[i - 1]]; } }
      else if (d.stackDown !== undefined) { const i = +d.stackDown; if (i < state.stack.length - 1) { [state.stack[i + 1], state.stack[i]] = [state.stack[i], state.stack[i + 1]]; } }
      else if (d.stackToggle !== undefined) { state.stack[+d.stackToggle].include = !state.stack[+d.stackToggle].include; }
      else if (d.stackPreview !== undefined) { const it = state.stack[+d.stackPreview]; modal(it.title, it.text); return; }
      else if (d.stackRemove !== undefined) { state.stack.splice(+d.stackRemove, 1); }
      renderStack();
    });
    $('[data-dgen-clear-stack]').addEventListener('click', () => { state.stack = []; renderStack(); });
    $('[data-dgen-preview-context]').addEventListener('click', () => {
      modal('Full Context Preview', state.stack.filter((i) => i.include).map((i) => '[' + i.type + '] ' + i.title + '\n' + i.text).join('\n\n') || '(stack is empty)');
    });
    $('[data-dgen-save-context-template]').addEventListener('click', async () => {
      const name = prompt('Context template name:');
      if (!name) return;
      try {
        const data = await api('save_context_template', { name, description: '', config: state.stack });
        state.contextTemplates = data.templates; renderContextTemplateOptions();
        setStatus('Context template saved.', 'ok');
      } catch (e) { setStatus(e.message, 'bad'); }
    });
    $('[data-dgen-load-context-template]').addEventListener('change', (e) => {
      const t = state.contextTemplates.find((x) => String(x.id) === e.target.value);
      if (!t) return;
      try {
        const config = JSON.parse(t.config_json || '[]');
        state.stack = Array.isArray(config) ? config : [];
        renderStack();
        setStatus('Loaded context template "' + t.name + '" — still editable.', 'ok');
      } catch (err) { setStatus('Context template config is invalid JSON.', 'bad'); }
      e.target.value = '';
    });

    // Exchange plan
    $('[data-dgen-adapt-plan]').addEventListener('click', async () => {
      if (!validateSpeakers()) return;
      syncPlanFieldsFromRecipeStack(true);
      if (!$('[data-dgen-raw-plan]').value.trim()) { setStatus('Write a raw exchange plan first.', 'bad'); return; }
      setStatus('Adapting plan with local LLM…', 'busy');
      try {
        const data = await api('adapt_plan', basePayload());
        $('[data-dgen-adapted-plan]').value = data.adapted_plan;
        applyAdaptedTextToRecipeStack(data.adapted_plan);
        renderRecipeStack();
        state.exchangePlanEdited = false;
        renderExchangePlanStack(true);
        setStatus('Plan adapted. It stays editable; generation will use the adapted plan.', 'ok');
      } catch (e) { setStatus(e.message, 'bad'); if (e.raw) showRaw(e.raw); }
    });
    $('[data-dgen-save-plan-recipe]').addEventListener('click', async () => {
      const plan = $('[data-dgen-adapted-plan]').value.trim() || $('[data-dgen-raw-plan]').value.trim();
      if (!plan) { setStatus('There is no plan to save.', 'bad'); return; }
      const title = prompt('Recipe title:');
      if (!title) return;
      try {
        const data = await api('save_plan_as_recipe', {
          title,
          plan,
          use_for: $('[data-dgen-user-notes]').value.trim(),
          object_text: $('[data-dgen-object]') ? $('[data-dgen-object]').value.trim() : '',
        });
        refreshRecipeList(data);
        renderRecipeOptions();
        renderRecipeStack();
        setStatus('Plan saved as recipe "' + title + '".', 'ok');
      } catch (e) { setStatus(e.message, 'bad'); }
    });
    $('[data-dgen-clear-plan]').addEventListener('click', () => {
      if (confirm('Clear both the raw and adapted plans?')) {
        $('[data-dgen-raw-plan]').value = ''; $('[data-dgen-adapted-plan]').value = '';
        state.recipeStack = state.recipeStack.map((entry) => Object.assign(normalizeRecipeEntry(entry), { rawPlan: '', adaptedPlan: '' }));
        renderRecipeStack();
        state.exchangePlanDrafts = [];
        state.exchangePlanEdited = false;
        renderExchangePlanStack(true);
      }
    });
    $('[data-dgen-raw-plan]').addEventListener('input', () => {
      state.exchangePlanEdited = false;
      renderExchangePlanStack(true);
      syncRecipeEditorLink();
    });
    $('[data-dgen-adapted-plan]').addEventListener('input', () => {
      state.exchangePlanEdited = false;
      renderExchangePlanStack(true);
      syncRecipeEditorLink();
    });
    $('[data-dgen-user-notes]').addEventListener('input', syncRecipeEditorLink);
    $('[data-dgen-object]').addEventListener('input', syncRecipeEditorLink);
    $('[data-dgen-exchange-plan-stack]').addEventListener('input', (e) => {
      const plan = e.target.closest('[data-dgen-exchange-plan]');
      if (!plan) return;
      state.exchangePlanDrafts[Number(plan.dataset.dgenExchangePlan)] = plan.value;
      state.exchangePlanEdited = true;
    });

    // Mode
    $('[data-dgen-mode]').addEventListener('change', () => {
      $('[data-dgen-multi-settings]').hidden = $('[data-dgen-mode]').value !== 'multi_exchange';
      renderPromptTemplateOptions();
      renderExchangeTargets();
      renderExchangePlanStack(false);
    });
    $('[data-dgen-multi-count]').addEventListener('input', () => {
      renderExchangeTargets();
      renderExchangePlanStack(false);
    });
    $('[data-dgen-exchange-targets]').addEventListener('change', (e) => {
      const target = e.target.closest('[data-dgen-exchange-target]');
      if (!target) return;
      if (target.checked) state.exchangeTargets.add(target.dataset.dgenExchangeTarget);
      else state.exchangeTargets.delete(target.dataset.dgenExchangeTarget);
      if (!state.exchangeTargets.size) {
        state.exchangeTargets.add(target.dataset.dgenExchangeTarget);
        target.checked = true;
      }
    });
    $('[data-dgen-generation-stack]').addEventListener('change', (e) => {
      const choice = e.target.closest('[data-dgen-stack-choice]');
      if (!choice) return;
      if (choice.checked) state.generationStack.add(choice.dataset.dgenStackChoice);
      else state.generationStack.delete(choice.dataset.dgenStackChoice);
      if (!state.generationStack.size) {
        state.generationStack.add(choice.dataset.dgenStackChoice);
        choice.checked = true;
      }
    });

    // Generate / regenerate / accept
    $('[data-dgen-generate]').addEventListener('click', () => runGeneration('generate'));
    $('[data-dgen-regenerate-exchange]').addEventListener('click', () => {
      if (!state.lines.length) { setStatus('Nothing to regenerate yet.', 'bad'); return; }
      runGeneration('regenerate_exchange');
    });
    $('[data-dgen-accept-all]').addEventListener('click', async () => {
      if (!state.generationId || !state.lines.length) { setStatus('Generate dialogue before accepting.', 'bad'); return; }
      try {
        await api('accept_generation', { generation_id: state.generationId, lines: state.lines });
        state.lines = state.lines.map((l) => Object.assign({}, l, { status: 'accepted' }));
        renderLines();
        setStatus('Dialogue accepted and saved.', 'ok');
        refreshHistory();
      } catch (e) { setStatus(e.message, 'bad'); }
    });

    // Line cards
    $('[data-dgen-lines]').addEventListener('click', async (e) => {
      const version = e.target.closest('[data-line-version]');
      if (version) {
        applyLineVersion(+version.dataset.lineVersion, +version.dataset.lineVersionIndex);
        return;
      }
      const save = e.target.closest('[data-line-save]');
      if (save) {
        const idx = +save.dataset.lineSave;
        const card = save.closest('.dgen-script-line');
        state.lines[idx].text = $('[data-line-edit-text]', card).value;
        state.lines[idx].action = $('[data-line-edit-action]', card).value;
        state.lines[idx].status = 'edited';
        state.editingLine = null;
        renderLines();
        return;
      }
      if (e.target.closest('[data-line-cancel]')) { state.editingLine = null; renderLines(); return; }
      const menu = e.target.closest('[data-line-menu]');
      if (menu) {
        const idx = state.selectedLine;
        const action = menu.dataset.lineMenu;
        const line = state.lines[idx];
        if (action === 'edit') {
          if (line.locked) { setStatus('Unlock the line before editing.', 'bad'); return; }
          state.editingLine = idx;
        } else if (action === 'lock') {
          line.locked = !line.locked;
          line.status = line.locked ? 'locked' : 'edited';
        } else if (action === 'up' && idx > 0) {
          [state.lines[idx - 1], state.lines[idx]] = [state.lines[idx], state.lines[idx - 1]];
          state.selectedLine = idx - 1;
        } else if (action === 'down' && idx < state.lines.length - 1) {
          [state.lines[idx + 1], state.lines[idx]] = [state.lines[idx], state.lines[idx + 1]];
          state.selectedLine = idx + 1;
        } else if (action === 'delete') {
          if (line.locked && !confirm('This line is locked. Delete anyway?')) return;
          state.lines.splice(idx, 1);
          state.selectedLine = null;
        } else if (action === 'regen') {
          if (line.locked) { setStatus('Unlock the line before regenerating it.', 'bad'); return; }
          const marked = state.lines.map((l, i) => i === idx ? Object.assign({}, l, { text: '>>> REGENERATE THIS LINE <<< ' + l.text }) : l);
          setStatus('Regenerating line…', 'busy');
          try {
            const data = await api('regenerate_line', Object.assign(basePayload(), { current_lines: marked }));
            const lines = Array.isArray(data.lines) ? data.lines : [];
            const warnings = Array.isArray(data.warnings) ? data.warnings : [];
            if (!lines.length) {
              throw new Error('The server returned no regenerated lines.');
            }
            const replacement = lines[idx] ? Object.assign({}, lines[idx]) : null;
            if (!replacement || !replacement.text) {
              throw new Error('The server did not return a replacement for the selected line.');
            }
            replacement.text = String(replacement.text || '').replace(/^>>> REGENERATE THIS LINE <<<\s*/i, '');
            const replacementText = normalizedLineText(replacement);
            if (!replacementText || replacementText === normalizedLineText(line)) {
              throw new Error('The model returned the same line. Retry regeneration for a different version.');
            }
            const duplicateLine = state.lines.some((currentLine, lineIndex) => lineIndex !== idx && normalizedLineText(currentLine) === replacementText);
            if (duplicateLine) {
              throw new Error('The model copied another existing line. Retry regeneration for a unique version.');
            }
            addLineVersion(line, replacement);
            state.generationId = data.generation_id;
            state.selectedLine = idx;
            showRaw(data.raw);
            setStatus('Line regenerated as Version ' + ((line.activeVersion || 0) + 1) + '. Other lines were left unchanged.' + (warnings.length ? ' ⚠ ' + warnings.join(' ') : ''), warnings.length ? 'warn' : 'ok');
          } catch (err) { setStatus(err.message, 'bad'); if (err.raw) showRaw(err.raw); }
        }
        renderLines();
        return;
      }
      const select = e.target.closest('[data-line-select]');
      if (select) {
        const idx = +select.dataset.lineSelect;
        state.selectedLine = state.selectedLine === idx ? null : idx;
        state.editingLine = null;
        renderLines();
      }
    });

    // Prompt templates
    $('[data-dgen-manage-prompts]').addEventListener('click', () => {
      const panel = $('[data-dgen-prompt-manager]');
      panel.hidden = !panel.hidden;
      if (!panel.hidden) {
        renderPmSelect();
        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
    $('[data-dgen-preview-template]').addEventListener('click', () => {
      const t = state.promptTemplates.find((x) => x.id == $('[data-dgen-prompt-template]').value);
      modal(t ? t.name : 'Template', t ? t.body : '(no template selected)');
    });
    $('[data-dgen-pm-select]').addEventListener('change', (e) => { state.pmId = +e.target.value; renderPmSelect(); });
    $('[data-dgen-pm-new]').addEventListener('click', () => { state.pmId = 0; renderPmSelect(); });
    $('[data-dgen-pm-duplicate]').addEventListener('click', () => {
      const t = state.promptTemplates.find((x) => x.id == state.pmId);
      if (!t) return;
      state.pmId = 0;
      renderPmSelect();
      $('[data-dgen-pm-name]').value = t.name + ' (copy)';
      $('[data-dgen-pm-type]').value = t.type;
      $('[data-dgen-pm-body]').value = t.body;
    });
    $('[data-dgen-pm-save]').addEventListener('click', async () => {
      try {
        const data = await api('save_prompt_template', {
          id: state.pmId,
          name: $('[data-dgen-pm-name]').value,
          type: $('[data-dgen-pm-type]').value,
          body: $('[data-dgen-pm-body]').value,
          is_current: $('[data-dgen-pm-current]').checked,
        });
        state.promptTemplates = data.templates;
        state.pmId = data.id;
        renderPmSelect(); renderPromptTemplateOptions();
        setStatus('Prompt template saved.', 'ok');
      } catch (e) { setStatus(e.message, 'bad'); }
    });
    $('[data-dgen-pm-delete]').addEventListener('click', async () => {
      if (!state.pmId || !confirm('Delete this prompt template?')) return;
      try {
        const data = await api('delete_prompt_template', { id: state.pmId });
        state.promptTemplates = data.templates;
        state.pmId = 0;
        renderPmSelect(); renderPromptTemplateOptions();
      } catch (e) { setStatus(e.message, 'bad'); }
    });

    // History
    $('[data-dgen-history]').addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-history-id]');
      if (!btn) return;
      try {
        const data = await api('get_generation', { id: +btn.dataset.historyId });
        const g = data.generation;
        if (g.lines && g.lines.length) {
          state.lines = g.lines.map((l) => ({
            speaker_slot: l.speaker_slot, speaker: l.speaker, beat: l.beat || '', text: l.text,
            action: l.action || '', locked: !!Number(l.is_locked),
            status: Number(l.is_accepted) ? 'accepted' : (Number(l.is_locked) ? 'locked' : 'generated'),
          }));
          state.generationId = Number(g.id);
          renderLines();
        }
        showRaw(g.raw_response || '');
        setStatus('Loaded generation #' + g.id + ' (' + g.status + ').', 'ok');
      } catch (err) { setStatus(err.message, 'bad'); }
    });

    // Modal
    $('[data-dgen-modal]').addEventListener('click', (e) => {
      const saveVoice = e.target.closest('[data-dgen-save-voice-notes]');
      if (saveVoice) {
        const slot = saveVoice.dataset.dgenSaveVoiceNotes;
        const textarea = $('[data-dgen-voice-edit="' + slot + '"]');
        state.speakers[slot].voiceOverride = textarea ? textarea.value : '';
        $('[data-dgen-modal]').hidden = true;
        setStatus('Speaker ' + slot + ' voice context updated for this generation session.', 'ok');
        renderSpeakers();
        return;
      }
      const resetVoice = e.target.closest('[data-dgen-reset-voice-notes]');
      if (resetVoice) {
        const slot = resetVoice.dataset.dgenResetVoiceNotes;
        state.speakers[slot].voiceOverride = null;
        openVoiceNotes(slot);
      }
    });
    $('[data-dgen-modal-close]').addEventListener('click', () => { $('[data-dgen-modal]').hidden = true; });
    $('[data-dgen-modal]').addEventListener('click', (e) => { if (e.target === e.currentTarget) e.currentTarget.hidden = true; });
  }

  // ---------- Init ----------
  function init() {
    renderLlm();
    const initialModel = $('[data-dgen-llm-model]').value.trim();
    if (initialModel) $('[data-dgen-model-quick]').innerHTML = '<option selected>' + esc(initialModel) + '</option>';
    $('[data-dgen-scene]').innerHTML = '<option value="">(select scene)</option>' +
      BOOT.scenes.map((s) => '<option value="' + s.id + '">Act ' + (s.act || '?') + ' / ' + (s.scene_number || '?') + ' — ' + esc(s.title) + '</option>').join('');
    $('[data-dgen-edit-scene]').href = 'scene-setup.php';
    const types = Array.from(new Set(BOOT.contextBlocks.map((b) => b.type)));
    $('[data-dgen-context-type-filter]').innerHTML = '<option value="">All types</option>' + types.map((t) => '<option>' + esc(t) + '</option>').join('');
    renderSpeakers();
    renderRecipeOptions();
    syncRecipeEditorLink();
    renderRecipeStack();
    renderPromptTemplateOptions();
    renderContextTemplateOptions();
    renderExchangeTargets();
    renderExchangePlanStack(true);
    renderGenerationStack();
    renderStack();
    renderLines();
    renderHistory(BOOT.history);
    bind();
  }

  init();
})();
