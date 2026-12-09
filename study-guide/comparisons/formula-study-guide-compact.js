(() => {
  const script = document.currentScript;
  const root = document.body;
  if (!script || !root) return;

  const params = new URLSearchParams(location.search);
  const spanish = /^es(?:-|$)/i.test(params.get('ui') || params.get('lang') || document.documentElement.lang);
  const singleHerbs = location.pathname.endsWith('/single-herbs-study-guide.php');
  const herbList = location.pathname.endsWith('/single-herbs-list.php');
  const inlineHerbReader = singleHerbs && script.hasAttribute('data-single-herbs-reader');
  const reviewTopic = herbList ? 'single-herbs-list' : (singleHerbs ? 'single-herbs' : 'formulas-categories');
  if (!inlineHerbReader) {
    const style = document.createElement('link');
    style.rel = 'stylesheet';
    style.href = new URL('formula-study-guide-compact.css?v=12', script.src).href;
    document.head.append(style);
  }

  const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .replace(/\s+/g, ' ').trim().toLowerCase();
  const readerTitle = herbList
    ? /(?:listen to (?:the )?single herbs list|(?:escucha|escuche|escuchar) (?:la )?lista de hierbas)/
    : /(?:listen to (?:this|the) study guide|(?:escucha|escuche|escuchar)(?: a)? (?:esta|la) guia(?: de estudio)?)/;
  const selectControl = 'select,[role="combobox"]';
  const actionControl = 'button,[role="button"],input[type="button"]';
  const fullPage = herbList ? /^(?:listen from here|escuchar desde aqui|leer desde aqui)$/ :
    /^(?:full page|full text|(?:leer )?pagina completa|texto completo)$/;
  const selection = /^(?:selection|(?:leer )?seleccion)$/;

  function actionName(button) {
    return normalize(button.textContent.trim() || button.value || button.getAttribute('aria-label') || '')
      .replace(/^[^a-z]+|[^a-z]+$/g, '');
  }

  function hideOriginal(element) {
    element.classList.add('formula-study-compact-original');
  }

  function hideSettings(panel, selectors) {
    for (const control of selectors) {
      const labels = [...control.labels];
      const caption = control.previousElementSibling;
      if (caption?.matches('div,span,strong') && /^(?:section|voice|tables, cards, and formulas explanation|seccion|voz|explicacion de tablas, tarjetas y formulas|explicacion de tablas y recuadros)$/.test(normalize(caption.textContent))) {
        labels.push(caption);
      }
      const field = control.parentElement;
      if (field !== panel && [...field.children].every(child => child === control || labels.includes(child))) {
        hideOriginal(field);
      }
      labels.forEach(hideOriginal);
      hideOriginal(control);
    }
  }

  function findReadingProgress(panel, ...actions) {
    const range = panel.querySelector('input[type="range"],[role="slider"]');
    if (!range) return;

    let progress;
    let area = range.parentElement;
    while (area && area !== panel && !actions.some(action => area.contains(action))) {
      if (/reading progress|progreso de lectura/.test(normalize(area.textContent))) {
        progress ||= area;
        const navigation = [...area.querySelectorAll(actionControl)].map(actionName);
        if (navigation.some(name => /^(?:back|atras|retroceder)$/.test(name)) &&
            navigation.some(name => /^(?:forward|adelante|avanzar)$/.test(name))) {
          progress = area;
          break;
        }
      }
      area = area.parentElement;
    }
    return progress;
  }

  function placeReadingProgress(panel, full, selected) {
    if (!full || !selected) return;
    const progress = findReadingProgress(panel, full, selected);
    if (!progress) return;

    const previousActions = full.parentElement;
    const canMoveActions = previousActions === selected.parentElement && !previousActions.contains(progress) &&
      [...previousActions.children].every(child => child.matches(actionControl));
    const row = document.createElement('div');
    row.className = 'formula-study-compact-playback';
    const controls = canMoveActions ? previousActions : document.createElement('div');
    controls.classList.add('formula-study-compact-start');
    let anchor = full;
    while (!anchor.parentElement.contains(progress)) anchor = anchor.parentElement;
    anchor.before(row);
    if (!canMoveActions) controls.append(full, selected);
    progress.classList.add('formula-study-compact-progress');
    row.append(controls, progress);
    if (!canMoveActions && previousActions !== panel && [...previousActions.children].every(child =>
        child.classList.contains('formula-study-compact-original'))) hideOriginal(previousActions);
  }

  function simplifyPlayback(panel) {
    const buttons = [...panel.querySelectorAll(actionControl)];
    const full = buttons.find(button => fullPage.test(actionName(button)));
    const selected = buttons.find(button => selection.test(actionName(button)));
    buttons.filter(button => /^(?:read section|visible text|(?:leer|escuchar) (?:la )?seccion|(?:leer )?texto visible)$/.test(actionName(button)))
      .forEach(hideOriginal);
    const stop = buttons.find(button => /^(?:stop|detener|parar)(?: (?:reading|lectura))?$/.test(actionName(button)));
    const pause = buttons.find(button => /^(?:pause|pausa|pausar)(?: (?:reading|lectura))?$/.test(actionName(button)));
    if (pause) hideOriginal(pause);
    for (const hint of panel.querySelectorAll('p,small,div')) {
      if (!hint.childElementCount && /^(?:listen to the full page, one section|(?:escucha|escuchar|escuche) la pagina completa, una seccion)/.test(normalize(hint.textContent))) {
        hideOriginal(hint);
      }
    }
    placeReadingProgress(panel, full, selected);
    if (!stop) return;
    hideOriginal(stop);

    let active;
    let originalTitle;
    const isPlaying = () => !stop.disabled && stop.getAttribute('aria-disabled') !== 'true';
    const help = spanish ? 'Pulsa de nuevo el mismo botón para detener la lectura.' : 'Press the same button again to stop reading.';
    panel.addEventListener('click', event => {
      const button = event.target.closest(actionControl);
      if (!button || (button !== full && button !== selected)) return;
      if (button === active && isPlaying()) {
        event.preventDefault();
        event.stopImmediatePropagation();
        stop.click();
        return;
      }
      if (active) {
        if (originalTitle === null) active.removeAttribute('title');
        else active.title = originalTitle;
      }
      active = button;
      originalTitle = button.getAttribute('title');
      active.title = help;
    }, true);
  }

  function guideScope(card) {
    return card.closest('#region-main') || card.closest('main,[role="main"]') || root;
  }

  function mergeNavigation(card) {
    if (card.querySelector('.formula-study-compact-navigation')) return true;
    const scope = guideScope(card);
    const precedesCard = element => Boolean(element.compareDocumentPosition(card) & Node.DOCUMENT_POSITION_FOLLOWING);
    const listPath = herbList ? '/single-herbs-study-guide.php' : (singleHerbs ? '/single-herbs-list.php' : '/formula-list.php');
    const listLabel = herbList ? /single herbs|hierbas individuales/ :
      (singleHerbs ? /single herbs list|lista de hierbas/ : /formula list|lista de formulas/);
    const isMainGuide = link => /\/study-guide\.php$/.test(link.pathname) ||
      /main study guide|guia principal de estudio/.test(normalize(link.textContent));
    const precedingLinks = [...scope.querySelectorAll('a[href]')].filter(precedesCard);
    const lists = precedingLinks.filter(link => link.pathname.endsWith(listPath) || listLabel.test(normalize(link.textContent)));
    const heroLinks = singleHerbs ? [...card.querySelectorAll('a[href]')].filter(link =>
      /^(?:single herbs list|hierbas individuales list|lista de hierbas(?: individuales)?|panel principal|main panel)$/
        .test(normalize(link.textContent).replace(/^[^a-z]+/, ''))) : [];
    const toolbar = singleHerbs && scope.querySelector('#herbology-resource-toolbar');
    const toolbarLink = toolbar && [...toolbar.querySelectorAll('a[href]')].find(link => isMainGuide(link) && precedesCard(link));
    const anchors = lists.reverse();
    if (heroLinks.length) anchors.push(...precedingLinks.filter(isMainGuide).reverse());
    if (toolbarLink) anchors.unshift(toolbarLink);
    for (const link of anchors) {
      let candidate = link.parentElement;
      let navigation;
      let linksContainer;
      while (candidate && candidate !== scope && !candidate.contains(card) &&
          !candidate.querySelector('h1,h2,h3,audio,select,table')) {
        const links = [...candidate.querySelectorAll('a[href]')];
        if (links.length > 6) break;
        if (links.length >= 2 && links.some(isMainGuide)) {
          linksContainer ||= candidate;
          navigation = candidate;
        }
        candidate = candidate.parentElement;
      }
      if (navigation) {
        navigation.classList.add('formula-study-compact-navigation');
        for (let shell = linksContainer; shell !== navigation; shell = shell.parentElement) {
          shell.classList.add('formula-study-compact-nav-shell');
        }
        card.classList.add('formula-study-compact-unified');
        card.append(navigation);
        for (const heroLink of heroLinks) {
          const originalSlot = cardChild(card, heroLink);
          const duplicate = [...linksContainer.querySelectorAll('a[href]')].some(link => link.href === heroLink.href);
          if (duplicate) {
            heroLink.remove();
          } else {
            if (normalize(heroLink.textContent) === 'hierbas individuales list') heroLink.textContent = 'Lista de hierbas';
            linksContainer.append(heroLink);
          }
          if (originalSlot !== heroLink && !originalSlot.textContent.trim() && !originalSlot.querySelector('a,button,input,select')) {
            originalSlot.classList.add('herb-study-compact-empty-nav');
          }
        }
        return true;
      }
    }
    return false;
  }

  function cardChild(card, element) {
    while (element.parentElement !== card) element = element.parentElement;
    return element;
  }

  function styleHerbListHeader(card, title, player) {
    card.classList.add('herb-list-compact-header');
    for (const heading of root.querySelectorAll('h1')) {
      if (!card.contains(heading) && normalize(heading.textContent) === normalize(title.textContent) &&
          (heading.compareDocumentPosition(card) & Node.DOCUMENT_POSITION_FOLLOWING)) {
        heading.classList.add('herb-list-duplicate-title');
      }
    }
    const titleSlot = cardChild(card, title);
    const audioSlot = cardChild(card, player);
    const eyebrow = titleSlot.previousElementSibling;
    const description = titleSlot.nextElementSibling;
    if (eyebrow && /2026|current guideline|guia vigente/.test(normalize(eyebrow.textContent))) {
      eyebrow.classList.add('herb-list-compact-eyebrow');
    }
    if (description?.matches('p') && description !== audioSlot) {
      description.classList.add('herb-list-compact-description');
    }
    const year = eyebrow?.textContent.match(/\b20\d{2}\b/)?.[0];
    const count = description?.textContent.match(/\b(\d+)\b/)?.[1];
    if (year && count && eyebrow !== audioSlot && description?.matches('p') && description !== audioSlot &&
        !card.querySelector('.herb-list-compact-meta')) {
      const meta = document.createElement('span');
      meta.className = 'herb-list-compact-meta';
      meta.textContent = spanish ? `${count} hierbas oficiales · Guía ${year}` : `${count} official herbs · ${year} guideline`;
      let titleBlock = titleSlot;
      if (titleSlot === title) {
        titleBlock = document.createElement('div');
        title.before(titleBlock);
        title.classList.remove('formula-study-compact-title-slot');
        titleBlock.classList.add('formula-study-compact-title-slot');
        titleBlock.append(title);
      }
      titleBlock.append(meta);
      card.classList.add('herb-list-compact-summary');
      eyebrow.hidden = true;
      description.hidden = true;
    }
  }

  function attachHerbListReader() {
    const card = root.querySelector('.herb-list-compact-header.formula-study-compact-unified');
    const options = root.querySelector('.formula-study-compact-options');
    if (!card || !options || card.contains(options)) return;
    const previous = options.parentElement;
    options.classList.add('herb-list-compact-reader');
    options.querySelector('summary').textContent = spanish ? 'Escuchar la lista' : 'Listen to the list';
    const panel = options.querySelector(':scope > :not(summary)');
    panel.classList.add('herb-list-reading-panel');
    for (const title of panel.querySelectorAll('h2,h3,h4,h5,strong,div,span')) {
      if (title.childElementCount <= 1 && readerTitle.test(normalize(title.textContent))) hideOriginal(title);
    }
    for (const hint of panel.querySelectorAll('p,small')) {
      if (/^(?:choose where to begin|elige donde (?:comenzar|empezar)|selecciona donde (?:comenzar|empezar))/.test(normalize(hint.textContent))) {
        hideOriginal(hint);
      }
    }
    const buttons = [...panel.querySelectorAll(actionControl)];
    const internalToggle = buttons.find(button => /^[+−–-]$/.test((button.textContent.trim() || button.value || '').trim()));
    if (internalToggle) {
      if (internalToggle.getAttribute('aria-expanded') === 'false' || internalToggle.textContent.trim() === '+') internalToggle.click();
      hideOriginal(internalToggle);
    }
    const start = buttons.find(button => fullPage.test(actionName(button)));
    const select = [...panel.querySelectorAll('select')].find(control => !control.classList.contains('formula-study-compact-original'));
    if (start && select) {
      start.classList.add('herb-list-reading-start');
      let row = select.parentElement;
      while (row !== panel && !row.contains(start)) row = row.parentElement;
      if (row !== panel && !row.querySelector('input[type="range"],[role="slider"]')) {
        row.classList.add('herb-list-reading-row');
        cardChild(row, select).classList.add('herb-list-reading-field');
        cardChild(row, start).classList.add('herb-list-reading-action');
      }
      findReadingProgress(panel, start)?.classList.add('herb-list-reading-progress');
    }
    card.append(options);
    if (!previous.childElementCount && !previous.textContent.trim() && !previous.matches('main,#region-main,[role="main"]')) {
      previous.hidden = true;
    }
  }

  function compactHerbListSearch() {
    const scope = root.querySelector('#region-main,main,[role="main"]') || root;
    const countType = element => normalize(element.textContent).match(
      /^(guideline|guia|displayed|mostradas|mostrados|visibles|categories|categorias)\s*\d+$/)?.[1];
    for (const row of scope.querySelectorAll('div,dl,section')) {
      if (row.children.length !== 3) continue;
      const types = [...row.children].map(countType);
      if (types.every(Boolean) && types.some(type => /^(?:guideline|guia)$/.test(type)) &&
          types.some(type => /^(?:categories|categorias)$/.test(type)) && !row.querySelector('button,input,select,a')) {
        row.classList.add('herb-list-obsolete-counts');
        break;
      }
    }
    for (const input of scope.querySelectorAll('input[type="search"],input[type="text"]')) {
      let panel = input.parentElement;
      while (panel && panel !== scope && !panel.querySelector('h1,audio,table')) {
        if (panel.querySelector('select') && /search and organize herbs|buscar y (?:organizar|ordenar) hierbas/.test(normalize(panel.textContent))) {
          panel.classList.add('herb-list-compact-search');
          return;
        }
        panel = panel.parentElement;
      }
    }
  }

  function compactHerbCategory(card) {
    card.classList.add('herb-study-compact-header');
    const scope = guideScope(card);
    const guideline = [...card.querySelectorAll('a[href]')].find(link =>
      /current guideline|guideline vigente|guia vigente|guia actual|directriz vigente/.test(normalize(link.textContent)));
    if (guideline) cardChild(card, guideline).classList.add('herb-study-compact-guideline');

    const category = [...scope.querySelectorAll('select')].find(select =>
      Boolean(card.compareDocumentPosition(select) & Node.DOCUMENT_POSITION_FOLLOWING) &&
      /(?:select|elige|selecciona|seleccione).*categor/.test(normalize(select.options[0]?.textContent || '')));
    if (!category || card.contains(category)) return;
    let wrapper = category.parentElement;
    let picker;
    while (wrapper && wrapper !== scope && !wrapper.contains(card) &&
        !wrapper.querySelector('h1,h2,h3,audio,table') && wrapper.querySelectorAll('select').length === 1) {
      if ([...wrapper.querySelectorAll(`${actionControl},a[href]`)].some(button => /^(?:open|abrir)$/.test(actionName(button)))) {
        picker = wrapper;
      }
      wrapper = wrapper.parentElement;
    }
    if (picker && !(card.closest('form') && (picker.matches('form') || picker.querySelector('form')))) {
      picker.classList.add('herb-study-compact-picker');
      card.append(picker);
    }
  }

  function compactReview() {
    const source = root.querySelector(`audio[src*="${reviewTopic}-"],audio source[src*="${reviewTopic}-"]`);
    const audio = source?.closest('audio');
    const review = root.querySelector(`[data-study-guide-audio="${reviewTopic}"]`) ||
      audio?.closest('.study-guide-audio-review') || audio?.parentElement;
    const titleLabel = herbList ? /^(?:single herbs list|lista de hierbas(?: individuales)?)$/ :
      (singleHerbs ? /^(?:single herbs(?: study guide)?|hierbas individuales|guia de estudio de hierbas individuales)$/ :
        /^(?:formula study guide|guia de estudio de formulas|guia de formulas)$/);
    const titles = [...root.querySelectorAll('h1,h2,h3,[role="heading"]')].filter(heading =>
      titleLabel.test(normalize(heading.textContent)));
    for (const title of titles) {
      const herbHeader = singleHerbs && title.closest('.single-herbs-guide__top');
      let card = herbHeader && herbHeader.querySelector('audio') ? herbHeader : title.parentElement;
      while (card && !card.matches('body,main,#region-main,[role="main"]') && !card.querySelector('select,article,table')) {
        const player = review && card.contains(review) ? review :
          [...card.querySelectorAll('audio')].find(control => /audio review|repaso en audio/.test(normalize(
            `${control.getAttribute('aria-label') || ''} ${control.parentElement.textContent}`)))?.parentElement;
        if (player && (player === card || !player.contains(title))) {
          card.classList.add('formula-study-compact-header');
          title.classList.add('formula-study-compact-title');
          cardChild(card, title).classList.add('formula-study-compact-title-slot');
          let playerNode = player;
          if (player === card) {
            const control = player.querySelector('audio');
            const label = control.previousElementSibling;
            playerNode = document.createElement('div');
            control.before(playerNode);
            if (label?.matches('strong,p,label,span') && /^(?:audio review|repaso en audio)$/.test(normalize(label.textContent))) {
              playerNode.append(label);
            }
            playerNode.append(control);
          }
          playerNode.classList.add('formula-study-compact-review');
          cardChild(card, playerNode).classList.add('formula-study-compact-review-slot');
          const merged = mergeNavigation(card);
          if (singleHerbs && merged) compactHerbCategory(card);
          if (herbList && merged) styleHerbListHeader(card, title, playerNode);
          return merged;
        }
        card = card.parentElement;
      }
    }
    return false;
  }

  function collapseReader() {
    if (root.querySelector('.formula-study-compact-options')) return true;
    const controls = root.querySelectorAll(selectControl);
    for (const select of controls) {
      let panel = select.parentElement;
      while (panel && !panel.matches('body,main,#region-main') && !panel.querySelector('h1,audio,[data-study-guide-audio]')) {
        const caption = normalize(panel.textContent);
        const selectCount = panel.querySelectorAll(selectControl).length;
        const playback = [...panel.querySelectorAll(actionControl)].some(button => fullPage.test(actionName(button)));
        if (selectCount >= 2 && readerTitle.test(caption) && playback) {
          const options = document.createElement('details');
          options.className = 'formula-study-compact-options';
          const summary = document.createElement('summary');
          summary.textContent = spanish ? 'Opciones de lectura en voz alta' : 'Read-aloud options';
          panel.before(options);
          options.append(summary, panel);
          const selectors = [...panel.querySelectorAll('select')];
          if (herbList && selectors.length === 2) {
            const voice = selectors.find(control => /voice|voz/.test(normalize(
              [control.id, control.name, control.getAttribute('aria-label'), ...[...control.labels].map(label => label.textContent)].join(' '))));
            hideSettings(panel, [voice || selectors[0]]);
          } else if (selectors.length === 3) hideSettings(panel, selectors);
          simplifyPlayback(panel);
          return true;
        }
        panel = panel.parentElement;
      }
    }
    return false;
  }

  function compactSingleHerbsReader() {
    for (const control of root.querySelectorAll('select')) {
      let panel = control.parentElement;
      while (panel && !panel.matches('body,main,#region-main') && !panel.querySelector('audio,h1')) {
        const buttons = [...panel.querySelectorAll(actionControl)];
        const names = buttons.map(actionName);
        if (names.some(name => fullPage.test(name)) && names.some(name => selection.test(name)) &&
            panel.querySelectorAll('select').length >= 3 && panel.querySelector('input[type="range"],[role="slider"]')) {
          panel.classList.add('single-herbs-compact-reader');
          hideSettings(panel, [...panel.querySelectorAll('select')]);
          buttons.filter(button => /^(?:flash de hierbas|herb flash)$/.test(actionName(button))).forEach(hideOriginal);
          simplifyPlayback(panel);
          const collapse = () => {
            const toggle = [...panel.parentElement.querySelectorAll('button')].find(button =>
              /^[−–-]$/.test(button.textContent.trim()) ||
              (button.getAttribute('aria-expanded') === 'true' &&
                /collapse|contraer|plegar/i.test(button.getAttribute('aria-label') || button.title)));
            toggle?.click();
          };
          if (document.readyState === 'complete') collapse();
          else window.addEventListener('load', collapse, {once: true});
          return true;
        }
        panel = panel.parentElement;
      }
    }
    return false;
  }

  let reviewReady = inlineHerbReader;
  let readerReady = singleHerbs && !inlineHerbReader;
  const observer = new MutationObserver(update);
  function update() {
    if (!reviewReady) reviewReady = compactReview();
    if (!readerReady && (!inlineHerbReader || document.readyState !== 'loading')) {
      readerReady = inlineHerbReader ? compactSingleHerbsReader() : collapseReader();
    }
    if (herbList) {
      attachHerbListReader();
      compactHerbListSearch();
    }
    if (reviewReady && readerReady) observer.disconnect();
  }
  observer.observe(root, {childList: true, subtree: true});
  update();
  if (inlineHerbReader) {
    document.addEventListener('DOMContentLoaded', update, {once: true});
    setTimeout(() => observer.disconnect(), 10000);
  }
  window.addEventListener('load', update, {once: true});
})();
