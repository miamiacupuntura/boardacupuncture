(() => {
  'use strict';

  const grid = document.querySelector('[data-herb-note-audio]');
  if (!grid) return;

  const spanish = document.documentElement.lang === 'es';
  const listen = spanish ? 'Escuchar repaso' : 'Listen to review';
  const close = spanish ? 'Cerrar repaso' : 'Close review';
  const language = spanish ? 'es' : 'en';
  let activeReview;

  for (const card of grid.querySelectorAll('.comparison-card')) {
    const link = card.querySelector('.comparison-card__open[data-chapter-url]');
    const chapter = link?.dataset.chapterUrl.match(/^([a-z0-9-]+)\.html$/);
    if (!chapter) continue;
    const slug = spanish ? chapter[1].replace(/-es$/, '') : chapter[1];
    const actions = document.createElement('div');
    actions.className = 'herb-note-actions';
    const button = document.createElement('input');
    button.type = 'button';
    button.className = 'herb-note-listen';
    button.value = listen;
    button.setAttribute('aria-expanded', 'false');
    link.before(actions);
    actions.append(link, button);

    let review;
    button.addEventListener('click', () => {
      if (!review) {
        review = document.createElement('audio');
        review.id = `herb-note-audio-${slug}`;
        review.className = 'herb-note-audio';
        review.controls = true;
        review.preload = 'none';
        review.hidden = true;
        review.setAttribute('aria-label', `${listen} · ${card.querySelector('h3').textContent.trim()}`);
        review.src = `audio-reviews/herb-note-${slug}-${language}.mp3`;
        actions.after(review);
        button.setAttribute('aria-controls', review.id);
      }
      const opening = review.hidden;
      review.hidden = !opening;
      button.setAttribute('aria-expanded', String(opening));
      button.value = opening ? close : listen;
      if (opening) review.play().catch(() => {});
      else review.pause();
    });
  }

  grid.closest('main').addEventListener('play', event => {
    if (!(event.target instanceof HTMLAudioElement)) return;
    if (activeReview && activeReview !== event.target) activeReview.pause();
    activeReview = event.target;
  }, true);

  document.querySelector('[data-comparison-search]')?.addEventListener('input', () => {
    if (activeReview?.closest('.comparison-card')?.hidden) activeReview.pause();
  });
})();
