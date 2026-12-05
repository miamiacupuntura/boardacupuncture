(() => {
  const filters = document.querySelector('.origin-filters');
  const buttons = [...filters.querySelectorAll('[data-origin-filter]')];
  const status = document.querySelector('[data-origin-status]');
  const language = document.querySelector('[data-origin-language]');
  const alternate = new URL(language.href);
  const mineralHash = '#audio-review-mineral';

  function show(origin) {
    for (const button of buttons) {
      const active = button.dataset.originFilter === origin;
      button.setAttribute('aria-pressed', String(active));
      document.getElementById(button.getAttribute('aria-controls')).hidden = !active;
      if (active) status.textContent = button.textContent;
    }
    alternate.hash = origin === 'mineral' ? mineralHash : origin === 'animal' ? '#origin-animal' : '';
    language.href = alternate.href;
  }

  function showLinkedOrigin() {
    if (location.hash === mineralHash || location.hash === '#origin-mineral') show('mineral');
    else if (location.hash === '#origin-animal') show('animal');
    else show('plant');
  }

  for (const button of buttons) {
    button.addEventListener('click', () => {
      if (location.hash) history.replaceState(null, '', location.pathname + location.search);
      show(button.dataset.originFilter);
    });
  }
  filters.hidden = false;
  showLinkedOrigin();
  window.addEventListener('hashchange', showLinkedOrigin);
})();
