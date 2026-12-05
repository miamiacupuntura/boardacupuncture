(() => {
  const languageLink = document.querySelector('[data-map-language]');
  const tools = document.querySelector('[data-map-tools]');
  const search = tools.querySelector('[data-map-search]');
  const total = document.querySelector('[data-map-count]');
  const empty = document.querySelector('[data-map-empty]');
  const branches = [...document.querySelectorAll('[data-category]')].map(element => ({
    element,
    key: element.dataset.category,
    name: element.querySelector('[data-category-name]').textContent,
    count: element.querySelector('[data-category-count]'),
    items: [...element.querySelectorAll('li')],
  }));

  const url = new URL(location.href);
  const language = url.searchParams.get('lang');
  if ((language === 'en' || language === 'es') && language !== document.documentElement.lang) {
    const destination = new URL(languageLink.href);
    destination.search = url.search;
    destination.hash = url.hash;
    location.replace(destination);
    return;
  }

  const normalized = value => value.toLowerCase().normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '').trim();
  const selected = url.searchParams.get('category');
  search.value = url.searchParams.get('q') || '';

  function refresh() {
    const query = normalized(search.value);
    let matches = 0;
    for (const branch of branches) {
      const categoryMatches = normalized(branch.name).includes(query);
      let count = 0;
      for (const item of branch.items) {
        const visible = categoryMatches || normalized(item.textContent).includes(query);
        item.hidden = !visible;
        if (visible) count++;
      }
      branch.element.hidden = count === 0;
      branch.element.open = query ? count > 0 : selected === branch.key;
      branch.count.textContent = String(count);
      matches += count;
    }
    total.textContent = String(matches);
    empty.hidden = matches !== 0;

    if (query) url.searchParams.set('q', search.value.trim());
    else url.searchParams.delete('q');
    if (url.href !== location.href) history.replaceState(null, '', url);
    const alternate = new URL(languageLink.href);
    alternate.search = url.search;
    alternate.searchParams.set('lang', document.documentElement.lang === 'es' ? 'en' : 'es');
    languageLink.href = alternate.href;
  }

  tools.hidden = false;
  search.addEventListener('input', refresh);
  refresh();
})();
