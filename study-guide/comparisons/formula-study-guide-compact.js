(() => {
  const script = document.currentScript;
  const main = document.querySelector('#region-main') || document.querySelector('main');
  if (!script || !main) return;

  const params = new URLSearchParams(location.search);
  const spanish = /^es(?:-|$)/i.test(params.get('ui') || params.get('lang') || document.documentElement.lang);
  const style = document.createElement('link');
  style.rel = 'stylesheet';
  style.href = new URL('formula-study-guide-compact.css?v=1', script.src).href;
  document.head.append(style);

  const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .replace(/\s+/g, ' ').trim().toLowerCase();
  const readerTitle = /^(?:listen to (?:this|the) study guide|(?:escucha|escuche|escuchar)(?: a)? (?:esta|la) guia de estudio)$/;

  function compactReview() {
    const review = main.querySelector('[data-study-guide-audio="formulas-categories"]');
    if (!review) return false;
    review.classList.add('formula-study-compact-review');
    const card = review.parentElement;
    const title = card.querySelector(':scope > h1, :scope > h2');
    if (card !== main && title && card.children.length <= 5 && !card.querySelector('select, article, table')) {
      card.classList.add('formula-study-compact-header');
      title.classList.add('formula-study-compact-title');
    }
    return true;
  }

  function collapseReader() {
    if (main.querySelector('.formula-study-compact-options')) return true;
    const heading = [...main.querySelectorAll('h2,h3,h4,strong,legend,[role="heading"],div,span')]
      .find(element => element.childElementCount <= 1 && readerTitle.test(normalize(element.textContent)));
    if (!heading) return false;

    let panel = heading.parentElement;
    while (panel && panel !== main && !panel.querySelector('h1,[data-study-guide-audio]')) {
      if (panel.querySelectorAll('select').length >= 2 && panel.querySelectorAll('button').length >= 4) {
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
  observer.observe(main, {childList: true, subtree: true});
  update();
  window.addEventListener('load', update, {once: true});
})();
