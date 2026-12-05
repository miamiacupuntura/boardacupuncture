(function () {
  'use strict';

  const catalogLink = document.querySelector('[data-family-catalog-link]');
  if (catalogLink) {
    const url = new URL(window.location.href);
    if (url.hash === '#family-catalog' || url.searchParams.has('q') || url.searchParams.has('category')) {
      const catalogUrl = new URL(catalogLink.href);
      catalogUrl.search = url.search;
      window.location.replace(catalogUrl);
    }
    return;
  }

  const search = document.querySelector('[data-comparison-search]');
  const filters = [...document.querySelectorAll('[data-filter]')];
  const cards = [...document.querySelectorAll('.comparison-card')];
  const grid = document.querySelector('[data-comparison-grid]');
  const count = document.querySelector('[data-visible-count]');
  const empty = document.querySelector('[data-comparison-empty]');
  const categoryMode = Boolean(document.querySelector('[data-comparison-filter-mode="categories"]'));
  const languageLink = categoryMode ? document.querySelector('[data-filter-language]') : null;
  const pageParams = new URLSearchParams(window.location.search);
  const requestedCategory = categoryMode ? pageParams.get('category') : null;
  let activeFilter = requestedCategory && filters.some(button => button.dataset.filter === requestedCategory)
    ? requestedCategory : 'all';

  if (search) {
    search.value = pageParams.get('q') || '';
  }

  function normalise(value) {
    return String(value || '').toLocaleLowerCase().normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '').replace(/\s+/g, ' ').trim();
  }

  function alphabeticalTitle(card) {
    const heading = card.querySelector('h3');
    return normalise(heading ? heading.textContent : card.textContent)
      .replace(/^[^a-z0-9]+/, '');
  }

  function compareCards(first, second) {
    const firstSequence = Number(first.dataset.sequence);
    const secondSequence = Number(second.dataset.sequence);
    const hasSequence = first.hasAttribute('data-sequence') && second.hasAttribute('data-sequence');

    if (hasSequence && Number.isFinite(firstSequence) && Number.isFinite(secondSequence)) {
      return firstSequence - secondSequence;
    }

    return alphabeticalTitle(first).localeCompare(
      alphabeticalTitle(second),
      'en',
      {numeric: true, sensitivity: 'base'}
    );
  }

  if (grid) {
    cards.sort(compareCards).forEach(card => grid.appendChild(card));
  }

  function refresh() {
    const query = normalise(search ? search.value : '');
    let visible = 0;
    cards.forEach(card => {
      const cardFilters = categoryMode ? (card.dataset.categories || '').split(' ') : [card.dataset.type];
      const typeMatches = activeFilter === 'all' || cardFilters.includes(activeFilter);
      const searchable = normalise(card.dataset.search + ' ' + card.textContent);
      const textMatches = !query || (categoryMode
        ? query.split(' ').every(term => searchable.includes(term))
        : searchable.includes(query));
      card.hidden = !(typeMatches && textMatches);
      if (!card.hidden) {
        visible++;
      }
    });
    if (count) {
      count.textContent = String(visible);
    }
    if (empty) {
      empty.hidden = visible !== 0;
    }
  }

  function updateSearchUrl() {
    const url = new URL(window.location.href);
    const query = search?.value.trim();
    if (query) url.searchParams.set('q', query);
    else url.searchParams.delete('q');
    if (categoryMode) {
      if (activeFilter === 'all') url.searchParams.delete('category');
      else url.searchParams.set('category', activeFilter);
    }
    history.replaceState(null, '', url);
    updateLanguageLink(url);
  }

  function updateLanguageLink(url) {
    if (!languageLink) return;
    const alternate = new URL(languageLink.href);
    for (const key of ['q', 'category']) {
      const value = url.searchParams.get(key);
      if (value) alternate.searchParams.set(key, value);
      else alternate.searchParams.delete(key);
    }
    languageLink.href = alternate.href;
  }

  filters.forEach(button => {
    if (categoryMode) button.setAttribute('aria-pressed', String(button.dataset.filter === activeFilter));
    button.addEventListener('click', () => {
      activeFilter = button.dataset.filter || 'all';
      filters.forEach(candidate => {
        candidate.setAttribute('aria-pressed', candidate === button ? 'true' : 'false');
      });
      if (categoryMode) updateSearchUrl();
      refresh();
    });
  });
  if (search) {
    search.addEventListener('input', () => {
      updateSearchUrl();
      refresh();
    });
  }
  if (categoryMode) updateSearchUrl();
  refresh();
})();
