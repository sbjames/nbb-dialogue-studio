(function () {
  'use strict';
  const BOOT = window.NBB_DGEN_DRAFTS;
  if (!BOOT) return;

  const $ = (selector, root) => (root || document).querySelector(selector);
  const $$ = (selector, root) => Array.from((root || document).querySelectorAll(selector));
  const esc = (value) => String(value == null ? '' : value).replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
  const root = $('[data-dw-root]');

  const SLOT_COLORS = { A: '#215c54', B: '#5fa8d3', C: '#c9a145', D: '#d67a73' };
  const SLOT_BG = { A: 'rgba(33,92,84,.15)', B: 'rgba(95,168,211,.15)', C: 'rgba(201,161,69,.12)', D: 'rgba(214,122,115,.12)' };
  const SLOT_BORDER = { A: 'rgba(33,92,84,.3)', B: 'rgba(95,168,211,.3)', C: 'rgba(201,161,69,.25)', D: 'rgba(214,122,115,.25)' };
  const SCENE_STORAGE_KEY = 'nbb.dialogueWriter.sceneId';
  const ICON = {
    pencil: '<svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17.25V21h3.75L17.81 9.94M3 17.25l13.06-13.06a1 1 0 011.414 0l2.12 2.12a1 1 0 010 1.414L6.5 20.75"></path></svg>',
    pencilSm: '<svg width="13" height="13" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17.25V21h3.75L17.81 9.94M3 17.25l13.06-13.06a1 1 0 011.414 0l2.12 2.12a1 1 0 010 1.414L6.5 20.75"></path></svg>',
    save: '<svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h9l3 3v9a1 1 0 01-1 1H4a1 1 0 01-1-1V5a1 1 0 011-1z"></path><path d="M6.5 4v4h6V4M6.5 12h7v4h-7z"></path></svg>',
    eye: '<svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 10S4.5 4 10 4s8.5 6 8.5 6-3 6-8.5 6-8.5-6-8.5-6z"></path><circle cx="10" cy="10" r="2.2"></circle></svg>',
    prev: '<svg width="12" height="12" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5l-5 5 5 5"></path></svg>',
    next: '<svg width="12" height="12" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 5l5 5-5 5"></path></svg>',
    insertAbove: '<svg width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M10 3v6M7 6l3-3 3 3"></path><line x1="3" y1="15" x2="17" y2="15"></line></svg>',
    insertBelow: '<svg width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="5" x2="17" y2="5"></line><path d="M10 17v-6M7 14l3 3 3-3"></path></svg>',
    moveUp: '<svg width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M10 15V5M5 9l5-5 5 5"></path></svg>',
    moveDown: '<svg width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M10 5v10M5 11l5 5 5-5"></path></svg>',
    lock: '<svg width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="9" width="10" height="7" rx="1.5"></rect><path d="M7 9V6a3 3 0 016 0v3"></path></svg>',
    cycle: '<svg width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M15 4.5A7 7 0 105 15.5"></path><path d="M15 2v4h-4"></path></svg>',
    spark: '<svg width="14" height="14" viewBox="0 0 20 20" fill="currentColor"><path d="M10 2l1.2 4.8L16 9l-4.8 1.2L10 15l-1.2-4.8L4 9l4.8-1.2L10 2z"></path></svg>',
    sparkSm: '<svg width="13" height="13" viewBox="0 0 20 20" fill="currentColor"><path d="M10 2l1.2 4.8L16 9l-4.8 1.2L10 15l-1.2-4.8L4 9l4.8-1.2L10 2z"></path></svg>',
    sparkGold: '<svg width="16" height="16" viewBox="0 0 20 20" fill="currentColor" stroke="none"><path d="M10 3l1.2 4.8L16 9l-4.8 1.2L10 15l-1.2-4.8L4 9l4.8-1.2L10 3z"></path></svg>',
    trash: '<svg width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 6h10M8 6V4.5a1 1 0 011-1h2a1 1 0 011 1V6M6.5 6l.6 9a1 1 0 001 .9h3.8a1 1 0 001-.9l.6-9"></path></svg>',
    dots: '<svg width="16" height="16" viewBox="0 0 20 20" fill="currentColor" stroke="none"><circle cx="5" cy="10" r="1.3"></circle><circle cx="10" cy="10" r="1.3"></circle><circle cx="15" cy="10" r="1.3"></circle></svg>',
  };

  const state = {
    sceneId: 0,
    activeSceneId: Number(BOOT.activeSceneId || 0),
    drafts: [],
    stack: [],
    bundles: new Map(),
    ui: { viewOpen: false, scenePickerOpen: false, sceneEditorOpen: false, sceneEditorTab: 'basics', showLocks: true, showHeadings: true, showAddLine: true, hideDialog: false },
    sceneEditDraft: null,
    exUi: new Map(),
    savedFlash: false,
    aiPending: null,
    generalized: null,
    timers: new Map(),
    pendingRender: false,
  };

  function exUi(id) {
    if (!state.exUi.has(id)) state.exUi.set(id, { cardOpen: false, setupOpen: false, fieldsOpen: false, beatsOpen: true, toolbarOpen: false, viewOpen: false, showDialog: true, showStructural: true, showAdapted: true, selectedBeatKey: '', expandedKey: '', moreKey: '', extraSlots: [], saveFlash: false });
    return state.exUi.get(id);
  }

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

  let toastTimer = 0;
  function status(message, kind) {
    const toast = $('[data-dw-toast]');
    clearTimeout(toastTimer);
    if (!message) { toast.hidden = true; return; }
    toast.textContent = message;
    toast.className = `dw-toast${kind ? ` ${kind}` : ''}`;
    toast.hidden = false;
    toastTimer = window.setTimeout(() => { toast.hidden = true; }, kind === 'bad' ? 6000 : 3200);
  }

  const scene = () => BOOT.scenes.find((item) => Number(item.id) === state.sceneId) || null;
  const characterByName = (name) => BOOT.characters.find((item) => item.name === name) || null;
  const activeBeats = (bundle) => (bundle?.beats || []).filter((beat) => Number(beat.is_active) === 1).sort((a, b) => Number(a.beat_order) - Number(b.beat_order));
  const lineByBeatKey = (bundle, beatKey) => (bundle?.lines || []).find((line) => line.beat_key === beatKey) || null;
  const normalizedSlot = (value) => { const slot = String(value || '').trim().toUpperCase(); return ['A', 'B', 'C', 'D'].includes(slot) ? slot : ''; };
  const normalizedName = (value) => String(value || '').trim().toLowerCase();
  const clipped = (value, limit) => { const text = String(value || '').trim(); return text.length > limit ? `${text.slice(0, limit)} [truncated]` : text; };

  function speakerMapOf(bundle) { return bundle?.draft?.speaker_map || {}; }
  function speakerSlotForName(bundle, name) {
    const directSlot = normalizedSlot(name);
    if (directSlot) return directSlot;
    const wanted = normalizedName(name);
    if (!wanted) return '';
    const match = Object.entries(speakerMapOf(bundle)).find(([_slot, speaker]) => normalizedName(speaker?.name) === wanted);
    return match ? normalizedSlot(match[0]) : '';
  }
  function dialogueSpeakerSlot(bundle, beatKey) {
    const line = lineByBeatKey(bundle, beatKey);
    return normalizedSlot(line?.speaker_slot) || speakerSlotForName(bundle, line?.speaker);
  }
  function visibleSlots(bundle, ui) {
    const named = ['A', 'B', 'C', 'D'].filter((slot) => speakerMapOf(bundle)[slot]?.name);
    const set = new Set(named.concat(ui.extraSlots));
    for (const slot of ['A', 'B']) { if (set.size >= 2) break; set.add(slot); }
    return ['A', 'B', 'C', 'D'].filter((slot) => set.has(slot));
  }
  function speakerNameForSlot(bundle, slot) { return speakerMapOf(bundle)[slot]?.name || ''; }

  function inferSpeakerMapFromDialogue(bundle) {
    const speakers = { ...speakerMapOf(bundle) };
    const usedNames = new Set(Object.values(speakers).map((speaker) => normalizedName(speaker?.name)).filter(Boolean));
    (bundle?.lines || []).forEach((line) => {
      const slot = normalizedSlot(line.speaker_slot);
      const name = String(line.speaker || '').trim();
      if (!slot || !name || speakers[slot]?.name) return;
      speakers[slot] = { name, voice: characterByName(name)?.voice || '' };
      usedNames.add(normalizedName(name));
    });
    (bundle?.lines || []).forEach((line) => {
      const name = String(line.speaker || '').trim();
      if (!name || usedNames.has(normalizedName(name))) return;
      const nextSlot = ['A', 'B', 'C', 'D'].find((slot) => !speakers[slot]?.name);
      if (!nextSlot) return;
      speakers[nextSlot] = { name, voice: characterByName(name)?.voice || '' };
      usedNames.add(normalizedName(name));
    });
    return speakers;
  }
  const speakerMapsDiffer = (a, b) => ['A', 'B', 'C', 'D'].some((slot) => String(a?.[slot]?.name || '') !== String(b?.[slot]?.name || ''));
  const EXCHANGE_FIELD_DEFS = [
    { key: 'intent', label: 'Exchange intent', placeholder: 'What this exchange is trying to accomplish dramatically.' },
    { key: 'pressure', label: 'Local pressure', placeholder: 'The immediate trap, risk, or urgency inside this exchange.' },
    { key: 'entry_state', label: 'Character state before', placeholder: 'How the important characters enter this exchange.' },
    { key: 'exit_state', label: 'Character state after', placeholder: 'How the important characters leave this exchange.' },
    { key: 'stakes', label: 'Stakes / risk', placeholder: 'What becomes costly if the exchange fails.' },
    { key: 'outcome', label: 'Outcome / turn', placeholder: 'The decision, reversal, exposure, or shift produced by this exchange.' },
  ];

  function contextSnapshot(bundle) {
    if (!Array.isArray(bundle?.draft?.context_snapshot)) bundle.draft.context_snapshot = [];
    return bundle.draft.context_snapshot;
  }

  function exchangeFields(bundle) {
    const item = contextSnapshot(bundle).find((entry) => entry && (entry.type === 'exchange_fields' || entry.id === '__exchange_fields'));
    return item && item.fields && typeof item.fields === 'object' ? { ...item.fields } : {};
  }

  function exchangeFieldsText(fields) {
    return EXCHANGE_FIELD_DEFS.map((def) => {
      const value = String(fields?.[def.key] || '').trim();
      return value ? `${def.label}: ${value}` : '';
    }).filter(Boolean).join('\n');
  }

  function setExchangeField(bundle, key, value) {
    const context = contextSnapshot(bundle);
    const fields = exchangeFields(bundle);
    fields[key] = value;
    const filtered = context.filter((entry) => !(entry && (entry.type === 'exchange_fields' || entry.id === '__exchange_fields')));
    const text = exchangeFieldsText(fields);
    if (text) {
      filtered.push({
        id: '__exchange_fields',
        type: 'exchange_fields',
        title: 'Exchange fields',
        text,
        fields,
      });
    }
    bundle.draft.context_snapshot = filtered;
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

  function compactScene() {
    const current = scene() || {};
    return { id: Number(current.id || 0), title: current.title || '', summary: clipped(current.summary, 320), pressure: clipped(current.pressure, 220), emotional_core: clipped(current.emotional_core, 220) };
  }
  function compactRecipe(snapshot) {
    const recipe = snapshot || {};
    return { title: recipe.title || '', summary: clipped(recipe.summary || recipe.use_for, 280), required_pivot: clipped(recipe.required_pivot, 160), risk_notes: clipped(recipe.risk_notes, 160) };
  }
  function compactSpeakers(speakers) {
    const result = {};
    Object.entries(speakers || {}).forEach(([slot, speaker]) => {
      if (!speaker?.name) return;
      result[slot] = { name: speaker.name, voice: clipped(speaker.voice, 800) };
    });
    return result;
  }
  const compactContext = (items) => (items || []).slice(0, 6).map((item) => ({ id: item.id, type: item.type, title: item.title, text: clipped(item.text, 700) }));

  function defaultSpeakerMapFromScene() {
    const current = scene() || {};
    const haystack = [current.pressure, current.emotional_core, current.summary, current.title].join('\n').toLowerCase();
    const found = [];
    (BOOT.characters || []).forEach((character) => {
      const name = String(character.name || '').trim();
      if (!name || name.toLowerCase() === 'stage directions') return;
      const needle = name.toLowerCase();
      const index = haystack.indexOf(needle);
      if (index === -1) return;
      found.push({ index, character });
    });
    found.sort((a, b) => a.index - b.index || String(a.character.name).localeCompare(String(b.character.name)));
    const speakers = {};
    found.slice(0, 4).forEach((item, index) => {
      const slot = ['A', 'B', 'C', 'D'][index];
      speakers[slot] = { name: item.character.name, voice: item.character.voice || '' };
    });
    return speakers;
  }

  /* ---------- rendering ---------- */

  function orderedDrafts() {
    const stackIds = state.stack.map((item) => Number(item.draft_id));
    const rest = state.drafts.map((draft) => Number(draft.id)).filter((id) => !stackIds.includes(id));
    return stackIds.concat(rest).map((id) => state.drafts.find((draft) => Number(draft.id) === id)).filter(Boolean);
  }

  function sceneLabel(item) {
    return `Act ${item?.act || '?'} / ${item?.scene_number || '?'} — ${item?.title || 'Untitled scene'}`;
  }

  function sceneVersionLabel() {
    if (!state.sceneId) return 'Choose a scene first';
    const synced = state.drafts.filter((draft) => Number(draft.promoted_exchange_id || 0) > 0).length;
    const total = state.drafts.length;
    if (!total) return 'Current working version — no exchanges yet';
    return `Current working version — ${total} exchange${total === 1 ? '' : 's'}${synced ? `, ${synced} synced` : ''}`;
  }

  function sceneCharactersFor(sceneId) {
    return (BOOT.sceneCharacters?.[String(sceneId)] || BOOT.sceneCharacters?.[Number(sceneId)] || []).map((row) => ({
      character_id: Number(row.character_id || row.id || 0),
      name: row.name || '',
      role_label: row.role_label || '',
      scene_want: row.scene_want || '',
      tactic: row.tactic || '',
      leverage_notes: row.leverage_notes || '',
      risk_notes: row.risk_notes || '',
      current_state: row.current_state || row.scene_current_state || '',
    }));
  }

  function editableScene(current) {
    const item = current || {};
    const id = Number(item.id || 0);
    return {
      id,
      slug: item.slug || '',
      title: item.title || '',
      act_number: item.act_number ?? item.act ?? '',
      scene_number: item.scene_number ?? '',
      location: item.location || '',
      summary: item.summary || '',
      pressure: item.pressure || '',
      emotional_core: item.emotional_core || '',
      public_witnesses: item.public_witnesses || '',
      evidence_object: item.evidence_object || '',
      deadline: item.deadline || '',
      exit_state: item.exit_state || '',
      song_trigger: item.song_trigger || '',
      status: item.status || 'active',
      characters: sceneCharactersFor(id),
    };
  }

  function rememberScene(sceneId) {
    try {
      if (sceneId > 0) window.localStorage.setItem(SCENE_STORAGE_KEY, String(sceneId));
      else window.localStorage.removeItem(SCENE_STORAGE_KEY);
    } catch (_error) {}
  }

  async function chooseScene(sceneId) {
    state.sceneId = Number(sceneId || 0);
    state.exUi = new Map();
    state.ui.scenePickerOpen = false;
    state.ui.sceneEditorOpen = false;
    state.sceneEditDraft = null;
    rememberScene(state.sceneId);
    await refresh();
  }

  function renderSceneEditor(current) {
    const draft = state.sceneEditDraft || editableScene(current);
    const statusOptions = ['active', 'experimental', 'deprecated', 'locked'];
    const sceneFieldMeta = {
      title: ['note.content', 'Scene title'],
      location: ['note.content', 'Scene location'],
      summary: ['scene.summary', 'Scene summary'],
      pressure: ['scene.pressure', 'Scene pressure'],
      emotional_core: ['scene.emotional_core', 'Scene emotional core'],
      public_witnesses: ['scene.public_witnesses', 'Scene public witnesses'],
      evidence_object: ['note.content', 'Scene evidence object'],
      deadline: ['note.content', 'Scene deadline'],
      exit_state: ['scene.exit_state', 'Scene exit state'],
      song_trigger: ['scene.song_trigger', 'Scene song trigger'],
    };
    const characterFieldMeta = {
      role_label: ['note.content', 'Character role in this scene'],
      scene_want: ['character.want', 'Scene want'],
      tactic: ['note.content', 'Scene tactic'],
      leverage_notes: ['note.content', 'Scene leverage'],
      risk_notes: ['note.content', 'Scene risk'],
      current_state: ['character.state', 'Character current state'],
    };
    const sceneAiButton = (field, below) => {
      const meta = sceneFieldMeta[field];
      if (!meta) return '';
      const entity = meta[0].startsWith('scene.') ? ` data-ai-entity-id="${Number(draft.id)}"` : '';
      return `<button type="button" class="dw-scene-ai${below ? ' is-below' : ''}" data-ai-assist-trigger data-ai-field-key="${esc(meta[0])}" data-ai-field-label="${esc(meta[1])}"${entity} data-ai-parent-scene-id="${Number(draft.id)}" aria-label="AI Assist for ${esc(meta[1])}" title="AI Assist for ${esc(meta[1])}">${ICON.sparkSm}${below ? '<span>AI Assist</span>' : ''}</button>`;
    };
    const characterAiButton = (field, index, characterId, below) => {
      const meta = characterFieldMeta[field];
      if (!meta) return '';
      const entity = meta[0].startsWith('character.') && characterId > 0 ? ` data-ai-entity-id="${characterId}"` : '';
      return `<button type="button" class="dw-scene-ai${below ? ' is-below' : ''}" data-ai-assist-trigger data-ai-field-key="${esc(meta[0])}" data-ai-field-label="${esc(meta[1])}"${entity} data-ai-parent-scene-id="${Number(draft.id)}" aria-label="AI Assist for ${esc(meta[1])}" title="AI Assist for ${esc(meta[1])}">${ICON.sparkSm}${below ? '<span>AI Assist</span>' : ''}</button>`;
    };
    const clusterAttr = (field) => ['summary', 'pressure', 'emotional_core', 'public_witnesses', 'evidence_object', 'deadline', 'exit_state', 'song_trigger'].includes(field) ? ` data-ai-cluster-field="${field}"` : '';
    const renderTextField = (field, label, placeholder, wide) => `<label class="dw-scene-field${wide ? ' is-wide' : ''}">${esc(label)}<div class="dw-scene-field-row"><input data-scene-field="${field}"${clusterAttr(field)} value="${esc(draft[field])}" placeholder="${esc(placeholder || '')}">${sceneAiButton(field, false)}</div></label>`;
    const renderTextArea = (field, label, placeholder) => `<label class="dw-scene-field is-wide">${esc(label)}<textarea rows="2" data-scene-field="${field}"${clusterAttr(field)} placeholder="${esc(placeholder || '')}">${esc(draft[field])}</textarea>${sceneAiButton(field, true)}</label>`;
    const renderCharacterTextField = (index, character, field, label, placeholder) => `<label class="dw-scene-field">${esc(label)}<div class="dw-scene-field-row"><input data-scene-character-field="${field}" data-ai-cluster-field="${field}" data-char-index="${index}" value="${esc(character[field] || '')}" placeholder="${esc(placeholder || '')}">${characterAiButton(field, index, Number(character.character_id || 0), false)}</div></label>`;
    const renderCharacterTextArea = (index, character, field, label, placeholder) => `<label class="dw-scene-field is-wide">${esc(label)}<textarea rows="2" data-scene-character-field="${field}" data-ai-cluster-field="${field}" data-char-index="${index}" placeholder="${esc(placeholder || '')}">${esc(character[field] || '')}</textarea>${characterAiButton(field, index, Number(character.character_id || 0), true)}</label>`;
    const renderCharacterCard = (character, index) => `<section class="dw-scene-character-card" data-ai-cluster-scope="character-${index}">
      <div class="dw-scene-character-head">
        <select data-scene-character-field="character_id" data-char-index="${index}" aria-label="Character">
          <option value="">Choose character</option>
          ${BOOT.characters.map((item) => `<option value="${Number(item.id)}"${Number(item.id) === Number(character.character_id) ? ' selected' : ''}>${esc(item.name)}</option>`).join('')}
        </select>
        ${Number(character.character_id || 0) > 0 ? `<button type="button" class="dw-btn-teal" data-ai-cluster-open data-ai-cluster-key="character.setup" data-ai-cluster-entity-type="character" data-ai-cluster-entity-id="${Number(character.character_id)}" data-ai-cluster-parent-scene-id="${Number(draft.id)}">${ICON.sparkSm} Character Assist</button>` : ''}
        <button type="button" class="dw-btn-danger" data-a="remove-scene-character" data-char-index="${index}">Remove</button>
      </div>
      <div class="dw-scene-character-grid">
        ${renderCharacterTextField(index, character, 'role_label', 'Role', 'Antagonist, witness, pressure source...')}
        ${renderCharacterTextArea(index, character, 'scene_want', 'Scene want', 'What this character wants right now')}
        ${renderCharacterTextArea(index, character, 'tactic', 'Tactic', 'How they try to get it')}
        ${renderCharacterTextArea(index, character, 'leverage_notes', 'Leverage', 'What power, secret, object, or social pressure they use')}
        ${renderCharacterTextArea(index, character, 'risk_notes', 'Risk', 'What can go wrong for them')}
        ${renderCharacterTextArea(index, character, 'current_state', 'Current state', 'How they enter this scene emotionally or strategically')}
      </div>
    </section>`;
    const tab = state.ui.sceneEditorTab === 'pressure' ? 'pressure' : 'basics';
    return `<section class="dw-scene-editor" data-a-stop data-ai-cluster-scope="scene-${Number(draft.id)}">
      <div class="dw-scene-editor-head">
        <div>
          <p class="dw-eyebrow">Compact scene form</p>
          <p>Edit the scene setup fields you need while staying inside the dialogue writer.</p>
        </div>
        <button type="button" class="dw-tbtn" data-a="cancel-scene-editor">Collapse</button>
      </div>
      <div class="dw-scene-tabs" role="tablist" aria-label="Scene editor sections">
        <button type="button" class="dw-scene-tab${tab === 'basics' ? ' is-active' : ''}" data-a="scene-editor-tab" data-tab="basics">Basics</button>
        <button type="button" class="dw-scene-tab${tab === 'pressure' ? ' is-active' : ''}" data-a="scene-editor-tab" data-tab="pressure">Pressure + characters</button>
        ${tab === 'pressure' ? `<button type="button" class="dw-scene-tab ai-cluster-tab" data-ai-cluster-open data-ai-cluster-key="scene.setup" data-ai-cluster-entity-type="scene" data-ai-cluster-entity-id="${Number(draft.id)}" data-ai-cluster-parent-scene-id="${Number(draft.id)}">${ICON.sparkSm} Scene Assist</button>` : ''}
      </div>
      <div class="dw-scene-editor-grid">
        ${tab === 'basics' ? `
        ${renderTextField('title', 'Title', 'Scene title', true)}
        <label class="dw-scene-field">Act<input data-scene-field="act_number" type="number" value="${esc(draft.act_number)}"></label>
        <label class="dw-scene-field">Scene #<input data-scene-field="scene_number" type="number" step="0.1" value="${esc(draft.scene_number)}"></label>
        ${renderTextField('location', 'Location', 'Where this scene happens')}
        <label class="dw-scene-field">Status<select data-scene-field="status">${statusOptions.map((status) => `<option value="${status}"${draft.status === status ? ' selected' : ''}>${status}</option>`).join('')}</select></label>
        ${renderTextArea('summary', 'Summary', 'What happens in this scene?')}
        ` : `
        ${renderTextArea('summary', 'Scene purpose', 'What must become different because this scene exists?')}
        ${renderTextArea('pressure', 'Pressure', 'What pressure forces the scene forward?')}
        ${renderTextArea('emotional_core', 'Emotional core', 'What emotional turn matters most?')}
        ${renderTextField('public_witnesses', 'Public witnesses', '')}
        ${renderTextField('evidence_object', 'Evidence object', '')}
        ${renderTextField('deadline', 'Deadline', '')}
        ${renderTextField('exit_state', 'Exit state', '')}
        ${renderTextArea('song_trigger', 'Song trigger', '')}
        <div class="dw-scene-character-list">
          <div class="dw-scene-editor-head">
            <div>
              <p class="dw-eyebrow">Scene characters</p>
              <p>These are the per-scene character states used by AI Assist and scene setup.</p>
            </div>
            <button type="button" class="dw-btn-teal" data-a="add-scene-character">+ Add character</button>
          </div>
          ${(draft.characters || []).map(renderCharacterCard).join('') || '<p class="dw-empty">No scene characters yet. Add one to capture want, tactic, leverage, risk, and state.</p>'}
        </div>
        `}
      </div>
      <div class="dw-scene-editor-actions">
        <button type="button" class="dw-btn-solid" data-a="save-scene-meta">Save scene fields</button>
        <button type="button" class="dw-tbtn" data-a="cancel-scene-editor">Cancel</button>
        <a class="dw-tbtn" href="scene-setup.php?scene_id=${Number(draft.id)}">Full setup page</a>
      </div>
    </section>`;
  }

  function render(force) {
    const active = document.activeElement;
    if (!force && active && root.contains(active) && ['TEXTAREA', 'INPUT'].includes(active.tagName)) {
      state.pendingRender = true;
      return;
    }
    state.pendingRender = false;
    const ui = state.ui;
    const current = scene();
    const gap = (ui.showHeadings || ui.showLocks) ? '48px' : '6px';
    const allOn = ui.showLocks && ui.showHeadings && ui.showAddLine;
    root.innerHTML = `
      <div class="dw-head">
        <p class="dw-eyebrow">Now writing</p>
        <h1 class="dw-title"><span class="dw-title-row"><button type="button" class="dw-title-btn" data-a="toggle-scene-picker">${current ? esc(current.title) : 'Choose a scene'}</button>${current && Number(current.id) === Number(state.activeSceneId) ? '<span class="dw-active-badge">Active scene</span>' : ''}</span></h1>
        ${ui.scenePickerOpen ? `<select class="dw-title-picker" data-a="scene">
          <option value="">Choose scene</option>
          ${BOOT.scenes.map((item) => `<option value="${item.id}"${Number(item.id) === state.sceneId ? ' selected' : ''}>${esc(sceneLabel(item))}</option>`).join('')}
        </select>` : ''}
      </div>
      <div class="dw-bar">
        <select class="dw-version-select" data-a="scene-version" title="Scene versions">
          <option value="current">${esc(sceneVersionLabel())}</option>
        </select>
        <div class="dw-bar-actions">
          <button type="button" class="dw-pill${ui.sceneEditorOpen ? ' is-open' : ''}" data-a="toggle-scene-editor"${current ? '' : ' disabled'}>${ICON.pencil} Edit scene</button>
          <button type="button" class="dw-pill" data-a="set-active"${current ? '' : ' disabled'}>Set active</button>
          <button type="button" class="dw-pill" data-a="save-scene">${ICON.save} ${state.savedFlash ? 'Saved' : 'Save scene'}</button>
          <div class="dw-viewwrap">
            <button type="button" class="dw-pill${ui.viewOpen ? ' is-open' : ''}" data-a="toggle-view">${ICON.eye} View</button>
            ${ui.viewOpen ? `
              <div class="dw-scrim" data-a="close-view"></div>
              <div class="dw-viewpanel">
                <div class="dw-viewpanel-head">
                  <p>Show on page</p>
                  <button type="button" class="dw-linkbtn" data-a="toggle-all">${allOn ? 'Hide all' : 'Show all'}</button>
                </div>
                <label class="dw-check"><input type="checkbox" data-a="view-locks"${ui.showLocks ? ' checked' : ''}> Locked lines checkbox</label>
                <label class="dw-check"><input type="checkbox" data-a="view-headings"${ui.showHeadings ? ' checked' : ''}> Exchange heading</label>
                <label class="dw-check"><input type="checkbox" data-a="view-addline"${ui.showAddLine ? ' checked' : ''}> Add line button</label>
                <label class="dw-check dw-check-sep"><input type="checkbox" data-a="view-hidedialog"${ui.hideDialog ? ' checked' : ''}> Hide dialog sections</label>
              </div>` : ''}
          </div>
        </div>
      </div>
      ${current && ui.sceneEditorOpen ? renderSceneEditor(current) : ''}
      <div class="dw-exchanges" style="gap:${gap};">
        ${state.sceneId ? (orderedDrafts().map(renderExchange).join('') || '<p class="dw-empty">No exchanges yet. Add one below.</p>') : '<p class="dw-empty">Select a scene to begin.</p>'}
      </div>
      ${state.sceneId ? `<div class="dw-card-toolbar" style="justify-content:center;">
        <select class="dw-speaker-select" data-a="add-exchange-recipe" aria-label="Exchange recipe">
          <option value="">Blank exchange</option>
          ${BOOT.recipes.map((recipe) => `<option value="${esc(recipe.key)}">${esc(recipe.title)}</option>`).join('')}
        </select>
        <button type="button" class="dw-addex" data-a="add-exchange">+ Add exchange</button>
      </div>` : ''}
    `;
  }

  function renderExchange(draft) {
    const id = Number(draft.id);
    const ui = exUi(id);
    const bundle = state.bundles.get(id);
    const lines = bundle?.lines || [];
    const allLocked = lines.length > 0 && lines.every((line) => Number(line.is_locked));
    const headMargin = (state.ui.showHeadings || state.ui.showLocks) ? '22px' : '0px';
    return `<section class="dw-ex" data-ex="${id}">
      <div class="dw-ex-head" style="margin-bottom:${headMargin};">
        ${state.ui.showHeadings ? `<p data-a="toggle-card">${esc(draft.title)}</p>` : ''}
        ${state.ui.showLocks ? `<label class="dw-lockall" title="Lock all lines in this exchange"><input type="checkbox" data-a="lock-all"${allLocked ? ' checked' : ''}> Lock all</label>` : ''}
      </div>
      ${ui.cardOpen && bundle ? renderCard(draft, bundle, ui) : ''}
      ${!state.ui.hideDialog ? renderDialog(draft, bundle, ui) : ''}
    </section>`;
  }

  function renderCard(draft, bundle, ui) {
    const beats = activeBeats(bundle);
    const slots = visibleSlots(bundle, ui);
    return `<div class="dw-card" data-a-stop data-ai-cluster-scope="exchange-${Number(bundle.draft.id)}">
      <input class="dw-card-title" value="${esc(bundle.draft.title)}" data-in="title" placeholder="Exchange title">
      <div class="dw-divider"></div>
      <div class="dw-card-toolbar">
        <button type="button" class="dw-tbtn" data-a="toggle-setup">Characters <span style="font-size:10px;">${ui.setupOpen ? '▴' : '▾'}</span></button>
        <button type="button" class="dw-tbtn${ui.fieldsOpen ? ' is-open' : ''}" data-a="toggle-fields">Fields <span style="font-size:10px;">${ui.fieldsOpen ? '▴' : '▾'}</span></button>
        <button type="button" class="dw-tbtn ai" data-ai-exchange-assist-open data-ai-cluster-key="exchange.setup" data-ai-cluster-entity-type="exchange_draft" data-ai-cluster-entity-id="${Number(bundle.draft.id)}" data-ai-cluster-parent-scene-id="${Number(state.sceneId)}" aria-label="Open Exchange Assist" title="Open Exchange Assist">${ICON.sparkSm} Assist</button>
        <button type="button" class="dw-tbtn ai" data-a-stop data-ai-exchange-rows-assist-open data-ai-cluster-key="exchange.rows" data-ai-cluster-entity-type="exchange_draft" data-ai-cluster-entity-id="${Number(bundle.draft.id)}" data-ai-cluster-parent-scene-id="${Number(state.sceneId)}" aria-label="Open Exchange Rows Assist" title="Open Exchange Rows Assist">${ICON.sparkSm} Rows</button>
        <a class="dw-tbtn" href="exchange-recipe-editor.php">${ICON.pencilSm} Edit</a>
        <button type="button" class="dw-tbtn" data-a="save-ex">${ui.saveFlash ? 'Saved' : 'Save'}</button>
        <button type="button" class="dw-tbtn" data-a="remap">Remap</button>
        <button type="button" class="dw-tbtn ai" data-a="ai-adapt">Adapt</button>
        <button type="button" class="dw-tbtn ai" data-a="ai-build">Build</button>
        <button type="button" class="dw-tbtn" data-a="recipe">Recipe</button>
        <div class="dw-ex-viewwrap">
          <button type="button" class="dw-tbtn${ui.viewOpen ? ' is-open' : ''}" data-a="toggle-ex-view">${ICON.eye} View</button>
          ${ui.viewOpen ? `<div class="dw-ex-viewpanel" data-a-stop>
            <p>Show in exchange</p>
            <label class="dw-check"><input type="checkbox" data-a="ex-view-dialog"${ui.showDialog !== false ? ' checked' : ''}> Dialogue</label>
            <label class="dw-check"><input type="checkbox" data-a="ex-view-structural"${ui.showStructural !== false ? ' checked' : ''}> Structural beat</label>
            <label class="dw-check"><input type="checkbox" data-a="ex-view-adapted"${ui.showAdapted !== false ? ' checked' : ''}> Adapted beat</label>
          </div>` : ''}
        </div>
        <button type="button" class="dw-tbtn dw-right" data-a="toggle-beats">${ui.beatsOpen ? 'Hide beats' : 'Show beats'}</button>
      </div>
      ${ui.setupOpen ? `<div class="dw-setup">
        <div class="dw-speakers">
          ${slots.map((slot) => `<label class="dw-speaker">Speaker ${slot}
            <div class="dw-speaker-row">
              <select data-a="speaker" data-slot="${slot}">
                <option value="">(none)</option>
                ${(() => { const current = speakerNameForSlot(bundle, slot); const names = BOOT.characters.map((character) => character.name); if (current && !names.includes(current)) names.push(current); return names.map((name) => `<option value="${esc(name)}"${name === current ? ' selected' : ''}>${esc(name)}</option>`).join(''); })()}
              </select>
              ${slots.length > 1 ? `<button type="button" class="dw-speaker-remove" data-a="remove-speaker" data-slot="${slot}" title="Remove speaker">×</button>` : ''}
            </div>
          </label>`).join('')}
        </div>
        ${slots.length < 4 ? '<button type="button" class="dw-addspeaker" data-a="add-speaker">+ Add speaker (up to 4)</button>' : ''}
      </div>` : ''}
      <div${ui.fieldsOpen ? '' : ' hidden'}>${renderExchangeFields(bundle)}</div>
      <div${ui.beatsOpen ? '' : ' hidden'}>${beats.map((beat, index) => renderBeat(bundle, ui, beat, index, beats.length, slots)).join('')}</div>
    </div>`;
  }

  function draftFieldAiButton(field, label, below) {
    return `<button type="button" class="dw-scene-ai${below ? ' is-below' : ''}" data-a="draft-field-ai" data-field="${esc(field)}" aria-label="AI Assist for ${esc(label)}" title="AI Assist for ${esc(label)}">${ICON.sparkSm}${below ? '<span>AI Assist</span>' : ''}</button>`;
  }

  function renderExchangeFields(bundle) {
    const fields = exchangeFields(bundle);
    const controlAttrs = ` data-dw-draft-id="${Number(bundle.draft.id)}"`;
    const textArea = (field, clusterField, label, value, placeholder) => `<label class="dw-scene-field is-wide">${esc(label)}<textarea rows="2" data-in="${esc(field)}" data-ai-cluster-field="${esc(clusterField)}"${controlAttrs} placeholder="${esc(placeholder || '')}">${esc(value || '')}</textarea>${draftFieldAiButton(field, label, true)}</label>`;
    return `<div class="dw-setup dw-ex-field-panel">
      <div class="dw-scene-editor-head">
        <div>
          <h3>Exchange fields</h3>
          <p>Build this exchange with its own chat, context packet, and field-by-field AI proposals. Changes are saved with the draft.</p>
        </div>
      </div>
      <div class="dw-scene-editor-grid">
        <label class="dw-scene-field is-wide">Exchange title
          <div class="dw-scene-field-row">
            <input data-in="title" data-ai-cluster-field="title"${controlAttrs} value="${esc(bundle.draft.title || '')}" placeholder="Exchange title">
            ${draftFieldAiButton('title', 'Exchange title', false)}
          </div>
        </label>
        ${textArea('instructions', 'instructions', 'AI instructions', bundle.draft.user_instructions, 'What should AI emphasize when adapting beats or generating dialogue?')}
        ${textArea('object', 'object_context', 'Object / secret / evidence', bundle.draft.object_context, 'The object, secret, evidence, or situation this exchange turns on.')}
        ${EXCHANGE_FIELD_DEFS.map((def) => textArea(`exchange-field-${def.key}`, def.key, def.label, fields[def.key] || '', def.placeholder)).join('')}
      </div>
    </div>`;
  }

  function renderBeat(bundle, ui, beat, index, count, slots) {
    const selected = ui.selectedBeatKey === beat.beat_key;
    const locked = Number(beat.is_locked) === 1;
    const line = lineByBeatKey(bundle, beat.beat_key);
    const structuralLocked = locked || Number(beat.original_beat_locked) === 1;
    const dialogueLocked = locked || Number(line?.is_locked) === 1;
    const adaptedLocked = locked || Number(beat.adapted_beat_locked) === 1;
    const hasVersions = Number(line?.version_count || 0) > 1;
    const rowControlAttrs = ` data-dw-draft-id="${Number(bundle.draft.id)}" data-dw-beat-key="${esc(beat.beat_key)}"`;
    return `<div class="dw-beat${selected ? ' is-selected' : ''}" data-key="${esc(beat.beat_key)}" data-a="select-beat" data-ai-cluster-scope="exchange-beat-${Number(bundle.draft.id)}-${esc(beat.beat_key)}">
      <div class="dw-beat-head">
        <span class="dw-beat-num">${index + 1}</span>
        <select class="dw-beat-slot" data-a="beat-slot" data-a-stop>
          <option value=""${!normalizedSlot(beat.speaker_slot) ? ' selected' : ''}>— Any</option>
          ${slots.map((slot) => `<option value="${slot}"${normalizedSlot(beat.speaker_slot) === slot ? ' selected' : ''}>${slot} — ${esc(speakerNameForSlot(bundle, slot) || '(none)')}</option>`).join('')}
        </select>
        <label class="dw-beat-lock${locked ? ' is-locked' : ''}" title="Lock this beat" data-a-stop><input type="checkbox" data-a="beat-lock"${locked ? ' checked' : ''}> Lock</label>
      </div>
      <div class="dw-beat-linewrap"${ui.showDialog !== false ? '' : ' hidden'}>
        ${hasVersions ? `<button type="button" class="dw-cyc" title="Previous version" data-a="line-prev">${ICON.prev}</button>` : ''}
        <textarea rows="2" class="dw-beat-line" data-in="beat-line" data-ai-cluster-field="dialogue"${rowControlAttrs} data-a-stop placeholder="Dialogue line…"${dialogueLocked ? ' disabled' : ''}>${esc(line?.body || '')}</textarea>
        ${hasVersions ? `<button type="button" class="dw-cyc" title="Next version" data-a="line-next">${ICON.next}</button>` : ''}
      </div>
      <div class="dw-beat-grid${ui.showStructural === false || ui.showAdapted === false ? ' is-single' : ''}"${ui.showStructural !== false || ui.showAdapted !== false ? '' : ' hidden'}>
        <label${ui.showStructural !== false ? '' : ' hidden'}>Structural beat<textarea rows="2" data-in="beat-original" data-ai-cluster-field="structural_beat"${rowControlAttrs} data-a-stop${structuralLocked ? ' disabled' : ''}>${esc(beat.original_beat || '')}</textarea></label>
        <label${ui.showAdapted !== false ? '' : ' hidden'}>Adapted beat<textarea rows="2" data-in="beat-adapted" data-ai-cluster-field="adapted_beat"${rowControlAttrs} data-a-stop${adaptedLocked ? ' disabled' : ''}>${esc(beat.adapted_beat || '')}</textarea></label>
      </div>
      ${selected ? `<div class="dw-beat-tools">
        <div class="dw-beat-tools-row">
          <button type="button" class="dw-icobtn" title="Add above" data-a="beat-above">${ICON.insertAbove}</button>
          <button type="button" class="dw-icobtn" title="Add below" data-a="beat-below">${ICON.insertBelow}</button>
          <button type="button" class="dw-icobtn" title="Move up" data-a="beat-up"${index === 0 ? ' disabled' : ''}>${ICON.moveUp}</button>
          <button type="button" class="dw-icobtn" title="Move down" data-a="beat-down"${index === count - 1 ? ' disabled' : ''}>${ICON.moveDown}</button>
          <button type="button" class="dw-btn-teal slim" data-a-stop data-ai-exchange-row-assist-open data-ai-cluster-key="exchange.beat" data-ai-cluster-entity-type="exchange_draft" data-ai-cluster-entity-id="${Number(bundle.draft.id)}" data-ai-cluster-parent-scene-id="${Number(state.sceneId)}" data-ai-cluster-beat-key="${esc(beat.beat_key)}" aria-label="Open Row Assist" title="Open Row Assist">${ICON.sparkSm} Row Assist</button>
          <button type="button" class="dw-btn-solid" data-a="beat-ai">Adapt beat</button>
          <button type="button" class="dw-btn-teal" data-a="beat-line-to-beats">Dialog to beat</button>
          <button type="button" class="dw-btn-teal" data-a="beat-adapted-to-structural">Adapted to structural</button>
          <button type="button" class="dw-btn-teal slim" data-a="beat-gen-line" title="AI regenerate line">${ICON.spark}</button>
          <button type="button" class="dw-btn-danger" data-a="beat-archive">Archive</button>
        </div>
      </div>` : ''}
    </div>`;
  }

  function renderDialog(draft, bundle, ui) {
    const lines = bundle?.lines || [];
    return `<div class="dw-dialog" data-a="toggle-dialog-toolbar">
      ${ui.toolbarOpen ? `<div class="dw-genbar">
        <button type="button" class="dw-genbtn" data-a="generate-dialog">${ICON.sparkSm} Generate dialog</button>
      </div>` : ''}
      ${lines.map((line) => renderLine(bundle, ui, line)).join('')}
      ${state.ui.showAddLine ? '<button type="button" class="dw-addline" data-a="add-line">+ Add line</button>' : ''}
    </div>`;
  }

  function renderLine(bundle, ui, line) {
    const slot = normalizedSlot(line.speaker_slot) || 'A';
    const color = SLOT_COLORS[slot];
    const vars = `--sc:${color};--bb:${SLOT_BG[slot]};--bd:${SLOT_BORDER[slot]}`;
    const speakerName = line.speaker || speakerNameForSlot(bundle, slot) || `Speaker ${slot}`;
    const versions = (Array.isArray(line.versions) ? line.versions : []).slice().sort((a, b) => Number(a.version_number) - Number(b.version_number));
    const versionIndex = Math.max(0, versions.findIndex((version) => Number(version.is_selected)));
    const hasVersions = versions.length > 1;
    const expanded = ui.expandedKey === line.beat_key;
    const moreOpen = ui.moreKey === line.beat_key;
    const locked = Number(line.is_locked) === 1;
    const beat = activeBeats(bundle).find((item) => item.beat_key === line.beat_key) || {};
    return `<div class="dw-line" data-key="${esc(line.beat_key)}" style="${vars}">
      <div class="dw-line-row">
        <div class="dw-line-rail">
          <div class="dw-avatar">${esc(speakerName.trim().charAt(0).toUpperCase() || '?')}</div>
          ${hasVersions ? `<button type="button" class="dw-line-cyc" title="Previous version" data-a="line-prev">${ICON.prev}</button>` : ''}
        </div>
        <div class="dw-line-main">
          <div class="dw-line-meta">
            <p>${esc(speakerName)}</p>
            ${state.ui.showLocks ? `<label class="dw-line-lock" data-a-stop><input type="checkbox" data-a="line-lock"${locked ? ' checked' : ''}></label>` : ''}
          </div>
          <div class="dw-bubble-row">
            <div class="dw-bubble" data-a="toggle-expand"><p>${esc(line.body)}</p></div>
            ${hasVersions ? `<button type="button" class="dw-line-cyc" title="Next version" data-a="line-next">${ICON.next}</button>` : ''}
          </div>
        </div>
      </div>
      ${expanded ? `<div class="dw-edit" data-a-stop>
        <textarea rows="3" class="dw-edit-text" data-in="line-text">${esc(line.body)}</textarea>
        <div class="dw-edit-vers">
          <button type="button" class="dw-vbtn" data-a="line-prev">${ICON.prev}</button>
          <span>${versionIndex + 1}/${versions.length || 1}</span>
          <button type="button" class="dw-vbtn" data-a="line-next">${ICON.next}</button>
        </div>
        <div class="dw-edit-tools">
          <button type="button" class="dw-ebtn" title="Move up" data-a="beat-up">${ICON.moveUp}</button>
          <button type="button" class="dw-ebtn" title="Move down" data-a="beat-down">${ICON.moveDown}</button>
          <button type="button" class="dw-ebtn" title="Insert line above" data-a="beat-above">${ICON.insertAbove}</button>
          <button type="button" class="dw-ebtn" title="Insert line below" data-a="beat-below">${ICON.insertBelow}</button>
          <button type="button" class="dw-ebtn lock${locked ? ' is-locked' : ''}" title="${locked ? 'Unlock' : 'Lock'}" data-a="line-lock-btn">${ICON.lock}</button>
          <button type="button" class="dw-ebtn" title="Cycle version (${versionIndex + 1}/${versions.length || 1})" data-a="line-cycle">${ICON.cycle}</button>
          <button type="button" class="dw-ebtn regen" title="Regenerate" data-a="line-regen">${ICON.sparkGold}</button>
          <button type="button" class="dw-ebtn del" title="Delete line" data-a="line-delete">${ICON.trash}</button>
          <button type="button" class="dw-ebtn more" title="More options" data-a="toggle-more">${ICON.dots}</button>
        </div>
        ${moreOpen ? `<div class="dw-more">
          <div class="dw-more-row">
            <label>Beat label<input value="${esc(beat.original_beat || '')}" data-in="beat-original"></label>
            <label>Speaker slot
              <select data-a="line-slot">
                ${visibleSlots(bundle, ui).map((optSlot) => `<option value="${optSlot}"${slot === optSlot ? ' selected' : ''}>Speaker ${optSlot}</option>`).join('')}
              </select>
            </label>
          </div>
          <label>AI notes for this line<textarea rows="2" data-in="line-notes" placeholder="Anything the AI should emphasize when regenerating this line."></textarea></label>
          <div class="dw-more-actions">
            <button type="button" class="dw-more-ai" data-a="beat-line-to-beats">AI: Beats from Lines</button>
            <button type="button" class="dw-more-ai" data-a="beat-ai">AI: Adapt Beats</button>
          </div>
        </div>` : ''}
      </div>` : ''}
    </div>`;
  }

  /* ---------- data operations ---------- */

  async function loadBundle(draftId) {
    let bundle = await api('load', { draft_id: Number(draftId) });
    bundle = await syncLoadedSpeakersAndBeatsFromDialogue(bundle);
    state.bundles.set(Number(draftId), bundle);
    return bundle;
  }

  async function syncLoadedSpeakersAndBeatsFromDialogue(bundle) {
    if (!bundle) return bundle;
    const speakers = inferSpeakerMapFromDialogue(bundle);
    if (speakerMapsDiffer(speakerMapOf(bundle), speakers)) {
      bundle = await api('save_meta', {
        draft_id: Number(bundle.draft.id),
        data: {
          row_version: Number(bundle.draft.row_version),
          title: bundle.draft.title,
          speakers,
          context: contextSnapshot(bundle),
          instructions: bundle.draft.user_instructions || '',
          object_context: bundle.draft.object_context || '',
        },
      });
    }
    const { changed, beats } = beatsWithDialogueSpeakers(bundle, activeBeats(bundle));
    if (!changed) return bundle;
    return api('save_beats', { draft_id: Number(bundle.draft.id), beats, archive_missing: true, confirm_locked: false });
  }

  async function refresh(preferId) {
    if (!state.sceneId) {
      state.drafts = [];
      state.stack = [];
      state.bundles = new Map();
      render(true);
      return;
    }
    const data = await api('list', { scene_id: state.sceneId });
    state.drafts = data.drafts || [];
    state.stack = data.stack || [];
    state.bundles = new Map();
    await Promise.all(state.drafts.map((draft) => loadBundle(Number(draft.id))));
    render();
  }

  function beatsPayload(bundle) {
    return activeBeats(bundle).map((beat, index) => ({
      id: Number(beat.id || 0),
      beat_key: beat.beat_key,
      row_version: Number(beat.row_version || 0),
      source_beat_order: Number(beat.source_beat_order || index + 1),
      beat_order: index + 1,
      original_beat: String(beat.original_beat || '').trim(),
      adapted_beat: String(beat.adapted_beat || '').trim(),
      speaker_slot: normalizedSlot(beat.speaker_slot),
      is_locked: Number(beat.is_locked) ? 1 : 0,
      is_active: 1,
    }));
  }

  const newBeat = () => ({ beat_key: `beat_${crypto.randomUUID().replaceAll('-', '')}`, row_version: 0, original_beat: 'Custom structural beat', adapted_beat: '', speaker_slot: '', is_locked: 0, is_active: 1, beat_order: 0 });

  async function saveBeats(draftId, beats, confirmLocked) {
    const bundle = await api('save_beats', { draft_id: Number(draftId), beats, archive_missing: true, confirm_locked: Boolean(confirmLocked) });
    state.bundles.set(Number(draftId), bundle);
    render();
    return bundle;
  }

  function scheduleBeats(draftId) {
    const key = `beats:${draftId}`;
    clearTimeout(state.timers.get(key));
    state.timers.set(key, window.setTimeout(async () => {
      try { await saveBeats(draftId, beatsPayload(state.bundles.get(Number(draftId)))); } catch (error) { status(error.message, 'bad'); }
    }, 700));
  }

  async function saveMeta(draftId) {
    const bundle = state.bundles.get(Number(draftId));
    if (!bundle) return;
    const updated = await api('save_meta', {
      draft_id: Number(draftId),
      data: {
        row_version: Number(bundle.draft.row_version),
        title: bundle.draft.title,
        speakers: speakerMapOf(bundle),
        context: contextSnapshot(bundle),
        instructions: bundle.draft.user_instructions || '',
        object_context: bundle.draft.object_context || '',
      },
    });
    state.bundles.set(Number(draftId), updated);
    const draft = state.drafts.find((item) => Number(item.id) === Number(draftId));
    if (draft) draft.title = updated.draft.title;
    render();
  }

  function scheduleMeta(draftId) {
    const key = `meta:${draftId}`;
    clearTimeout(state.timers.get(key));
    state.timers.set(key, window.setTimeout(async () => {
      try { await saveMeta(draftId); } catch (error) { status(error.message, 'bad'); }
    }, 650));
  }

  async function saveLine(draftId, beatKey, patch) {
    const bundle = state.bundles.get(Number(draftId));
    const line = lineByBeatKey(bundle, beatKey);
    const beat = activeBeats(bundle).find((item) => item.beat_key === beatKey);
    const slot = normalizedSlot(patch?.speaker_slot) || line?.speaker_slot || beat?.speaker_slot || '';
    const text = String(patch?.text != null ? patch.text : line?.body || '').trim();
    if (!text) { status('Dialogue line cannot be blank.', 'bad'); return; }
    if (line && Number(line.is_locked) && patch?.locked == null) { status('Unlock the dialogue line before editing it.', 'bad'); render(); return; }
    const updated = await api('save_lines', {
      draft_id: Number(draftId),
      lines: [{
        beat_key: beatKey,
        speaker_slot: slot,
        speaker: patch?.speaker != null ? patch.speaker : (line?.speaker || speakerNameForSlot(bundle, slot)),
        text,
        locked: patch?.locked != null ? patch.locked : false,
      }],
      source_type: 'manual',
    });
    state.bundles.set(Number(draftId), updated);
    render();
  }

  function scheduleLine(draftId, beatKey) {
    const key = `line:${draftId}:${beatKey}`;
    clearTimeout(state.timers.get(key));
    state.timers.set(key, window.setTimeout(async () => {
      try { await saveLine(draftId, beatKey, null); } catch (error) { status(error.message, 'bad'); }
    }, 700));
  }

  async function createDraft(recipeKey) {
    if (!state.sceneId) { status('Choose a scene first.', 'bad'); return; }
    const recipe = BOOT.recipes.find((item) => item.key === recipeKey) || null;
    const data = await api('create', {
      scene_id: state.sceneId,
      source_kind: recipe?.kind || 'none',
      source_id: Number(recipe?.id || 0),
      title: recipe?.title || 'New exchange',
      meta: { speakers: defaultSpeakerMapFromScene(), context: [], instructions: '', object_context: '' },
    });
    exUi(Number(data.draft.id)).cardOpen = true;
    await refresh(Number(data.draft.id));
    status(`Exchange "${data.draft.title}" created.`, 'ok');
  }

  async function cycleLineVersion(draftId, beatKey, direction) {
    const bundle = state.bundles.get(Number(draftId));
    const line = lineByBeatKey(bundle, beatKey);
    const versions = (Array.isArray(line?.versions) ? line.versions : []).slice().sort((a, b) => Number(a.version_number) - Number(b.version_number));
    if (versions.length < 2) return;
    const index = Math.max(0, versions.findIndex((version) => Number(version.is_selected)));
    const nextIndex = direction === 'cycle' ? (index + 1) % versions.length : index + (direction === 'next' ? 1 : -1);
    if (nextIndex < 0 || nextIndex >= versions.length) return;
    await api('select_line_version', { draft_id: Number(draftId), line_id: Number(line.id), version_id: Number(versions[nextIndex].id) });
    state.bundles.set(Number(draftId), await api('load', { draft_id: Number(draftId) }));
    render(true);
  }

  /* ---------- AI Assist ---------- */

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
        exchange_fields: exchangeFields(bundle),
      },
      speakers: compactSpeakers(speakerMapOf(bundle)),
      context: compactContext(bundle.draft.context_snapshot || []),
      beats: activeBeats(bundle).map((beat) => ({ beat_key: beat.beat_key, beat_order: Number(beat.beat_order), speaker_slot: beat.speaker_slot || null, original_beat: clipped(beat.original_beat, 400), adapted_beat: clipped(beat.adapted_beat, 400), is_locked: Boolean(Number(beat.is_locked)) })),
      lines: includeLines === false ? [] : (bundle.lines || []).map((line) => ({ beat_key: line.beat_key, speaker_slot: line.speaker_slot, speaker: line.speaker, text: clipped(line.body, 260), is_locked: Boolean(Number(line.is_locked)) })),
    };
  }

  function exchangeFieldAiContext(bundle, field) {
    const fields = exchangeFields(bundle);
    const extraDef = EXCHANGE_FIELD_DEFS.find((def) => `exchange-field-${def.key}` === field);
    const label = field === 'title'
      ? 'Exchange title'
      : field === 'instructions'
        ? 'AI instructions'
        : field === 'object'
          ? 'Object / secret / evidence'
          : (extraDef?.label || 'Exchange field');
    const value = field === 'title'
      ? bundle.draft.title
      : field === 'instructions'
        ? bundle.draft.user_instructions
        : field === 'object'
          ? bundle.draft.object_context
          : fields[field.replace(/^exchange-field-/, '')] || '';
    return {
      scene: compactScene(),
      requested_field: field,
      requested_label: label,
      current_value: clipped(value, 1200),
      draft: {
        id: Number(bundle.draft.id),
        draft_key: bundle.draft.draft_key,
        title: bundle.draft.title,
        recipe: compactRecipe(bundle.draft.recipe_snapshot),
        instructions: clipped(bundle.draft.user_instructions, 500),
        object_context: clipped(bundle.draft.object_context, 300),
        exchange_fields: fields,
      },
      speakers: compactSpeakers(speakerMapOf(bundle)),
      beats: activeBeats(bundle).map((beat) => ({ order: Number(beat.beat_order), speaker_slot: beat.speaker_slot || null, original_beat: clipped(beat.original_beat, 220), adapted_beat: clipped(beat.adapted_beat, 220) })),
      lines: (bundle.lines || []).map((line) => ({ speaker_slot: line.speaker_slot, speaker: line.speaker, text: clipped(line.body, 220) })),
      instruction: 'Rewrite only requested_field. Keep the result concise, playable, and useful for generating this exchange.',
    };
  }

  function lineToBeatsAiContext(bundle, beatKey, lineText) {
    const beat = activeBeats(bundle).find((item) => item.beat_key === beatKey) || {};
    const line = lineByBeatKey(bundle, beatKey);
    const mappedSlot = dialogueSpeakerSlot(bundle, beatKey) || normalizedSlot(beat.speaker_slot);
    return {
      scene: compactScene(),
      draft: { id: Number(bundle.draft.id), draft_key: bundle.draft.draft_key, title: bundle.draft.title, instructions: clipped(bundle.draft.user_instructions, 240), object_context: clipped(bundle.draft.object_context, 180) },
      speakers: Object.fromEntries(Object.entries(compactSpeakers(speakerMapOf(bundle))).map(([slot, speaker]) => [slot, speaker.name])),
      selected_beat_key: beatKey,
      selected_dialogue_line: clipped(lineText, 500),
      selected_dialogue_speaker: line?.speaker || speakerNameForSlot(bundle, mappedSlot),
      selected_dialogue_speaker_slot: mappedSlot || null,
      current_beat: { beat_key: beatKey, beat_order: Number(beat.beat_order || 0), speaker_slot: mappedSlot || null, original_beat: clipped(beat.original_beat, 240), adapted_beat: clipped(beat.adapted_beat, 240) },
      instruction: 'Infer this line as beat text. original_beat must be generic structural language using A/B/C/D. adapted_beat must be scene-specific and explain why this exact dialogue line belongs here.',
    };
  }

  function adaptedToStructuralAiContext(bundle, beatKey) {
    const beat = activeBeats(bundle).find((item) => item.beat_key === beatKey) || {};
    const mappedSlot = normalizedSlot(beat.speaker_slot);
    return {
      scene: compactScene(),
      draft: { id: Number(bundle.draft.id), draft_key: bundle.draft.draft_key, title: bundle.draft.title, instructions: clipped(bundle.draft.user_instructions, 240), object_context: clipped(bundle.draft.object_context, 180) },
      speakers: Object.fromEntries(Object.entries(compactSpeakers(speakerMapOf(bundle))).map(([slot, speaker]) => [slot, speaker.name])),
      selected_beat_key: beatKey,
      selected_adapted_beat: clipped(beat.adapted_beat || '', 500),
      current_beat: { beat_key: beatKey, beat_order: Number(beat.beat_order || 0), speaker_slot: mappedSlot || null, original_beat: clipped(beat.original_beat, 240), adapted_beat: clipped(beat.adapted_beat, 500) },
      instruction: 'Infer only the reusable structural beat from selected_adapted_beat. original_beat must use generic A/B/C/D speaker roles, remove character names, and remove scene-specific objects unless they become generic objects.',
    };
  }

  function linesToBeatsAiContext(bundle) {
    return {
      scene: compactScene(),
      draft: { id: Number(bundle.draft.id), draft_key: bundle.draft.draft_key, title: bundle.draft.title, instructions: clipped(bundle.draft.user_instructions, 240), object_context: clipped(bundle.draft.object_context, 180) },
      speakers: Object.fromEntries(Object.entries(compactSpeakers(speakerMapOf(bundle))).map(([slot, speaker]) => [slot, speaker.name])),
      beats: activeBeats(bundle).map((beat) => {
        const line = lineByBeatKey(bundle, beat.beat_key);
        const mappedSlot = dialogueSpeakerSlot(bundle, beat.beat_key) || normalizedSlot(beat.speaker_slot);
        return {
          beat_key: beat.beat_key,
          beat_order: Number(beat.beat_order),
          speaker_slot: mappedSlot || null,
          dialogue_speaker: line?.speaker || speakerNameForSlot(bundle, mappedSlot),
          dialogue_speaker_slot: mappedSlot || null,
          original_beat: clipped(beat.original_beat, 240),
          adapted_beat: clipped(beat.adapted_beat, 240),
          dialogue_line: clipped(line?.body || '', 500),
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
      const speakers = compactSpeakers(speakerMapOf(bundle));
      Object.values(speakers).forEach((speaker) => { speakerProfiles[speaker.name] = speaker.voice; });
      const context = compactContext(bundle.draft.context_snapshot || []);
      context.forEach((item) => contextItems.set(String(item.id), item));
      return {
        draft_key: bundle.draft.draft_key,
        title: bundle.draft.title,
        recipe: compactRecipe(bundle.draft.recipe_snapshot),
        instructions: clipped(bundle.draft.user_instructions, 500),
        object_context: clipped(bundle.draft.object_context, 300),
        exchange_fields: exchangeFields(bundle),
        speaker_map: Object.fromEntries(Object.entries(speakers).map(([slot, speaker]) => [slot, speaker.name])),
        context_ids: context.map((item) => item.id),
        beats: activeBeats(bundle).map((beat) => ({ beat_key: beat.beat_key, order: Number(beat.beat_order), speaker_slot: beat.speaker_slot || null, original: clipped(beat.original_beat, 320), adapted: clipped(beat.adapted_beat, 320), locked: Boolean(Number(beat.is_locked)) })),
        lines: (bundle.lines || []).map((line) => ({ beat_key: line.beat_key, speaker_slot: line.speaker_slot, speaker: line.speaker, text: clipped(line.body, 260), locked: Boolean(Number(line.is_locked)) })),
      };
    });
    return { scene: compactScene(), speaker_profiles: speakerProfiles, context_items: Array.from(contextItems.values()), exchanges };
  }

  function launchAi(fieldKey, label, payload, pending) {
    const target = $('[data-dw-ai-target]');
    const trigger = $('[data-dw-ai-trigger]');
    state.aiPending = pending;
    target.value = JSON.stringify(payload);
    trigger.dataset.aiFieldKey = fieldKey;
    trigger.dataset.aiFieldLabel = label;
    trigger.dataset.aiEntityId = String(pending.draftId || state.sceneId || '');
    trigger.setAttribute('data-ai-parent-scene-id', String(state.sceneId || ''));
    if (pending.draftId) trigger.setAttribute('data-ai-parent-draft-id', String(pending.draftId));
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
    if (pending.type === 'draft_field') {
      const bundle = await api('load', { draft_id: pending.draftId });
      const returnedField = String(parsed.field_key || parsed.requested_field || pending.field || '');
      if (returnedField !== pending.field) throw new Error('AI field result targeted the wrong exchange field.');
      const value = String(parsed.value ?? parsed.text ?? parsed.replacement ?? '').trim();
      if (!value) throw new Error('AI field result was empty.');
      if (pending.field === 'title') {
        bundle.draft.title = value;
      } else if (pending.field === 'instructions') {
        bundle.draft.user_instructions = value;
      } else if (pending.field === 'object') {
        bundle.draft.object_context = value;
      } else if (pending.field.startsWith('exchange-field-')) {
        setExchangeField(bundle, pending.field.replace(/^exchange-field-/, ''), value);
      } else {
        throw new Error('Unknown exchange field.');
      }
      state.bundles.set(Number(pending.draftId), bundle);
      await saveMeta(pending.draftId);
      status('Exchange field updated.', 'ok');
      return;
    }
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
      if (proposals.some((beat) => !Number(currentByKey.get(String(beat.beat_key || ''))?.is_locked) && !String(beat.adapted_beat || '').trim())) throw new Error('AI beat result contains an empty adapted beat.');
      const byKey = new Map(proposals.map((beat) => [String(beat.beat_key), beat]));
      const updated = beats.map((beat) => {
        const proposal = byKey.get(beat.beat_key);
        if (!proposal || Number(beat.is_locked)) return beat;
        const original = String(proposal.original_beat || proposal.structural_beat || '').trim();
        return {
          ...beat,
          speaker_slot: proposal.speaker_slot || beat.speaker_slot || '',
          original_beat: pending.type === 'beats' && original ? original : beat.original_beat,
          adapted_beat: String(proposal.adapted_beat || '').trim(),
        };
      });
      await api('save_beats', { draft_id: pending.draftId, beats: updated, archive_missing: true });
      await refresh(pending.draftId);
      status(pending.type === 'beat' ? 'Selected adapted beat rewritten.' : 'Adapted beat plan applied.', 'ok');
      return;
    }
    if (pending.type === 'line_to_beats') {
      const bundle = await api('load', { draft_id: pending.draftId });
      const beats = activeBeats(bundle);
      const proposals = Array.isArray(parsed.beats) ? parsed.beats : [];
      if (proposals.length !== 1 || String(proposals[0]?.beat_key || '') !== pending.beatKey) throw new Error('AI beat result did not return exactly the selected beat key.');
      const current = beats.find((beat) => beat.beat_key === pending.beatKey);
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
      await api('save_beats', { draft_id: pending.draftId, beats: updated, archive_missing: true });
      await refresh(pending.draftId);
      status('Original and adapted beats updated from the dialogue line.', 'ok');
      return;
    }
    if (pending.type === 'adapted_to_structural') {
      const bundle = await api('load', { draft_id: pending.draftId });
      const beats = activeBeats(bundle);
      const proposals = Array.isArray(parsed.beats) ? parsed.beats : [];
      if (proposals.length !== 1 || String(proposals[0]?.beat_key || '') !== pending.beatKey) throw new Error('AI structural beat result did not return exactly the selected beat key.');
      const current = beats.find((beat) => beat.beat_key === pending.beatKey);
      if (!current) throw new Error('Selected beat no longer exists.');
      if (Number(current.is_locked)) throw new Error('Unlock the beat before deriving structural text from the adapted beat.');
      const original = String(proposals[0].original_beat || proposals[0].structural_beat || '').trim();
      if (!original) throw new Error('AI result must include original_beat.');
      const updated = beats.map((beat) => beat.beat_key === pending.beatKey ? {
        ...beat,
        speaker_slot: normalizedSlot(proposals[0].speaker_slot) || normalizedSlot(beat.speaker_slot),
        original_beat: original,
      } : beat);
      await api('save_beats', { draft_id: pending.draftId, beats: updated, archive_missing: true });
      await refresh(pending.draftId);
      status('Structural beat updated from the adapted beat.', 'ok');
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
      await api('save_beats', { draft_id: pending.draftId, beats: updated, archive_missing: true });
      await refresh(pending.draftId);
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
          if (locked) return { beat_key: locked.beat_key, speaker_slot: locked.speaker_slot, speaker: locked.speaker, text: locked.body, locked: true };
          const { action: ignoredAction, stage_direction: ignoredStageDirection, ...clean } = line || {};
          return clean;
        });
        groups.push({ draft_id: draftId, lines: normalized });
      }
      await api('save_stack_lines', { groups });
      await refresh(pending.draftIds[0]);
      status('Exchange dialogue applied. Locked lines were preserved.', 'ok');
      return;
    }
    if (pending.type === 'line') {
      const lines = Array.isArray(parsed.lines) ? parsed.lines : [];
      if (lines.length !== 1 || String(lines[0].beat_key || '') !== pending.beatKey) throw new Error('AI line result did not return exactly the selected beat key.');
      const { action: ignoredAction, stage_direction: ignoredStageDirection, ...line } = lines[0];
      await api('save_lines', { draft_id: pending.draftId, lines: [line], source_type: 'generated' });
      await refresh(pending.draftId);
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
    $('[data-dw-generalized-title]').value = state.generalized.title;
    $('[data-dw-generalized-use]').value = state.generalized.use_for;
    $('[data-dw-generalized-beats]').innerHTML = state.generalized.beats.map((beat, index) => `<label class="field">Generalized beat ${index + 1}<textarea rows="2" data-generalized-beat>${esc(beat)}</textarea></label>`).join('');
    $('[data-dw-recipe-review]').hidden = false;
  }

  async function generateDialogueFor(draftIds, label) {
    const bundles = [];
    for (const draftId of draftIds) bundles.push(await api('load', { draft_id: Number(draftId) }));
    const missing = bundles.find((bundle) => activeBeats(bundle).some((beat) => !String(beat.adapted_beat || '').trim()));
    if (missing) throw new Error(`Adapt every beat in "${missing.draft.title}" before generating dialogue. Use Adapt or Build in the exchange card.`);
    launchAi('exchange_draft.dialogue', label, stackAiContext(bundles), { type: 'dialogue', draftIds: bundles.map((bundle) => Number(bundle.draft.id)), draftId: Number(bundles[0].draft.id) });
  }

  async function syncBeatSpeakersFromDialogue(draftId) {
    const bundle = state.bundles.get(Number(draftId));
    if (!bundle) return null;
    const { changed, beats: synced } = beatsWithDialogueSpeakers(bundle, beatsPayload(bundle));
    if (!changed) return bundle;
    return saveBeats(draftId, synced, false);
  }

  /* ---------- events ---------- */

  function draftIdOf(target) {
    const directId = Number(target.dataset?.dwDraftId || 0);
    if (directId) return directId;
    const section = target.closest('[data-ex]');
    return section ? Number(section.dataset.ex) : 0;
  }
  function beatKeyOf(target) {
    if (target.dataset?.dwBeatKey) return target.dataset.dwBeatKey;
    const holder = target.closest('[data-key]');
    return holder ? holder.dataset.key : '';
  }

  async function moveBeat(draftId, beatKey, dir) {
    const bundle = state.bundles.get(Number(draftId));
    const beats = beatsPayload(bundle);
    const index = beats.findIndex((beat) => beat.beat_key === beatKey);
    const swap = index + dir;
    if (index < 0 || swap < 0 || swap >= beats.length) return;
    [beats[index], beats[swap]] = [beats[swap], beats[index]];
    beats.forEach((beat, order) => { beat.beat_order = order + 1; });
    await saveBeats(draftId, beats, true);
  }
  async function insertBeat(draftId, beatKey, offset) {
    const bundle = state.bundles.get(Number(draftId));
    const beats = beatsPayload(bundle);
    const index = beatKey ? beats.findIndex((beat) => beat.beat_key === beatKey) : beats.length - 1;
    beats.splice((index < 0 ? beats.length - 1 : index) + offset, 0, newBeat());
    beats.forEach((beat, order) => { beat.beat_order = order + 1; });
    await saveBeats(draftId, beats, false);
  }
  async function archiveBeat(draftId, beatKey) {
    const bundle = state.bundles.get(Number(draftId));
    const beats = beatsPayload(bundle);
    const index = beats.findIndex((beat) => beat.beat_key === beatKey);
    if (index < 0) return;
    if (beats[index].is_locked && !window.confirm('This beat is locked. Delete it and its dialogue anyway?')) return;
    beats.splice(index, 1);
    beats.forEach((beat, order) => { beat.beat_order = order + 1; });
    await saveBeats(draftId, beats, true);
  }
  async function toggleLineLock(draftId, beatKey) {
    const bundle = state.bundles.get(Number(draftId));
    const line = lineByBeatKey(bundle, beatKey);
    if (!line) { status('No dialogue line to lock yet.', 'bad'); render(); return; }
    await saveLine(draftId, beatKey, { text: line.body, locked: !Number(line.is_locked) });
  }

  async function handleAction(action, target, event) {
    const draftId = draftIdOf(target);
    const bundle = draftId ? state.bundles.get(draftId) : null;
    const ui = draftId ? exUi(draftId) : null;
    const beatKey = beatKeyOf(target);
    switch (action) {
      case 'save-scene': {
        if (!state.sceneId) return;
        const data = await api('save_scene_version', { scene_id: state.sceneId });
        state.savedFlash = true;
        window.setTimeout(() => { state.savedFlash = false; render(); }, 1600);
        await refresh();
        status(`Scene version saved: ${Number(data.saved_count || 0)} exchanges synchronized.`, 'ok');
        return;
      }
      case 'toggle-scene-editor': {
        const currentScene = scene();
        if (!currentScene) return;
        state.ui.sceneEditorOpen = !state.ui.sceneEditorOpen;
        state.ui.sceneEditorTab = 'basics';
        state.sceneEditDraft = state.ui.sceneEditorOpen ? editableScene(currentScene) : null;
        render(true);
        return;
      }
      case 'scene-editor-tab': {
        state.ui.sceneEditorTab = target.dataset.tab === 'pressure' ? 'pressure' : 'basics';
        if (!state.sceneEditDraft) state.sceneEditDraft = editableScene(scene());
        render(true);
        return;
      }
      case 'add-scene-character': {
        if (!state.sceneEditDraft) state.sceneEditDraft = editableScene(scene());
        state.sceneEditDraft.characters = state.sceneEditDraft.characters || [];
        state.sceneEditDraft.characters.push({ character_id: 0, role_label: '', scene_want: '', tactic: '', leverage_notes: '', risk_notes: '', current_state: '' });
        render(true);
        return;
      }
      case 'remove-scene-character': {
        if (!state.sceneEditDraft?.characters) return;
        const index = Number(target.dataset.charIndex || -1);
        if (index >= 0) state.sceneEditDraft.characters.splice(index, 1);
        render(true);
        return;
      }
      case 'cancel-scene-editor': {
        state.ui.sceneEditorOpen = false;
        state.sceneEditDraft = null;
        render(true);
        return;
      }
      case 'save-scene-meta': {
        if (!state.sceneId || !state.sceneEditDraft) return;
        const characterRows = (state.sceneEditDraft.characters || []).filter((row) => Number(row.character_id || 0) > 0);
        const saved = await api('save_scene_meta', { scene_id: state.sceneId, data: state.sceneEditDraft, characters: characterRows });
        const updated = saved.scene || {};
        const index = BOOT.scenes.findIndex((item) => Number(item.id) === Number(state.sceneId));
        const normalized = {
          ...updated,
          id: Number(updated.id || state.sceneId),
          act: updated.act_number,
          act_number: updated.act_number,
        };
        if (index >= 0) BOOT.scenes[index] = { ...BOOT.scenes[index], ...normalized };
        BOOT.sceneCharacters[String(state.sceneId)] = (saved.characters || []).map((row) => ({
          character_id: Number(row.character_id || row.id || 0),
          name: row.name || '',
          role_label: row.role_label || '',
          scene_want: row.scene_want || '',
          tactic: row.tactic || '',
          leverage_notes: row.leverage_notes || '',
          risk_notes: row.risk_notes || '',
          current_state: row.scene_current_state || row.current_state || '',
        }));
        state.sceneEditDraft = null;
        state.ui.sceneEditorOpen = false;
        render(true);
        status('Scene fields saved.', 'ok');
        return;
      }
      case 'toggle-scene-picker': state.ui.scenePickerOpen = !state.ui.scenePickerOpen; render(true); return;
      case 'set-active': {
        if (!state.sceneId) { status('Choose a scene first.', 'bad'); return; }
        const form = new FormData();
        form.append('csrf_token', BOOT.csrfToken);
        form.append('action', 'set_active_scene');
        form.append('scene_id', String(state.sceneId));
        const response = await fetch('../admin-api.php', { method: 'POST', body: form, redirect: 'manual' });
        if (!response.ok && response.type !== 'opaqueredirect') {
          throw new Error(`Set active failed (HTTP ${response.status}).`);
        }
        status(`Active scene set: ${scene()?.title || 'selected scene'}.`, 'ok');
        state.activeSceneId = state.sceneId;
        render(true);
        return;
      }
      case 'toggle-view': state.ui.viewOpen = !state.ui.viewOpen; render(true); return;
      case 'close-view': state.ui.viewOpen = false; render(true); return;
      case 'toggle-all': {
        const next = !(state.ui.showLocks && state.ui.showHeadings && state.ui.showAddLine);
        state.ui.showLocks = next; state.ui.showHeadings = next; state.ui.showAddLine = next;
        render(true); return;
      }
      case 'add-exchange': {
        const key = $('[data-a="add-exchange-recipe"]', root)?.value || '';
        await createDraft(key);
        return;
      }
      case 'toggle-card': ui.cardOpen = !ui.cardOpen; render(true); return;
      case 'toggle-setup': ui.setupOpen = !ui.setupOpen; render(true); return;
      case 'toggle-fields': ui.fieldsOpen = !ui.fieldsOpen; render(true); return;
      case 'toggle-beats': ui.beatsOpen = !ui.beatsOpen; render(true); return;
      case 'toggle-dialog-toolbar': ui.toolbarOpen = !ui.toolbarOpen; render(true); return;
      case 'toggle-ex-view': ui.viewOpen = !ui.viewOpen; render(true); return;
      case 'add-speaker': {
        const used = visibleSlots(bundle, ui);
        const nextSlot = ['A', 'B', 'C', 'D'].find((slot) => !used.includes(slot));
        if (nextSlot) { ui.extraSlots.push(nextSlot); render(true); }
        return;
      }
      case 'remove-speaker': {
        const slot = target.dataset.slot;
        ui.extraSlots = ui.extraSlots.filter((item) => item !== slot);
        if (bundle.draft.speaker_map?.[slot]) { delete bundle.draft.speaker_map[slot]; await saveMeta(draftId); }
        render(true);
        return;
      }
      case 'save-ex': {
        await saveBeats(draftId, beatsPayload(state.bundles.get(draftId)), false);
        const fresh = state.bundles.get(draftId);
        const beats = activeBeats(fresh);
        if (beats.length && beats.every((beat) => String(beat.adapted_beat || '').trim())) {
          state.bundles.set(draftId, await api('promote', { draft_id: draftId }));
          const data = await api('list', { scene_id: state.sceneId });
          state.drafts = data.drafts || [];
          state.stack = data.stack || [];
          status('Exchange saved and synchronized to the scene stack.', 'ok');
        } else {
          status('Beat plan saved.', 'ok');
        }
        ui.saveFlash = true;
        render(true);
        window.setTimeout(() => { ui.saveFlash = false; render(); }, 1600);
        return;
      }
      case 'remap': {
        const fresh = await api('load', { draft_id: draftId });
        state.bundles.set(draftId, await syncLoadedSpeakersAndBeatsFromDialogue(fresh));
        render(true);
        status('Exchange speakers remapped from dialogue.', 'ok');
        return;
      }
      case 'ai-adapt': {
        if (!activeBeats(bundle).length) { status('Add beats before adapting.', 'bad'); return; }
        launchAi('exchange_draft.beats', 'Adapt complete exchange beat plan', draftAiContext(bundle, false), { type: 'beats', draftId });
        return;
      }
      case 'ai-build': {
        const missing = activeBeats(bundle).find((beat) => !Number(beat.is_locked) && !String(lineByBeatKey(bundle, beat.beat_key)?.body || '').trim());
        if (missing) { status('Add dialogue lines before building beats from lines.', 'bad'); return; }
        const synced = await syncBeatSpeakersFromDialogue(draftId);
        if (!synced) return;
        launchAi('exchange_draft.lines_to_beats', 'Build original and adapted beats from dialogue lines', linesToBeatsAiContext(synced), { type: 'lines_to_beats', draftId });
        return;
      }
      case 'recipe': {
        const fresh = await api('load', { draft_id: draftId });
        launchAi('exchange_draft.generalize', 'Generalize exchange as recipe', draftAiContext(fresh), { type: 'generalize', draftId });
        return;
      }
      case 'draft-field-ai': {
        const field = target.dataset.field || '';
        if (!field) return;
        launchAi('exchange_draft.field', 'Rewrite exchange field', exchangeFieldAiContext(bundle, field), { type: 'draft_field', draftId, field });
        return;
      }
      case 'generate-dialog': await generateDialogueFor([draftId], 'Generate exchange dialogue'); return;
      case 'add-line': await insertBeat(draftId, '', 1); return;
      case 'select-beat': ui.selectedBeatKey = ui.selectedBeatKey === beatKey ? '' : beatKey; render(true); return;
      case 'beat-above': await insertBeat(draftId, beatKey, 0); return;
      case 'beat-below': await insertBeat(draftId, beatKey, 1); return;
      case 'beat-up': await moveBeat(draftId, beatKey, -1); return;
      case 'beat-down': await moveBeat(draftId, beatKey, 1); return;
      case 'beat-archive': await archiveBeat(draftId, beatKey); return;
      case 'line-delete': await archiveBeat(draftId, beatKey); return;
      case 'beat-ai': {
        const beat = activeBeats(bundle).find((item) => item.beat_key === beatKey);
        if (beat && Number(beat.is_locked)) { status('Unlock the beat before adapting it.', 'bad'); return; }
        const context = draftAiContext(bundle, false);
        context.selected_beat_key = beatKey;
        launchAi('exchange_draft.beat', 'Rewrite selected adapted beat', context, { type: 'beat', draftId, beatKey });
        return;
      }
      case 'beat-line-to-beats': {
        const lineText = String(lineByBeatKey(bundle, beatKey)?.body || '').trim();
        if (!lineText) { status('Add a dialogue line before deriving beats from it.', 'bad'); return; }
        const synced = await syncBeatSpeakersFromDialogue(draftId);
        if (!synced) return;
        launchAi('exchange_draft.line_to_beats', 'Derive beats from selected dialogue line', lineToBeatsAiContext(synced, beatKey, lineText), { type: 'line_to_beats', draftId, beatKey });
        return;
      }
      case 'beat-adapted-to-structural': {
        const beat = activeBeats(bundle).find((item) => item.beat_key === beatKey);
        if (!beat) return;
        if (Number(beat.is_locked)) { status('Unlock the beat before deriving structural text from it.', 'bad'); return; }
        if (!String(beat.adapted_beat || '').trim()) { status('Add an adapted beat before deriving the structural beat.', 'bad'); return; }
        launchAi('exchange_draft.adapted_to_structural', 'Derive structural beat from adapted beat', adaptedToStructuralAiContext(bundle, beatKey), { type: 'adapted_to_structural', draftId, beatKey });
        return;
      }
      case 'beat-gen-line':
      case 'line-regen': {
        const line = lineByBeatKey(bundle, beatKey);
        if (line && Number(line.is_locked)) { status('Unlock the line before regenerating it.', 'bad'); return; }
        const context = draftAiContext(bundle);
        context.selected_beat_key = beatKey;
        launchAi('exchange_draft.line', 'Regenerate selected dialogue line', context, { type: 'line', draftId, beatKey });
        return;
      }
      case 'toggle-expand': ui.expandedKey = ui.expandedKey === beatKey ? '' : beatKey; if (ui.expandedKey !== beatKey) ui.moreKey = ''; render(true); return;
      case 'toggle-more': ui.moreKey = ui.moreKey === beatKey ? '' : beatKey; render(true); return;
      case 'line-prev': await cycleLineVersion(draftId, beatKey, 'prev'); return;
      case 'line-next': await cycleLineVersion(draftId, beatKey, 'next'); return;
      case 'line-cycle': await cycleLineVersion(draftId, beatKey, 'cycle'); return;
      case 'line-lock-btn': await toggleLineLock(draftId, beatKey); return;
      default:
    }
  }

  function bind() {
    root.addEventListener('click', (event) => {
      const actionTarget = event.target.closest('[data-a]');
      if (!actionTarget || !root.contains(actionTarget)) return;
      const action = actionTarget.dataset.a;
      if (!action) return;
      if (['scene', 'speaker', 'beat-slot', 'beat-lock', 'line-lock', 'lock-all', 'line-slot', 'view-locks', 'view-headings', 'view-addline', 'view-hidedialog', 'ex-view-dialog', 'ex-view-structural', 'ex-view-adapted'].includes(action)) { event.stopPropagation(); return; }
      // Prevent container toggles from firing when an inner control was clicked.
      const stopHolder = event.target.closest('[data-a-stop], [data-in]');
      if (stopHolder && !stopHolder.contains(actionTarget) && actionTarget.contains(stopHolder)) return;
      event.stopPropagation();
      handleAction(action, actionTarget, event).catch((error) => status(error.message, 'bad'));
    });

    root.addEventListener('change', (event) => {
      const target = event.target;
      const action = target.dataset.a;
      const draftId = draftIdOf(target);
      const bundle = draftId ? state.bundles.get(draftId) : null;
      const beatKey = beatKeyOf(target);
      (async () => {
        if (action === 'scene') {
          await chooseScene(Number(target.value || 0));
          return;
        }
        if (action === 'scene-version') { target.value = 'current'; return; }
        if (action === 'view-locks') { state.ui.showLocks = target.checked; render(true); return; }
        if (action === 'view-headings') { state.ui.showHeadings = target.checked; render(true); return; }
        if (action === 'view-addline') { state.ui.showAddLine = target.checked; render(true); return; }
        if (action === 'view-hidedialog') { state.ui.hideDialog = target.checked; render(true); return; }
        if (!bundle) return;
        if (action === 'ex-view-dialog') { exUi(draftId).showDialog = target.checked; render(true); return; }
        if (action === 'ex-view-structural') { exUi(draftId).showStructural = target.checked; render(true); return; }
        if (action === 'ex-view-adapted') { exUi(draftId).showAdapted = target.checked; render(true); return; }
        if (action === 'speaker') {
          const slot = target.dataset.slot;
          const name = target.value;
          if (!bundle.draft.speaker_map) bundle.draft.speaker_map = {};
          if (name) bundle.draft.speaker_map[slot] = { name, voice: characterByName(name)?.voice || '' };
          else delete bundle.draft.speaker_map[slot];
          await saveMeta(draftId);
          return;
        }
        if (action === 'beat-slot') {
          const beat = activeBeats(bundle).find((item) => item.beat_key === beatKey);
          if (beat) { beat.speaker_slot = normalizedSlot(target.value); await saveBeats(draftId, beatsPayload(bundle), false); }
          return;
        }
        if (action === 'beat-lock') {
          const beat = activeBeats(bundle).find((item) => item.beat_key === beatKey);
          if (beat) { beat.is_locked = target.checked ? 1 : 0; await saveBeats(draftId, beatsPayload(bundle), false); }
          return;
        }
        if (action === 'line-lock') { await toggleLineLock(draftId, beatKey); return; }
        if (action === 'line-slot') {
          const slot = normalizedSlot(target.value);
          const line = lineByBeatKey(bundle, beatKey);
          if (!line || !slot) return;
          await saveLine(draftId, beatKey, { text: line.body, speaker_slot: slot, speaker: speakerNameForSlot(bundle, slot) || slot });
          return;
        }
        if (action === 'lock-all') {
          const lines = bundle.lines || [];
          if (!lines.length) { render(); return; }
          const lock = target.checked;
          const updated = await api('save_lines', {
            draft_id: draftId,
            lines: lines.map((line) => ({ beat_key: line.beat_key, speaker_slot: line.speaker_slot, speaker: line.speaker, text: line.body, locked: lock })),
            source_type: 'manual',
          });
          state.bundles.set(draftId, updated);
          render();
        }
      })().catch((error) => status(error.message, 'bad'));
    });

    root.addEventListener('input', (event) => {
      const target = event.target;
      const field = target.dataset.in;
      const sceneField = target.dataset.sceneField;
      const sceneCharacterField = target.dataset.sceneCharacterField;
      if (sceneField) {
        if (!state.sceneEditDraft) state.sceneEditDraft = editableScene(scene());
        state.sceneEditDraft[sceneField] = target.value;
        return;
      }
      if (sceneCharacterField) {
        if (!state.sceneEditDraft) state.sceneEditDraft = editableScene(scene());
        const index = Number(target.dataset.charIndex || -1);
        const characters = state.sceneEditDraft.characters || [];
        if (index >= 0 && characters[index]) {
          characters[index][sceneCharacterField] = sceneCharacterField === 'character_id' ? Number(target.value || 0) : target.value;
          if (sceneCharacterField === 'character_id') {
            const selected = BOOT.characters.find((item) => Number(item.id) === Number(target.value || 0));
            characters[index].name = selected?.name || '';
            render(true);
          }
        }
        return;
      }
      if (!field) return;
      const draftId = draftIdOf(target);
      const bundle = draftId ? state.bundles.get(draftId) : null;
      if (!bundle) return;
      const beatKey = beatKeyOf(target);
      if (field === 'title') { bundle.draft.title = target.value; scheduleMeta(draftId); return; }
      if (field === 'instructions') { bundle.draft.user_instructions = target.value; scheduleMeta(draftId); return; }
      if (field === 'object') { bundle.draft.object_context = target.value; scheduleMeta(draftId); return; }
      if (field.startsWith('exchange-field-')) {
        setExchangeField(bundle, field.replace(/^exchange-field-/, ''), target.value);
        scheduleMeta(draftId);
        return;
      }
      const beat = activeBeats(bundle).find((item) => item.beat_key === beatKey);
      if (field === 'beat-original' && beat) { beat.original_beat = target.value; scheduleBeats(draftId); return; }
      if (field === 'beat-adapted' && beat) {
        if (Number(beat.is_locked)) { status('Unlock the beat before editing the adapted text.', 'bad'); return; }
        beat.adapted_beat = target.value; scheduleBeats(draftId); return;
      }
      if (field === 'beat-line' || field === 'line-text') {
        const line = lineByBeatKey(bundle, beatKey);
        if (line) line.body = target.value;
        else if (bundle.lines) bundle.lines.push({ beat_key: beatKey, speaker_slot: beat?.speaker_slot || '', speaker: speakerNameForSlot(bundle, beat?.speaker_slot || ''), body: target.value, is_locked: 0, version_count: 1, versions: [] });
        scheduleLine(draftId, beatKey);
        return;
      }
    });

    root.addEventListener('focusout', () => {
      window.setTimeout(() => {
        if (state.pendingRender) {
          const active = document.activeElement;
          if (!(active && root.contains(active) && ['TEXTAREA', 'INPUT'].includes(active.tagName))) render(true);
        }
      }, 80);
    });

    $('[data-dw-ai-target]').addEventListener('input', async (event) => {
      if (!state.aiPending) return;
      const pending = state.aiPending;
      state.aiPending = null;
      try {
        status('Validating AI Assist result...', 'busy');
        await applyAiResult(parseAiJson(event.target.value), pending);
      } catch (error) { status(error.message, 'bad'); }
    });

    $$('[data-dw-review-close]').forEach((button) => button.addEventListener('click', () => { $('[data-dw-recipe-review]').hidden = true; }));
    $('[data-dw-save-generalized]').addEventListener('click', async () => {
      try {
        const result = await api('save_generalized_recipe', {
          title: $('[data-dw-generalized-title]').value,
          use_for: $('[data-dw-generalized-use]').value,
          beats: $$('[data-generalized-beat]').map((field) => field.value),
        });
        const raw = JSON.parse(result.beats_json || '[]');
        BOOT.recipes.push({ key: `template:${result.id}`, kind: 'template', id: Number(result.id), title: result.title, summary: result.use_for || '', beats: raw.map((beat) => typeof beat === 'object' ? (beat.label || beat.beat || '') : String(beat)) });
        BOOT.recipes.sort((a, b) => a.title.localeCompare(b.title));
        $('[data-dw-recipe-review]').hidden = true;
        status(`Reusable recipe "${result.title}" saved.`, 'ok');
      } catch (error) { status(error.message, 'bad'); }
    });
  }

  window.NbbDialogueWriterRows = {
    getRow(draftId, beatKey) {
      const bundle = state.bundles.get(Number(draftId));
      return {
        beat: activeBeats(bundle).find((item) => item.beat_key === beatKey) || null,
        line: lineByBeatKey(bundle, beatKey),
      };
    },
    replaceBundle(draftId, bundle) {
      state.bundles.set(Number(draftId), bundle);
      render(true);
      return bundle;
    },
    cancelPending(draftId, beatKey = '') {
      const id = Number(draftId);
      const prefixes = beatKey ? [`beats:${id}`, `line:${id}:${beatKey}`] : [`beats:${id}`, `line:${id}:`];
      Array.from(state.timers.keys()).forEach((key) => {
        if (!prefixes.some((prefix) => key === prefix || (!beatKey && key.startsWith(prefix)))) return;
        clearTimeout(state.timers.get(key));
        state.timers.delete(key);
      });
    },
    async refreshDraft(draftId) {
      const bundle = await api('load', { draft_id: Number(draftId) });
      state.bundles.set(Number(draftId), bundle);
      render(true);
      return bundle;
    },
    async rowAction(draftId, beatKey, action) {
      if (action === 'move-up') await moveBeat(draftId, beatKey, -1);
      else if (action === 'move-down') await moveBeat(draftId, beatKey, 1);
      else if (action === 'insert-above') await insertBeat(draftId, beatKey, 0);
      else if (action === 'insert-below') await insertBeat(draftId, beatKey, 1);
      else if (action === 'archive') await archiveBeat(draftId, beatKey);
      else throw new Error('Unknown exchange row action.');
      return state.bundles.get(Number(draftId));
    },
  };

  bind();
  const initialSceneId = (() => {
    try {
      const stored = Number(window.localStorage.getItem(SCENE_STORAGE_KEY) || 0);
      if (stored && BOOT.scenes.some((item) => Number(item.id) === stored)) return stored;
    } catch (_error) {}
    return 0;
  })();
  if (initialSceneId) {
    chooseScene(initialSceneId).catch((error) => {
      status(error.message, 'bad');
      render(true);
    });
  } else {
    render(true);
  }
})();
