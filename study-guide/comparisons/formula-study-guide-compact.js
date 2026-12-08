(() => {
  const script = document.currentScript;
  const root = document.body;
  if (!script || !root) return;

  const params = new URLSearchParams(location.search);
  const spanish = /^es(?:-|$)/i.test(params.get('ui') || params.get('lang') || document.documentElement.lang);
  const style = document.createElement('link');
  style.rel = 'stylesheet';
  style.href = new URL('formula-study-guide-compact.css?v=2', script.src).href;
  document.head.append(style);

  const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .replace(/\s+/g, ' ').trim().toLowerCase();
  const readerTitle = /(?:listen to (?:this|the) study guide|(?:escucha|escuche|escuchar)(?: a)? (?:esta|la) guia(?: de estudio)?)/;
  const selectControl = 'select,[role="combobox"]';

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
        if (selectCount >= 2 && readerTitle.test(caption) &&
            (selectCount >= 3 || panel.querySelector('button,[role="button"],input[type="button"]'))) {
          const options = document.createElement('details');
          options.className = 'formula-study-compact-options';
          const summary = document.createElement('summary');
          summary.textContent = spanish ? 'Opciones de lectura en voz alta' : 'Read-aloud options';
          panel.before(options);
          options.append(summary, panel);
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
