(() => {
  const script = document.currentScript;
  const root = document.body;
  if (!script || !root) return;

  const params = new URLSearchParams(location.search);
  const spanish = /^es(?:-|$)/i.test(params.get('ui') || params.get('lang') || document.documentElement.lang);
  const style = document.createElement('link');
  style.rel = 'stylesheet';
  style.href = new URL('formula-study-guide-compact.css?v=6', script.src).href;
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
    if (card.querySelector('.formula-study-compact-navigation')) return;
    let section = card;
    while (section && !section.matches('body,main,#region-main,[role="main"]')) {
      let previous = section.previousElementSibling;
      while (previous?.matches('script,style,link')) previous = previous.previousElementSibling;
      if (previous && !previous.querySelector('h1,h2,audio,select,table')) {
        const links = [...previous.querySelectorAll('a[href]')];
        const studyGuide = links.some(link => /\/study-guide\.php$/.test(link.pathname) ||
          /main study guide|guia principal de estudio/.test(normalize(link.textContent)));
        const formulaList = links.some(link => /\/formula-list\.php$/.test(link.pathname) ||
          /formula list|lista de formulas/.test(normalize(link.textContent)));
        if (links.length <= 6 && studyGuide && formulaList) {
          previous.classList.add('formula-study-compact-navigation');
          card.classList.add('formula-study-compact-unified');
          card.append(previous);
          return;
        }
      }
      section = section.parentElement;
    }
  }

  function cardChild(card, element) {
    while (element.parentElement !== card) element = element.parentElement;
    return element;
  }

  function compactReview() {
    const source = root.querySelector('audio[src*="formulas-categories-"],audio source[src*="formulas-categories-"]');
    const audio = source?.closest('audio');
    const review = root.querySelector('[data-study-guide-audio="formulas-categories"]') ||
      audio?.closest('.study-guide-audio-review') || audio?.parentElement;
    if (!review) return false;
    review.classList.add('formula-study-compact-review');
    let card = review.parentElement;
    while (card && !card.matches('body,main,#region-main,[role="main"]') && !card.querySelector('select,article,table')) {
      const title = [...card.querySelectorAll('h1,h2')].find(heading =>
        /^(?:formula study guide|guia de estudio de formulas|guia de formulas)$/.test(normalize(heading.textContent)));
      if (title && !review.contains(title)) {
        card.classList.add('formula-study-compact-header');
        title.classList.add('formula-study-compact-title');
        cardChild(card, title).classList.add('formula-study-compact-title-slot');
        cardChild(card, review).classList.add('formula-study-compact-review-slot');
        mergeNavigation(card);
        break;
      }
      card = card.parentElement;
    }
    return true;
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
  let readerReady = false;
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
