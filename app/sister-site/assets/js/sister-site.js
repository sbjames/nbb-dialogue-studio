(function () {
  function showToast(text) {
    const toast = document.getElementById('toast');
    if (!toast) return;
    toast.textContent = text;
    toast.classList.add('visible');
    setTimeout(() => toast.classList.remove('visible'), 1600);
  }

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
})();
