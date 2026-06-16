(function () {
  const searchInput = document.querySelector('[data-help-search]');
  const filterButtons = Array.from(document.querySelectorAll('[data-help-filter]'));
  const items = Array.from(document.querySelectorAll('[data-help-item]'));
  const countNode = document.querySelector('[data-help-count]');
  const emptyNode = document.querySelector('[data-help-empty]');
  const toast = document.getElementById('toast');
  let activeCategory = 'all';

  function normalize(value) {
    return String(value || '').trim().toLowerCase();
  }

  function showToast(message) {
    if (!toast) return;
    toast.textContent = message;
    toast.classList.add('visible');
    setTimeout(() => toast.classList.remove('visible'), 1500);
  }

  function itemMatches(item, query) {
    const category = item.getAttribute('data-category') || '';
    const search = item.getAttribute('data-search') || '';
    const categoryOk = activeCategory === 'all' || category === activeCategory;
    const searchOk = query === '' || search.includes(query);
    return categoryOk && searchOk;
  }

  function applyFilters() {
    const query = normalize(searchInput ? searchInput.value : '');
    let visibleFeatures = 0;
    let anyVisible = false;
    items.forEach((item) => {
      const matches = itemMatches(item, query);
      item.hidden = !matches;
      if (matches) {
        anyVisible = true;
        if (item.classList.contains('feature-card')) visibleFeatures += 1;
      }
    });
    if (countNode) countNode.textContent = String(visibleFeatures);
    if (emptyNode) emptyNode.hidden = anyVisible;
  }

  filterButtons.forEach((button) => {
    button.addEventListener('click', () => {
      activeCategory = button.getAttribute('data-help-filter') || 'all';
      filterButtons.forEach((other) => other.classList.toggle('is-active', other === button));
      applyFilters();
    });
  });

  if (searchInput) {
    searchInput.addEventListener('input', applyFilters);
  }

  document.querySelectorAll('[data-help-expand]').forEach((button) => {
    button.addEventListener('click', () => {
      const shouldOpen = button.getAttribute('data-help-expand') === 'open';
      document.querySelectorAll('.feature-card:not([hidden]) details').forEach((details) => {
        details.open = shouldOpen;
      });
    });
  });

  document.querySelectorAll('[data-help-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
      const text = button.getAttribute('data-help-copy') || '';
      const originalText = button.textContent;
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
      button.textContent = 'Copied';
      button.classList.add('is-copied');
      showToast('Copied prompt.');
      setTimeout(() => {
        button.textContent = originalText;
        button.classList.remove('is-copied');
      }, 1200);
    });
  });

  applyFilters();
})();
