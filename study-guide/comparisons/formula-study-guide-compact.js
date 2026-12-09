(() => {
  const script = document.currentScript;
  const root = document.body;
  if (!script || !root) return;

  const params = new URLSearchParams(location.search);
  const spanish = /^es(?:-|$)/i.test(params.get('ui') || params.get('lang') || document.documentElement.lang);
  const singleHerbs = location.pathname.endsWith('/single-herbs-study-guide.php');
  const reviewTopic = singleHerbs ? 'single-herbs' : 'formulas-categories';
  const style = document.createElement('link');
  style.rel = 'stylesheet';
  style.href = new URL('formula-study-guide-compact.css?v=8', script.src).href;
  document.head.append(style);

  const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .replace(/\s+/g, ' ').trim().toLowerCase();
  const readerTitle = /(?:listen to (?:this|the) study guide|(?:escucha|escuche|escuchar)(?: a)? (?:esta|la) guia(?: de estudio)?)/;
  const selectControl = 'select,[role="combobox"]';
  const actionControl = 'button,[role="button"],input[type="button"]';
  const fullPage = /^(?:full page|full text|(?:leer )?pagina completa|texto completo)$/;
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
      if (caption?.matches('div,span,strong') && /^(?:section|voice|tables, cards, and formulas explanation|seccion|voz|explicacion de tablas, tarjetas y formulas)$/.test(normalize(caption.textContent))) {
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

  function placeReadingProgress(panel, full, selected) {
    const range = panel.querySelector('input[type="range"],[role="slider"]');
    if (!range || !full || !selected) return;

    let progress;
    let area = range.parentElement;
    while (area && area !== panel && !area.contains(full) && !area.contains(selected)) {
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
    buttons.filter(button => /^(?:read section|visible text|leer (?:la )?seccion|(?:leer )?texto visible)$/.test(actionName(button)))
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

  function mergeNavigation(card) {
    if (card.querySelector('.formula-study-compact-navigation')) return true;
    const scope = card.closest('#region-main,main,[role="main"]') || root;
    const precedesCard = element => Boolean(element.compareDocumentPosition(card) & Node.DOCUMENT_POSITION_FOLLOWING);
    const listPath = singleHerbs ? '/single-herbs-list.php' : '/formula-list.php';
    const listLabel = singleHerbs ? /single herbs list|lista de hierbas/ : /formula list|lista de formulas/;
    const lists = [...scope.querySelectorAll('a[href]')].filter(link => precedesCard(link) &&
      (link.pathname.endsWith(listPath) || listLabel.test(normalize(link.textContent))));
    for (const link of lists.reverse()) {
      let candidate = link.parentElement;
      let navigation;
      let linksContainer;
      while (candidate && candidate !== scope && !candidate.contains(card) &&
          !candidate.querySelector('h1,h2,h3,audio,select,table')) {
        const links = [...candidate.querySelectorAll('a[href]')];
        if (links.length > 6) break;
        if (links.some(anchor => /\/study-guide\.php$/.test(anchor.pathname) ||
            /main study guide|guia principal de estudio/.test(normalize(anchor.textContent)))) {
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
        return true;
      }
    }
    return false;
  }

  function cardChild(card, element) {
    while (element.parentElement !== card) element = element.parentElement;
    return element;
  }

  function compactHerbCategory(card) {
    const scope = card.closest('#region-main,main,[role="main"]') || root;
    const guideline = [...card.querySelectorAll('a[href]')].find(link =>
      /current guideline|guia vigente|guia actual|directriz vigente/.test(normalize(link.textContent)));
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
    const titleLabel = singleHerbs
      ? /^(?:single herbs(?: study guide)?|hierbas individuales|guia de estudio de hierbas individuales)$/
      : /^(?:formula study guide|guia de estudio de formulas|guia de formulas)$/;
    const titles = [...root.querySelectorAll('h1,h2,h3,[role="heading"]')].filter(heading =>
      titleLabel.test(normalize(heading.textContent)));
    for (const title of titles) {
      let card = title.parentElement;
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
          if (selectors.length === 3) hideSettings(panel, selectors);
          simplifyPlayback(panel);
          return true;
        }
        panel = panel.parentElement;
      }
    }
    return false;
  }

  let reviewReady = false;
  let readerReady = singleHerbs;
  const observer = new MutationObserver(update);
  function update() {
    if (!reviewReady) reviewReady = compactReview();
    if (!readerReady) readerReady = collapseReader();
    if (reviewReady && readerReady) observer.disconnect();
  }
  observer.observe(root, {childList: true, subtree: true});
  update();
  window.addEventListener('load', update, {once: true});
})();
