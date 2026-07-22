(() => {
  'use strict';

  const DEFAULT_CONFIG = () => ({
    schema_version: 1,
    root: 'current_scene',
    include_paths: [],
    exclude_paths: [],
    dialogue: { line_limit_per_exchange: 5 },
  });

  const matches = (pattern, path) => {
    const patternParts = String(pattern).split('.');
    const pathParts = String(path).split('.');
    if (patternParts.length > pathParts.length) return false;
    return patternParts.every((part, index) => part === '*' || part === pathParts[index]);
  };

  const specificity = (path) => {
    const parts = String(path).split('.');
    return (parts.length * 100) + parts.filter((part) => part !== '*').length;
  };

  const selectedBy = (path, config) => {
    let value = false;
    let score = -1;
    [['include_paths', true], ['exclude_paths', false]].forEach(([key, included]) => {
      (config[key] || []).forEach((rule) => {
        if (!matches(rule, path)) return;
        const candidate = specificity(rule);
        if (candidate > score || (candidate === score && !included)) {
          value = included;
          score = candidate;
        }
      });
    });
    return value;
  };

  const cloneConfig = (config) => {
    const source = config && typeof config === 'object' ? config : DEFAULT_CONFIG();
    return {
      schema_version: 1,
      root: 'current_scene',
      include_paths: Array.from(new Set(Array.isArray(source.include_paths) ? source.include_paths.map(String) : [])),
      exclude_paths: Array.from(new Set(Array.isArray(source.exclude_paths) ? source.exclude_paths.map(String) : [])),
      dialogue: {
        line_limit_per_exchange: Math.max(1, Math.min(20, Number(source.dialogue?.line_limit_per_exchange) || 5)),
      },
    };
  };

  class DynamicContextBuilder {
    constructor(root, options = {}) {
      this.root = root;
      this.options = options;
      this.endpoint = options.endpoint || window.NBB_AI_ASSIST?.endpoints?.contextTemplates || '';
      this.csrfToken = options.csrfToken || window.NBB_AI_ASSIST?.csrfToken || '';
      this.compact = Boolean(options.compact);
      this.sceneId = Number(options.sceneId || 0);
      this.focusedDraftId = Number(options.focusedDraftId || 0);
      this.templateId = Number(options.templateId || 0);
      this.templateVersion = 0;
      this.config = DEFAULT_CONFIG();
      this.bootstrap = null;
      this.treeResult = null;
      this.packet = null;
      this.expanded = new Set(['scene', 'scene.exchange_plan', 'scene.exchange_plan.exchanges.*']);
      this.query = '';
      this.dirty = false;
      this.previewTimer = 0;
      this.renderShell();
      this.bind();
      this.load(options).catch((error) => this.setStatus(error.message, 'danger'));
    }

    renderShell() {
      this.root.className = `context-builder${this.compact ? ' is-compact' : ''}`;
      this.root.innerHTML = `
        <div class="context-builder-status" data-context-status role="status"></div>
        <section class="context-builder-settings" aria-label="Context template settings">
          <label class="field context-template-picker">Template
            <select data-context-template></select>
          </label>
          <label class="field context-scene-picker">Scene binding
            <select data-context-scene></select>
          </label>
          <span class="context-binding" data-context-binding>Current scene</span>
          <label class="field context-line-limit">Dialogue lines per exchange
            <input type="number" min="1" max="20" step="1" value="5" data-context-line-limit>
          </label>
        </section>
        <details class="context-template-details" open>
          <summary>Template details and versioning</summary>
          <div class="context-template-fields">
            <label class="field">Name<input maxlength="190" data-context-name placeholder="e.g. Scene pressure + exchange recipe"></label>
            <label class="field">Description<textarea rows="2" maxlength="1000" data-context-description></textarea></label>
            <label class="field">Version note<input maxlength="255" data-context-change-note placeholder="What changed in this version?"></label>
            <div class="toolbar context-template-actions">
              <button type="button" class="btn primary" data-context-save>Save as template</button>
              <button type="button" class="btn danger" data-context-archive>Archive</button>
              <a class="btn" data-context-full-page target="_blank" rel="noopener">Edit full template page</a>
            </div>
          </div>
        </details>
        <div class="context-builder-toolbar" aria-label="Tree controls">
          <label class="context-search"><span class="sr-only">Search context fields</span><input type="search" data-context-search placeholder="Search fields and sources..."></label>
          <button type="button" class="btn" data-context-expand-selected>Expand selected</button>
          <button type="button" class="btn" data-context-collapse>Collapse all</button>
          <button type="button" class="btn" data-context-select-all>Select all</button>
          <button type="button" class="btn" data-context-clear>Clear</button>
        </div>
        <div class="context-builder-grid">
          <section class="context-tree-panel" aria-labelledby="context-tree-heading">
            <header class="context-panel-head"><h2 id="context-tree-heading">Available context</h2><span data-context-selection-count>0 selected</span></header>
            <div class="context-tree" data-context-tree role="tree" aria-label="Scene context fields"></div>
          </section>
          <aside class="context-packet-panel" aria-labelledby="context-packet-heading">
            <header class="context-panel-head"><h2 id="context-packet-heading">Packet preview</h2><button type="button" class="btn" data-context-preview>Refresh</button></header>
            <div class="context-packet-stats" data-context-stats></div>
            <div class="context-warnings" data-context-warnings></div>
            <pre class="context-packet-json" data-context-packet aria-label="Resolved context packet"></pre>
            <button type="button" class="btn primary context-use-button" data-context-use>Use for this AI run</button>
          </aside>
        </div>`;

      if (!this.compact) {
        this.root.querySelector('[data-context-use]').hidden = !this.options.onUse;
        this.root.querySelector('[data-context-full-page]').hidden = true;
      } else {
        this.root.querySelector('.context-scene-picker').hidden = true;
      }
    }

    bind() {
      this.root.querySelector('[data-context-template]').addEventListener('change', (event) => this.chooseTemplate(Number(event.target.value || 0)));
      this.root.querySelector('[data-context-scene]').addEventListener('change', (event) => {
        this.sceneId = Number(event.target.value || 0);
        this.dirty = true;
        this.loadTree();
      });
      this.root.querySelector('[data-context-line-limit]').addEventListener('change', (event) => {
        event.target.value = String(Math.max(1, Math.min(20, Number(event.target.value) || 5)));
        this.config.dialogue.line_limit_per_exchange = Number(event.target.value);
        this.markDirty();
      });
      this.root.querySelector('[data-context-search]').addEventListener('input', (event) => {
        this.query = event.target.value.trim().toLowerCase();
        this.renderTree();
      });
      this.root.querySelector('[data-context-expand-selected]').addEventListener('click', () => this.expandSelected());
      this.root.querySelector('[data-context-collapse]').addEventListener('click', () => { this.expanded.clear(); this.renderTree(); });
      this.root.querySelector('[data-context-select-all]').addEventListener('click', () => {
        this.config.include_paths = ['scene'];
        this.config.exclude_paths = [];
        this.markDirty();
      });
      this.root.querySelector('[data-context-clear]').addEventListener('click', () => {
        this.config.include_paths = [];
        this.config.exclude_paths = [];
        this.markDirty();
      });
      this.root.querySelector('[data-context-preview]').addEventListener('click', () => this.preview());
      this.root.querySelector('[data-context-save]').addEventListener('click', () => this.save());
      this.root.querySelector('[data-context-archive]').addEventListener('click', () => this.archive());
      this.root.querySelector('[data-context-use]').addEventListener('click', () => this.use());
    }

    async request(payload) {
      if (!this.endpoint) throw new Error('Context template endpoint is not configured.');
      const response = await fetch(this.endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': this.csrfToken },
        body: JSON.stringify({ csrf_token: this.csrfToken, ...payload }),
      });
      const json = await response.json().catch(() => ({}));
      if (!response.ok || !json.ok) throw new Error(json.error || `Context request failed (HTTP ${response.status}).`);
      return json.data;
    }

    async load(overrides = {}) {
      if (overrides.sceneId) this.sceneId = Number(overrides.sceneId);
      if (overrides.focusedDraftId) this.focusedDraftId = Number(overrides.focusedDraftId);
      if (overrides.templateId !== undefined) this.templateId = Number(overrides.templateId || 0);
      this.setStatus('Loading context presets...', 'loading');
      this.bootstrap = await this.request({ action: 'bootstrap', scene_id: this.sceneId || '' });
      this.sceneId = this.sceneId || Number(this.bootstrap.active_scene_id || 0);
      this.renderSelectors();
      this.chooseTemplate(this.templateId, false);
      if (overrides.selectionConfig && typeof overrides.selectionConfig === 'object') {
        this.config = cloneConfig(overrides.selectionConfig);
        this.dirty = true;
        this.root.querySelector('[data-context-line-limit]').value = String(this.config.dialogue.line_limit_per_exchange);
      }
      await this.loadTree();
    }

    renderSelectors() {
      const sceneSelect = this.root.querySelector('[data-context-scene]');
      sceneSelect.replaceChildren();
      (this.bootstrap.scenes || []).forEach((scene) => {
        const option = document.createElement('option');
        option.value = String(scene.id);
        option.textContent = [scene.act_number ? `Act ${scene.act_number}` : '', scene.scene_number ? `Scene ${scene.scene_number}` : '', scene.title].filter(Boolean).join(' · ');
        option.selected = Number(scene.id) === this.sceneId;
        sceneSelect.append(option);
      });
      const templateSelect = this.root.querySelector('[data-context-template]');
      templateSelect.replaceChildren(new Option('New one-off selection', ''));
      (this.bootstrap.templates || []).forEach((template) => {
        const version = template.current_version?.version_number || template.current_version_number || 1;
        templateSelect.append(new Option(`${template.name} · v${version}`, String(template.id)));
      });
      templateSelect.value = this.templateId ? String(this.templateId) : '';
    }

    chooseTemplate(templateId, reloadTree = true) {
      this.templateId = Number(templateId || 0);
      const template = (this.bootstrap?.templates || []).find((item) => Number(item.id) === this.templateId);
      this.templateVersion = Number(template?.current_version?.version_number || template?.current_version_number || 0);
      this.config = cloneConfig(template?.current_version?.config || this.bootstrap?.defaults || DEFAULT_CONFIG());
      this.root.querySelector('[data-context-template]').value = this.templateId ? String(this.templateId) : '';
      this.root.querySelector('[data-context-name]').value = template?.name || '';
      this.root.querySelector('[data-context-description]').value = template?.description || '';
      this.root.querySelector('[data-context-change-note]').value = '';
      this.root.querySelector('[data-context-line-limit]').value = String(this.config.dialogue.line_limit_per_exchange);
      this.root.querySelector('[data-context-archive]').disabled = !template;
      this.root.querySelector('[data-context-full-page]').href = `context-presets.php?scene_id=${encodeURIComponent(this.sceneId)}${template ? `&template_id=${encodeURIComponent(template.id)}` : ''}`;
      this.dirty = false;
      if (reloadTree) this.loadTree();
    }

    async loadTree() {
      if (!this.sceneId) {
        this.setStatus('Create or choose a scene before building context.', 'danger');
        return;
      }
      try {
        this.setStatus('Resolving the current scene tree...', 'loading');
        this.treeResult = await this.request({
          action: 'tree',
          scene_id: this.sceneId,
          focused_draft_id: this.focusedDraftId || null,
        });
        this.root.querySelector('[data-context-binding]').textContent = `Bound to current scene: ${this.treeResult.binding.scene_title}`;
        this.renderTree();
        await this.preview();
        this.setStatus('Context tree ready.', 'success');
      } catch (error) {
        this.setStatus(error.message, 'danger');
      }
    }

    visibleNode(node) {
      if (!this.query) return true;
      const own = `${node.label || ''} ${node.source || ''} ${node.path || ''}`.toLowerCase().includes(this.query);
      return own || (node.children || []).some((child) => this.visibleNode(child));
    }

    leafPaths(node) {
      if (node.kind === 'field') return [node.path];
      return (node.children || []).flatMap((child) => this.leafPaths(child));
    }

    selectionState(node) {
      const leaves = this.leafPaths(node);
      const count = leaves.filter((path) => selectedBy(path, this.config)).length;
      return { checked: leaves.length > 0 && count === leaves.length, indeterminate: count > 0 && count < leaves.length, count, total: leaves.length };
    }

    renderTree() {
      const container = this.root.querySelector('[data-context-tree]');
      container.replaceChildren();
      if (!this.treeResult?.tree) {
        container.textContent = 'No context tree is available.';
        return;
      }
      const appendNode = (node, depth) => {
        if (!this.visibleNode(node)) return;
        const item = document.createElement('div');
        item.className = `context-tree-item is-${node.kind}`;
        item.setAttribute('role', 'treeitem');
        item.setAttribute('aria-level', String(depth + 1));
        const row = document.createElement('div');
        row.className = 'context-tree-row';
        row.style.setProperty('--tree-depth', String(depth));
        const children = node.children || [];
        const disclosure = document.createElement('button');
        disclosure.type = 'button';
        disclosure.className = 'context-disclosure';
        disclosure.textContent = children.length ? (this.expanded.has(node.path) ? '−' : '+') : '·';
        disclosure.disabled = !children.length;
        disclosure.setAttribute('aria-label', `${this.expanded.has(node.path) ? 'Collapse' : 'Expand'} ${node.label}`);
        disclosure.setAttribute('aria-expanded', String(this.expanded.has(node.path)));
        disclosure.addEventListener('click', () => {
          if (this.expanded.has(node.path)) this.expanded.delete(node.path);
          else this.expanded.add(node.path);
          this.renderTree();
        });
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.className = 'context-checkbox';
        const state = this.selectionState(node);
        checkbox.checked = state.checked;
        checkbox.indeterminate = state.indeterminate;
        checkbox.disabled = state.total === 0;
        checkbox.setAttribute('aria-label', `Include ${node.label} and its children`);
        checkbox.addEventListener('change', () => this.setSelection(node.path, !state.checked));
        const label = document.createElement('button');
        label.type = 'button';
        label.className = 'context-node-label';
        label.textContent = node.label;
        label.addEventListener('click', () => disclosure.click());
        const status = document.createElement('span');
        status.className = `context-badge is-${node.status || 'available'}`;
        status.textContent = node.status || 'available';
        const source = document.createElement('span');
        source.className = 'context-source';
        source.textContent = node.source || '';
        row.append(disclosure, checkbox, label, status, source);
        item.append(row);
        if (node.kind === 'field' && state.checked) {
          const textarea = document.createElement('textarea');
          textarea.className = 'context-leaf-value';
          textarea.readOnly = true;
          textarea.rows = Math.max(2, Math.min(8, Math.ceil(String(node.value || '').length / 70)));
          textarea.value = node.value || '(empty)';
          textarea.setAttribute('aria-label', `${node.label} preview`);
          item.append(textarea);
        }
        container.append(item);
        if (children.length && (this.expanded.has(node.path) || this.query)) {
          children.forEach((child) => appendNode(child, depth + 1));
        }
      };
      appendNode(this.treeResult.tree, 0);
      const allLeaves = this.leafPaths(this.treeResult.tree);
      const selected = allLeaves.filter((path) => selectedBy(path, this.config)).length;
      this.root.querySelector('[data-context-selection-count]').textContent = `${selected} of ${allLeaves.length} fields selected`;
    }

    setSelection(path, include) {
      ['include_paths', 'exclude_paths'].forEach((key) => {
        this.config[key] = this.config[key].filter((rule) => rule !== path && !matches(path, rule));
      });
      const target = include ? 'include_paths' : 'exclude_paths';
      this.config[target].push(path);
      this.markDirty();
    }

    markDirty() {
      this.dirty = true;
      this.packet = null;
      this.renderTree();
      window.clearTimeout(this.previewTimer);
      this.previewTimer = window.setTimeout(() => this.preview(), 180);
    }

    expandSelected() {
      if (!this.treeResult?.tree) return;
      const visit = (node, ancestors) => {
        if (node.kind === 'field' && selectedBy(node.path, this.config)) ancestors.forEach((path) => this.expanded.add(path));
        (node.children || []).forEach((child) => visit(child, [...ancestors, node.path]));
      };
      visit(this.treeResult.tree, []);
      this.renderTree();
    }

    payloadForSelection() {
      if (this.templateId && !this.dirty) {
        return { template_id: this.templateId, template_version: this.templateVersion || null };
      }
      return { config: cloneConfig(this.config) };
    }

    async preview() {
      if (!this.sceneId) return null;
      try {
        this.packet = await this.request({
          action: 'preview',
          scene_id: this.sceneId,
          focused_draft_id: this.focusedDraftId || null,
          ...this.payloadForSelection(),
        });
        this.renderPacket();
        return this.packet;
      } catch (error) {
        this.packet = null;
        this.renderPacket(error.message);
        return null;
      }
    }

    renderPacket(error = '') {
      const stats = this.root.querySelector('[data-context-stats]');
      const warnings = this.root.querySelector('[data-context-warnings]');
      const output = this.root.querySelector('[data-context-packet]');
      stats.replaceChildren();
      warnings.replaceChildren();
      const values = this.packet?.stats || {};
      [
        ['Fields', values.field_count || 0],
        ['Exchanges', values.exchange_count || 0],
        ['Dialogue lines', values.dialogue_line_count || 0],
        ['Est. tokens', values.estimated_tokens || 0],
      ].forEach(([label, value]) => {
        const item = document.createElement('span');
        item.innerHTML = `<strong>${value}</strong><small>${label}</small>`;
        stats.append(item);
      });
      (error ? [error] : (this.packet?.warnings || [])).forEach((message) => {
        const item = document.createElement('p');
        item.textContent = message;
        warnings.append(item);
      });
      output.textContent = this.packet ? JSON.stringify(this.packet, null, 2) : 'Select at least one available field to build a packet.';
      this.root.querySelector('[data-context-use]').disabled = !this.packet?.usable;
    }

    async save() {
      const name = this.root.querySelector('[data-context-name]').value.trim();
      if (!name) {
        this.setStatus('Enter a template name before saving.', 'danger');
        this.root.querySelector('[data-context-name]').focus();
        return;
      }
      try {
        this.setStatus(this.templateId ? 'Saving a new immutable version...' : 'Saving template...', 'loading');
        const result = await this.request({
          action: 'save',
          template_id: this.templateId || null,
          name,
          description: this.root.querySelector('[data-context-description]').value,
          change_note: this.root.querySelector('[data-context-change-note]').value,
          config: cloneConfig(this.config),
        });
        this.bootstrap.templates = result.templates || [];
        this.templateId = Number(result.template.id);
        this.renderSelectors();
        this.chooseTemplate(this.templateId, false);
        this.renderTree();
        await this.preview();
        this.setStatus(`Saved ${result.template.name} as version ${result.template.current_version_number}.`, 'success');
      } catch (error) {
        this.setStatus(error.message, 'danger');
      }
    }

    async archive() {
      if (!this.templateId) return;
      const template = (this.bootstrap.templates || []).find((item) => Number(item.id) === this.templateId);
      if (!window.confirm(`Archive “${template?.name || 'this context template'}”? Prior versions remain stored.`)) return;
      try {
        const result = await this.request({ action: 'archive', template_id: this.templateId });
        this.bootstrap.templates = result.templates || [];
        this.templateId = 0;
        this.renderSelectors();
        this.chooseTemplate(0, false);
        this.renderTree();
        await this.preview();
        this.setStatus('Template archived. Its version history was preserved.', 'success');
      } catch (error) {
        this.setStatus(error.message, 'danger');
      }
    }

    async use() {
      const packet = this.packet || await this.preview();
      if (!packet?.usable) {
        this.setStatus('Select at least one available value before using this packet.', 'danger');
        return;
      }
      const selection = this.templateId && !this.dirty
        ? { context_template_id: this.templateId, context_template_version: this.templateVersion }
        : { context_selection: cloneConfig(this.config) };
      this.options.onUse?.({ selection, packet, config: cloneConfig(this.config) });
      this.setStatus('This context packet will be used for the next AI run.', 'success');
    }

    setStatus(message, tone = '') {
      const status = this.root.querySelector('[data-context-status]');
      status.textContent = message || '';
      status.className = `context-builder-status${tone ? ` is-${tone}` : ''}`;
    }
  }

  window.NbbDynamicContext = {
    mount(root, options) {
      if (!root) throw new Error('A context builder mount point is required.');
      if (root._dynamicContextBuilder) {
        root._dynamicContextBuilder.options = { ...root._dynamicContextBuilder.options, ...(options || {}) };
        root._dynamicContextBuilder.endpoint = options?.endpoint || root._dynamicContextBuilder.endpoint;
        root._dynamicContextBuilder.csrfToken = options?.csrfToken || root._dynamicContextBuilder.csrfToken;
        root._dynamicContextBuilder.load(options || {}).catch((error) => root._dynamicContextBuilder.setStatus(error.message, 'danger'));
        return root._dynamicContextBuilder;
      }
      root._dynamicContextBuilder = new DynamicContextBuilder(root, options);
      return root._dynamicContextBuilder;
    },
  };

  document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-context-presets-page]');
    if (!root) return;
    const page = window.NBB_CONTEXT_PRESETS_PAGE || {};
    window.NbbDynamicContext.mount(root, {
      sceneId: page.sceneId,
      templateId: page.templateId,
      endpoint: window.NBB_AI_ASSIST?.endpoints?.contextTemplates,
      csrfToken: window.NBB_AI_ASSIST?.csrfToken,
    });
  });
})();
