(function () {
  const toast = document.getElementById('toast');
  function showToast(text) {
    if (!toast) return;
    toast.textContent = text;
    toast.classList.add('visible');
    setTimeout(() => toast.classList.remove('visible'), 1600);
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
    dialogueEditor.querySelectorAll('[data-dialogue-row]').forEach(updateStageDirectionState);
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
      updateStageDirectionState(row);
      focusDialogueLine(row);
    }
    addDialogueLineButton.addEventListener('click', () => addDialogueLine('end'));
    dialogueEditor.addEventListener('click', (event) => {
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
