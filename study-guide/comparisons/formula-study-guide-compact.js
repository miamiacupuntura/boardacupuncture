(() => {
  const script = document.currentScript;
  const root = document.body;
  if (!script || !root) return;

  const params = new URLSearchParams(location.search);
  const spanish = /^es(?:-|$)/i.test(params.get('ui') || params.get('lang') || document.documentElement.lang);
  const style = document.createElement('link');
  style.rel = 'stylesheet';
  style.href = new URL('formula-study-guide-compact.css?v=3', script.src).href;
  document.head.append(style);

  const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .replace(/\s+/g, ' ').trim().toLowerCase();
  const readerTitle = /(?:listen to (?:this|the) study guide|(?:escucha|escuche|escuchar)(?: a)? (?:esta|la) guia(?: de estudio)?)/;
  const selectControl = 'select,[role="combobox"]';
  const actionControl = 'button,[role="button"],input[type="button"]';
  const playActions = /^(?:full page|read section|selection|visible text|pagina completa|leer (?:la )?seccion|(?:leer )?seleccion|(?:leer )?texto visible)$/;

  function actionName(button) {
    return normalize(button.textContent.trim() || button.value || button.getAttribute('aria-label') || '').replace(/^[^a-z]+/, '');
  }

  function hideOriginal(element) {
    element.classList.add('formula-study-compact-original');
  }

  function combineSettings(panel, selectors) {
    const groupNames = spanish ? ['Sección', 'Voz', 'Tipo de explicación'] : ['Section', 'Voice', 'Explanation type'];
    const title = spanish ? 'Ajustes de lectura' : 'Reading settings';
    const menu = document.createElement('select');
    menu.className = 'formula-study-compact-settings';
    menu.setAttribute('aria-label', title);

    function refreshMenu() {
      menu.replaceChildren(new Option(title, '', true, true));
      menu.options[0].disabled = true;
      selectors.forEach((control, groupIndex) => {
        const group = document.createElement('optgroup');
        group.label = groupNames[groupIndex];
        group.disabled = control.disabled;
        [...control.options].forEach((item, optionIndex) => {
          const name = item.label || item.textContent;
          const choice = new Option(item.selected ? `✓ ${name}` : name, `${groupIndex}:${optionIndex}`);
          choice.disabled = item.disabled || Boolean(item.closest('optgroup')?.disabled);
          group.append(choice);
        });
        menu.append(group);
      });
    }

    menu.addEventListener('change', () => {
      const [group, option] = menu.value.split(':').map(Number);
      const control = selectors[group];
      if (control && Number.isInteger(option) && option < control.options.length) {
        control.selectedIndex = option;
        control.dispatchEvent(new Event('input', {bubbles: true}));
        control.dispatchEvent(new Event('change', {bubbles: true}));
      }
      refreshMenu();
    });

    let firstRow = selectors[0];
    while (firstRow.parentElement !== panel) firstRow = firstRow.parentElement;
    firstRow.before(menu);
    const optionsObserver = new MutationObserver(refreshMenu);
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
      control.addEventListener('change', refreshMenu);
      optionsObserver.observe(control, {childList: true, subtree: true, attributes: true});
    }
    refreshMenu();
  }

  function simplifyPlayback(panel) {
    const buttons = [...panel.querySelectorAll(actionControl)];
    const stop = buttons.find(button => /^(?:stop|detener|parar)(?: (?:reading|lectura))?$/.test(actionName(button)));
    const pause = buttons.find(button => /^(?:pause|pausa|pausar)(?: (?:reading|lectura))?$/.test(actionName(button)));
    if (pause) hideOriginal(pause);
    if (!stop) return;
    hideOriginal(stop);

    let active;
    let originalTitle;
    const isPlaying = () => !stop.disabled && stop.getAttribute('aria-disabled') !== 'true';
    const help = spanish ? 'Pulsa de nuevo el mismo botón para detener la lectura.' : 'Press the same button again to stop reading.';
    panel.addEventListener('click', event => {
      const button = event.target.closest(actionControl);
      if (!button || !playActions.test(actionName(button))) return;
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

  function compactReview() {
    const source = root.querySelector('audio[src*="formulas-categories-"],audio source[src*="formulas-categories-"]');
    const audio = source?.closest('audio');
    const review = root.querySelector('[data-study-guide-audio="formulas-categories"]') ||
      audio?.closest('.study-guide-audio-review') || audio?.parentElement;
    if (!review) return false;
    review.classList.add('formula-study-compact-review');
    const card = review.parentElement;
    const title = card.querySelector(':scope > h1, :scope > h2');
    if (!card.matches('body,main,#region-main') && title && card.children.length <= 5 && !card.querySelector('select, article, table')) {
      card.classList.add('formula-study-compact-header');
      title.classList.add('formula-study-compact-title');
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
        const playback = [...panel.querySelectorAll(actionControl)].some(button => playActions.test(actionName(button)));
        if (selectCount >= 2 && readerTitle.test(caption) && playback) {
          const options = document.createElement('details');
          options.className = 'formula-study-compact-options';
          const summary = document.createElement('summary');
          summary.textContent = spanish ? 'Opciones de lectura en voz alta' : 'Read-aloud options';
          panel.before(options);
          options.append(summary, panel);
          const selectors = [...panel.querySelectorAll('select')];
          if (selectors.length === 3) combineSettings(panel, selectors);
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
