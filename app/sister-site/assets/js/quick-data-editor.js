(() => {
  'use strict';

  class QuickDataEditor {
    constructor(root, options) {
      this.root = root;
      this.options = options;
      this.sceneId = Number(options.sceneId || 0);
      this.focusedDraftId = Number(options.focusedDraftId || 0);
      this.endpoint = options.endpoint;
      this.csrfToken = options.csrfToken;
      this.bootstrap = null;
      this.treeResult = null;
      this.expanded = new Set([
        'scene',
        'scene.writing_style',
        'scene.writing_style.active_rule_set',
        'scene.bible',
        'scene.exchange_plan',
        'scene.exchange_plan.exchanges.*',
      ]);
      this.query = '';
      this.editableOnly = false;
      this.showArchived = false;
      this.activeEdit = null;
      this.savedPath = '';
      this.lastUndo = null;
      this.renderShell();
      this.bind();
      this.start().catch((error) => this.setStatus(error.message, 'danger'));
    }

    renderShell() {
      this.root.className = 'quick-data-editor';
      this.root.innerHTML = `
        <div class="quick-data-status" data-quick-status role="status"></div>
        <div class="quick-data-controls">
          <label class="field quick-data-scene">Scene
            <select data-quick-scene></select>
          </label>
          <label class="quick-data-search"><span class="sr-only">Search story data</span><input type="search" data-quick-search placeholder="Search labels, values, and sources..."></label>
          <label class="quick-data-filter"><input type="checkbox" data-quick-editable-only> Editable fields only</label>
          <label class="quick-data-filter"><input type="checkbox" data-quick-show-archived> Show archived canon</label>
          <button type="button" class="btn primary" data-quick-add-canon>Add canon variable</button>
          <button type="button" class="btn" data-quick-undo disabled>Undo last change</button>
          <button type="button" class="btn" data-quick-expand>Expand all</button>
          <button type="button" class="btn" data-quick-collapse>Collapse all</button>
          <button type="button" class="btn" data-quick-refresh>Refresh</button>
        </div>
        <section class="quick-canon-form" data-quick-canon-form hidden aria-labelledby="quick-canon-form-title"></section>
        <div class="quick-data-summary">
          <span data-quick-binding>Current scene</span>
          <span data-quick-count></span>
          <span class="quick-data-save-hint">Save confirms one field at a time</span>
        </div>
        <div class="quick-data-warnings" data-quick-warnings></div>
        <div class="quick-data-tree" data-quick-tree role="tree" aria-label="Editable story data tree"></div>`;
    }

    bind() {
      this.root.querySelector('[data-quick-scene]').addEventListener('change', async (event) => {
        if (!this.canLeaveEdit()) {
          event.target.value = String(this.sceneId);
          return;
        }
        this.sceneId = Number(event.target.value || 0);
        this.focusedDraftId = 0;
        this.activeEdit = null;
        this.clearUndo();
        this.closeCanonForm();
        await this.loadTree(true);
        window.history.replaceState({}, '', `quick-data-editor.php?scene_id=${encodeURIComponent(this.sceneId)}`);
      });
      this.root.querySelector('[data-quick-search]').addEventListener('input', (event) => {
        this.query = event.target.value.trim().toLowerCase();
        this.renderTree();
      });
      this.root.querySelector('[data-quick-editable-only]').addEventListener('change', (event) => {
        this.editableOnly = event.target.checked;
        this.renderTree();
      });
      this.root.querySelector('[data-quick-show-archived]').addEventListener('change', async (event) => {
        if (!this.canLeaveEdit()) {
          event.target.checked = this.showArchived;
          return;
        }
        this.showArchived = event.target.checked;
        await this.loadTree(false);
      });
      this.root.querySelector('[data-quick-expand]').addEventListener('click', () => {
        this.walk(this.treeResult?.tree, (node) => {
          if (node.kind === 'branch') this.expanded.add(node.path);
        });
        this.renderTree();
      });
      this.root.querySelector('[data-quick-collapse]').addEventListener('click', () => {
        if (!this.canLeaveEdit()) return;
        this.expanded.clear();
        this.renderTree();
      });
      this.root.querySelector('[data-quick-refresh]').addEventListener('click', () => {
        if (this.canLeaveEdit()) this.loadTree(false);
      });
      this.root.querySelector('[data-quick-add-canon]').addEventListener('click', () => {
        if (!this.canLeaveEdit()) return;
        this.openCanonForm();
      });
      this.root.querySelector('[data-quick-undo]').addEventListener('click', () => this.undoLastChange());
      window.addEventListener('beforeunload', (event) => {
        if (this.activeEdit && this.editChanged()) {
          event.preventDefault();
          event.returnValue = '';
        }
      });
    }

    async request(payload) {
      const response = await fetch(this.endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf_token: this.csrfToken, ...payload }),
      });
      const json = await response.json().catch(() => ({}));
      if (!response.ok || !json.ok) throw new Error(json.error || `Quick Data Editor failed (HTTP ${response.status}).`);
      return json.data;
    }

    async start() {
      this.setStatus('Loading live story data...', 'loading');
      this.bootstrap = await this.request({ action: 'bootstrap', scene_id: this.sceneId || null });
      this.sceneId = this.sceneId || Number(this.bootstrap.active_scene_id || 0);
      this.renderSceneOptions();
      await this.loadTree(true);
    }

    renderSceneOptions() {
      const select = this.root.querySelector('[data-quick-scene]');
      select.replaceChildren();
      (this.bootstrap.scenes || []).forEach((scene) => {
        const prefix = [scene.act_number ? `Act ${scene.act_number}` : '', scene.scene_number ? `Scene ${scene.scene_number}` : ''].filter(Boolean).join(' · ');
        const option = new Option(`${prefix ? `${prefix} · ` : ''}${scene.title}`, String(scene.id));
        option.selected = Number(scene.id) === this.sceneId;
        select.append(option);
      });
    }

    openCanonForm() {
      const form = this.root.querySelector('[data-quick-canon-form]');
      form.hidden = false;
      form.replaceChildren();
      const title = document.createElement('h2');
      title.id = 'quick-canon-form-title';
      title.textContent = 'Add canon variable';
      const hint = document.createElement('p');
      hint.className = 'help-text';
      hint.textContent = 'Archive removes a variable from live AI context without deleting it. To stack values, keep the same subject and key, then use “Add + stack next”.';
      const fields = document.createElement('div');
      fields.className = 'form-grid quick-canon-fields';
      const selectField = (labelText, name, options, selected = '') => {
        const label = document.createElement('label');
        label.className = 'field';
        label.append(`${labelText}`);
        const select = document.createElement('select');
        select.name = name;
        options.forEach((option) => select.append(new Option(option.label, option.value)));
        select.value = selected;
        label.append(select);
        return { label, control: select };
      };
      const inputField = (labelText, name, type = 'text') => {
        const label = document.createElement('label');
        label.className = 'field';
        label.append(`${labelText}`);
        const input = document.createElement(type === 'textarea' ? 'textarea' : 'input');
        input.name = name;
        if (type === 'textarea') {
          input.rows = 5;
        } else {
          input.type = type;
        }
        label.append(input);
        return { label, control: input };
      };
      const config = this.bootstrap?.canon_form || {};
      const scope = selectField('Scope', 'scope', [
        { value: 'global', label: 'Global project' },
        { value: 'current_scene', label: 'Current scene only' },
      ]);
      const entityType = selectField('Entity type', 'entity_type', (config.entity_types || []).map((value) => ({ value, label: value })));
      const character = selectField('Character', 'entity_id', [
        { value: '', label: 'Choose a character' },
        ...(config.characters || []).map((item) => ({ value: String(item.id), label: item.name })),
      ]);
      const entityName = inputField('Subject / entity name', 'entity_name');
      const key = inputField('Canon key', 'item_key');
      const value = inputField('Canon value', 'item_value', 'textarea');
      const status = selectField('Status', 'status', (config.statuses || []).map((item) => ({ value: item, label: item })), 'active');
      const priority = selectField('Priority', 'priority', (config.priorities || []).map((item) => ({ value: String(item), label: String(item) })), '5');
      character.label.hidden = true;
      const updateSubjectControl = () => {
        const isCharacter = entityType.control.value === 'character';
        character.label.hidden = !isCharacter;
        entityName.label.hidden = isCharacter;
        character.control.required = isCharacter;
        entityName.control.required = !isCharacter;
      };
      entityType.control.addEventListener('change', updateSubjectControl);
      updateSubjectControl();
      [scope, entityType, character, entityName, key, value, status, priority].forEach((field) => fields.append(field.label));
      const actions = document.createElement('div');
      actions.className = 'toolbar';
      const cancel = document.createElement('button');
      cancel.type = 'button';
      cancel.className = 'btn';
      cancel.textContent = 'Cancel';
      cancel.addEventListener('click', () => {
        this.closeCanonForm();
      });
      const create = document.createElement('button');
      create.type = 'button';
      create.className = 'btn primary';
      create.textContent = 'Add variable';
      create.addEventListener('click', () => this.createCanon(create, false));
      const stack = document.createElement('button');
      stack.type = 'button';
      stack.className = 'btn';
      stack.textContent = 'Add + stack next';
      stack.addEventListener('click', () => this.createCanon(stack, true));
      actions.append(cancel, create, stack);
      form.append(title, hint, fields, actions);
      entityType.control.focus();
    }

    closeCanonForm() {
      const form = this.root.querySelector('[data-quick-canon-form]');
      if (!form) return;
      form.hidden = true;
      form.replaceChildren();
    }

    async loadTree(resetExpansion) {
      if (!this.sceneId) {
        this.setStatus('Create a scene before using the quick editor.', 'danger');
        return;
      }
      try {
        this.setStatus('Refreshing current values...', 'loading');
        this.treeResult = await this.request({
          action: 'tree',
          scene_id: this.sceneId,
          focused_draft_id: this.focusedDraftId || null,
          include_archived: this.showArchived,
        });
        if (resetExpansion) this.primeExpansion();
        this.renderSummary();
        this.renderTree();
        this.setStatus('Live values ready. Choose Edit beside any writable field.', 'success');
      } catch (error) {
        this.setStatus(error.message, 'danger');
      }
    }

    primeExpansion() {
      this.expanded = new Set([
        'scene',
        'scene.writing_style',
        'scene.writing_style.active_rule_set',
        'scene.bible',
        'scene.exchange_plan',
        'scene.exchange_plan.exchanges.*',
      ]);
      const firstExchange = (this.treeResult?.tree?.children || [])
        .flatMap((node) => node.path === 'scene.exchange_plan' ? (node.children || []) : [])
        .flatMap((node) => node.path === 'scene.exchange_plan.exchanges.*' ? (node.children || []) : [])[0];
      if (firstExchange) {
        this.expanded.add(firstExchange.path);
        this.expanded.add(`${firstExchange.path}.fields`);
      }
    }

    renderSummary() {
      const binding = this.treeResult?.binding || {};
      const stats = this.treeResult?.stats || {};
      this.root.querySelector('[data-quick-binding]').textContent = `Editing: ${binding.scene_title || 'Current scene'}`;
      this.root.querySelector('[data-quick-count]').textContent = `${stats.editable_count || 0} editable of ${stats.field_count || 0} fields`;
      const warnings = this.root.querySelector('[data-quick-warnings]');
      warnings.replaceChildren();
      (this.treeResult?.warnings || []).forEach((message) => {
        const item = document.createElement('p');
        item.textContent = message;
        warnings.append(item);
      });
    }

    walk(node, callback) {
      if (!node) return;
      callback(node);
      (node.children || []).forEach((child) => this.walk(child, callback));
    }

    nodeMatches(node) {
      const text = `${node.label || ''} ${node.value || ''} ${node.source || ''} ${node.path || ''}`.toLowerCase();
      const ownMatches = !this.query || text.includes(this.query);
      if (node.kind === 'field') return ownMatches && (!this.editableOnly || node.editable);
      const childMatches = (node.children || []).some((child) => this.nodeMatches(child));
      if (this.editableOnly) return childMatches;
      return ownMatches || childMatches;
    }

    renderTree() {
      const container = this.root.querySelector('[data-quick-tree]');
      container.replaceChildren();
      if (!this.treeResult?.tree) {
        container.textContent = 'No story data is available.';
        return;
      }
      const append = (node, depth) => {
        if (!this.nodeMatches(node)) return;
        if (node.kind === 'field') {
          container.append(this.renderLeaf(node, depth));
          return;
        }
        const branch = document.createElement('section');
        branch.className = 'quick-tree-branch';
        branch.dataset.path = node.path;
        branch.setAttribute('role', 'treeitem');
        branch.setAttribute('aria-level', String(depth + 1));
        const header = document.createElement('div');
        header.className = 'quick-tree-branch-head';
        header.style.setProperty('--tree-depth', String(depth));
        const disclosure = document.createElement('button');
        disclosure.type = 'button';
        disclosure.className = 'context-disclosure';
        const open = this.expanded.has(node.path) || Boolean(this.query);
        disclosure.textContent = open ? '−' : '+';
        disclosure.setAttribute('aria-expanded', String(open));
        disclosure.setAttribute('aria-label', `${open ? 'Collapse' : 'Expand'} ${node.label}`);
        const label = document.createElement('button');
        label.type = 'button';
        label.className = 'quick-tree-branch-label';
        label.textContent = node.label;
        const badge = document.createElement('span');
        badge.className = `context-badge is-${node.status || 'available'}`;
        badge.textContent = node.status || 'available';
        const source = document.createElement('span');
        source.className = 'context-source';
        source.textContent = node.source || '';
        const toggle = () => {
          if (!this.canLeaveEdit()) return;
          if (this.expanded.has(node.path)) this.expanded.delete(node.path);
          else this.expanded.add(node.path);
          this.renderTree();
        };
        disclosure.addEventListener('click', toggle);
        label.addEventListener('click', toggle);
        header.append(disclosure, label, badge, source);
        if (node.canon?.item_id && node.canon.status !== 'deprecated') {
          const archive = document.createElement('button');
          archive.type = 'button';
          archive.className = 'btn danger quick-tree-archive';
          archive.textContent = 'Archive';
          archive.setAttribute('aria-label', `Archive ${node.label}`);
          archive.addEventListener('click', (event) => {
            event.stopPropagation();
            this.archiveCanon(node, archive);
          });
          header.append(archive);
        }
        branch.append(header);
        container.append(branch);
        if (open) (node.children || []).forEach((child) => append(child, depth + 1));
      };
      append(this.treeResult.tree, 0);
      if (!container.children.length) {
        const empty = document.createElement('p');
        empty.className = 'quick-data-empty';
        empty.textContent = 'No fields match the current filters.';
        container.append(empty);
      }
    }

    renderLeaf(node, depth) {
      const item = document.createElement('article');
      item.className = `quick-tree-leaf${node.path === this.savedPath ? ' is-saved' : ''}`;
      item.dataset.path = node.path;
      item.setAttribute('role', 'treeitem');
      item.setAttribute('aria-level', String(depth + 1));
      item.style.setProperty('--tree-depth', String(depth));
      const header = document.createElement('header');
      header.className = 'quick-tree-leaf-head';
      const heading = document.createElement('div');
      const label = document.createElement('strong');
      label.textContent = node.label;
      const source = document.createElement('span');
      source.className = 'quick-tree-source';
      source.textContent = node.source || 'stored value';
      heading.append(label, source);
      const actions = document.createElement('div');
      actions.className = 'quick-tree-leaf-actions';
      const status = document.createElement('span');
      status.className = `context-badge is-${node.status || 'available'}`;
      status.textContent = node.status || 'available';
      const edit = document.createElement('button');
      edit.type = 'button';
      edit.className = 'btn quick-tree-edit';
      edit.textContent = node.editable ? 'Edit' : 'Read only';
      edit.disabled = !node.editable;
      edit.setAttribute('aria-label', `Edit ${node.label}`);
      edit.addEventListener('click', () => this.openEdit(node, item));
      actions.append(status, edit);
      header.append(heading, actions);
      const value = document.createElement('div');
      value.className = `quick-tree-value${String(node.value || '').trim() ? '' : ' is-empty'}`;
      value.textContent = String(node.value || '').trim() ? node.value : '(empty)';
      item.append(header, value);
      return item;
    }

    async createCanon(button, keepForStacking) {
      const form = this.root.querySelector('[data-quick-canon-form]');
      if (!form || button.disabled) return;
      const read = (name) => form.querySelector(`[name="${name}"]`);
      const entityType = read('entity_type').value;
      const entityId = entityType === 'character' ? read('entity_id').value : '';
      const entityName = entityType === 'character' ? '' : read('entity_name').value.trim();
      const canon = {
        scope: read('scope').value,
        entity_type: entityType,
        entity_id: entityId || null,
        entity_name: entityName,
        item_key: read('item_key').value.trim(),
        item_value: read('item_value').value.trim(),
        status: read('status').value,
        priority: read('priority').value,
      };
      if (!canon.item_key || !canon.item_value || (entityType === 'character' && !canon.entity_id)) {
        this.setStatus('Choose a character when needed, then provide a canon key and value.', 'danger');
        return;
      }
      button.disabled = true;
      this.setStatus('Adding canon variable...', 'loading');
      try {
        const result = await this.request({
          action: 'create_canon',
          scene_id: this.sceneId,
          focused_draft_id: this.focusedDraftId || null,
          include_archived: this.showArchived,
          canon,
        });
        this.treeResult = result.tree_result;
        this.expanded.add('scene');
        this.expanded.add('scene.bible');
        this.expanded.add('scene.bible.canon.*');
        this.expanded.add(result.created.path);
        this.renderSummary();
        this.renderTree();
        this.setUndo(result.undo);
        this.setStatus(`${result.created.label} added.`, 'success');
        if (keepForStacking) {
          read('item_value').value = '';
          read('item_value').focus();
        } else {
          this.closeCanonForm();
        }
      } catch (error) {
        this.setStatus(error.message, 'danger');
      } finally {
        button.disabled = false;
      }
    }

    async archiveCanon(node, button) {
      const label = node.label || 'this canon variable';
      if (!window.confirm(`Archive “${label}”? It will be removed from live AI context, but kept as a deprecated revision that you can restore later.`)) return;
      button.disabled = true;
      this.setStatus(`Archiving ${label}...`, 'loading');
      try {
        const result = await this.request({
          action: 'archive_canon',
          scene_id: this.sceneId,
          focused_draft_id: this.focusedDraftId || null,
          include_archived: this.showArchived,
          canon_item_id: node.canon.item_id,
          expected_status: node.canon.status,
        });
        this.treeResult = result.tree_result;
        this.renderSummary();
        this.renderTree();
        this.setUndo(result.undo);
        this.setStatus(`${result.archived.label} archived. Change its status from deprecated to restore it.`, 'success');
      } catch (error) {
        button.disabled = false;
        this.setStatus(error.message, 'danger');
      }
    }

    openEdit(node, item) {
      if (!this.canLeaveEdit()) return;
      this.activeEdit = { node, item, control: null };
      this.setNavigationDisabled(true);
      item.classList.add('is-editing');
      const editor = document.createElement('div');
      editor.className = 'quick-tree-editor';
      const control = this.makeControl(node);
      this.activeEdit.control = control;
      const help = document.createElement('p');
      help.className = 'help-text';
      help.textContent = node.edit?.save_note || 'Updates this stored value.';
      const actions = document.createElement('div');
      actions.className = 'toolbar quick-tree-editor-actions';
      const cancel = document.createElement('button');
      cancel.type = 'button';
      cancel.className = 'btn';
      cancel.textContent = 'Cancel';
      cancel.addEventListener('click', () => this.cancelEdit());
      const save = document.createElement('button');
      save.type = 'button';
      save.className = 'btn primary';
      save.textContent = 'Save field';
      save.addEventListener('click', () => this.saveEdit(save));
      actions.append(cancel, save);
      editor.append(control, help, actions);
      editor.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
          event.preventDefault();
          this.cancelEdit();
        } else if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
          event.preventDefault();
          this.saveEdit(save);
        }
      });
      item.append(editor);
      control.focus();
      item.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    makeControl(node) {
      const type = node.edit?.input_type || 'textarea';
      let control;
      if (type === 'select') {
        control = document.createElement('select');
        (node.edit.options || []).forEach((value) => control.append(new Option(value || '(none)', value)));
        control.value = node.value || '';
      } else if (type === 'checkbox') {
        control = document.createElement('input');
        control.type = 'checkbox';
        control.checked = String(node.value).toLowerCase() === 'yes';
      } else if (type === 'textarea') {
        control = document.createElement('textarea');
        control.rows = Math.max(4, Math.min(14, Math.ceil(String(node.value || '').length / 75)));
        control.value = node.value || '';
      } else {
        control = document.createElement('input');
        control.type = type === 'number' ? 'number' : 'text';
        if (type === 'number') control.step = 'any';
        control.value = node.value || '';
      }
      control.className = 'quick-tree-control';
      control.setAttribute('aria-label', `New value for ${node.label}`);
      return control;
    }

    controlValue() {
      if (!this.activeEdit?.control) return '';
      return this.activeEdit.control.type === 'checkbox' ? this.activeEdit.control.checked : this.activeEdit.control.value;
    }

    editChanged() {
      if (!this.activeEdit) return false;
      const original = this.activeEdit.node.value || '';
      if (this.activeEdit.control.type === 'checkbox') return this.activeEdit.control.checked !== (String(original).toLowerCase() === 'yes');
      return this.activeEdit.control.value !== original;
    }

    canLeaveEdit() {
      if (!this.activeEdit) return true;
      if (this.editChanged() && !window.confirm('Discard the unsaved field change?')) return false;
      this.cancelEdit();
      return true;
    }

    cancelEdit() {
      if (!this.activeEdit) return;
      const editButton = this.activeEdit.item.querySelector('.quick-tree-edit');
      this.activeEdit.item.querySelector('.quick-tree-editor')?.remove();
      this.activeEdit.item.classList.remove('is-editing');
      this.activeEdit = null;
      this.setNavigationDisabled(false);
      editButton?.focus();
    }

    async saveEdit(button) {
      if (!this.activeEdit || button.disabled) return;
      const { node } = this.activeEdit;
      button.disabled = true;
      this.activeEdit.control.disabled = true;
      this.setStatus(`Saving ${node.label}...`, 'loading');
      try {
        const result = await this.request({
          action: 'save',
          scene_id: this.sceneId,
          focused_draft_id: this.focusedDraftId || null,
          include_archived: this.showArchived,
          path: node.path,
          expected_value: node.value || '',
          value: this.controlValue(),
        });
        this.treeResult = result.tree_result;
        this.savedPath = result.saved.path;
        this.activeEdit = null;
        this.setNavigationDisabled(false);
        this.setUndo(result.undo);
        this.renderSummary();
        this.renderTree();
        this.setStatus(`${result.saved.label} saved.`, 'success');
        const saved = this.root.querySelector(`[data-path="${this.cssEscape(result.saved.path)}"]`);
        saved?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        window.setTimeout(() => {
          this.savedPath = '';
          saved?.classList.remove('is-saved');
        }, 1800);
      } catch (error) {
        button.disabled = false;
        if (this.activeEdit?.control) this.activeEdit.control.disabled = false;
        this.setStatus(error.message, 'danger');
        this.activeEdit?.control?.focus();
      }
    }

    setNavigationDisabled(disabled) {
      [
        '[data-quick-scene]',
        '[data-quick-search]',
        '[data-quick-editable-only]',
        '[data-quick-show-archived]',
        '[data-quick-add-canon]',
        '[data-quick-undo]',
        '[data-quick-expand]',
        '[data-quick-collapse]',
        '[data-quick-refresh]',
      ].forEach((selector) => {
        const control = this.root.querySelector(selector);
        if (control) control.disabled = disabled || (selector === '[data-quick-undo]' && !this.lastUndo);
      });
      this.root.querySelectorAll('[data-quick-canon-form] button, [data-quick-canon-form] input, [data-quick-canon-form] select, [data-quick-canon-form] textarea').forEach((control) => {
        control.disabled = disabled;
      });
    }

    setUndo(undo) {
      this.lastUndo = undo && undo.action ? undo : null;
      const button = this.root.querySelector('[data-quick-undo]');
      if (!button) return;
      button.disabled = !this.lastUndo;
      button.textContent = this.lastUndo ? `Undo: ${this.lastUndo.label}` : 'Undo last change';
    }

    clearUndo() {
      this.setUndo(null);
    }

    async undoLastChange() {
      if (!this.lastUndo || !this.canLeaveEdit()) return;
      const undo = this.lastUndo;
      const button = this.root.querySelector('[data-quick-undo]');
      if (button) button.disabled = true;
      this.setStatus(`Undoing ${undo.label}...`, 'loading');
      try {
        const payload = {
          action: undo.action,
          scene_id: this.sceneId,
          focused_draft_id: this.focusedDraftId || null,
          include_archived: Boolean(undo.include_archived || this.showArchived),
        };
        if (undo.action === 'save') {
          payload.path = undo.path;
          payload.expected_value = undo.expected_value;
          payload.value = undo.value;
        } else if (undo.action === 'archive_canon') {
          payload.canon_item_id = undo.canon_item_id;
          payload.expected_status = undo.expected_status;
        } else {
          throw new Error('This change cannot be undone here.');
        }
        const result = await this.request(payload);
        this.clearUndo();
        this.treeResult = result.tree_result;
        await this.loadTree(false);
        this.setStatus(`${undo.label} restored.`, 'success');
      } catch (error) {
        if (button) button.disabled = false;
        this.setStatus(error.message, 'danger');
      }
    }

    cssEscape(value) {
      return window.CSS?.escape ? window.CSS.escape(String(value)) : String(value).replace(/["\\]/g, '\\$&');
    }

    setStatus(message, tone = '') {
      const status = this.root.querySelector('[data-quick-status]');
      status.textContent = message || '';
      status.className = `quick-data-status${tone ? ` is-${tone}` : ''}`;
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-quick-data-editor]');
    const options = window.NBB_QUICK_DATA_EDITOR;
    if (!root || !options) return;
    root._quickDataEditor = new QuickDataEditor(root, options);
  });
})();
