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
    function focusDialogueLine(row) {
      const textarea = row ? row.querySelector('textarea') : null;
      if (textarea) {
        autoSizeTextarea(textarea);
        textarea.focus();
      }
    }
    function addDialogueLine(position, anchor) {
      const row = buildDialogueLine();
      if (anchor && position === 'above') {
        anchor.before(row);
      } else if (anchor && position === 'below') {
        anchor.after(row);
      } else {
        dialogueEditor.append(row);
      }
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
        const idInput = row.querySelector('input[name$="[id]"]');
        const deleteInput = row.querySelector('[data-delete-input]');
        if (idInput && idInput.value !== 'new' && deleteInput) {
          deleteInput.value = '1';
          row.classList.add('is-deleted');
        } else {
          row.remove();
        }
      }
    });
    if (nextDialogueIndex === 0) {
      addDialogueLine('end');
    }
  }
  document.querySelectorAll('[data-dialogue-editor]').forEach(setupDialogueEditor);
})();
