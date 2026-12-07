(() => {
  const grid = document.querySelector('.comparison-accordion-grid');
  if (!grid) return;

  function openLinkedCard() {
    const card = document.getElementById(window.location.hash.slice(1));
    if (card?.matches('details.comparison-accordion-item') && grid.contains(card)) {
      card.open = true;
      card.scrollIntoView({block: 'start'});
    }
  }

  openLinkedCard();
  window.addEventListener('hashchange', openLinkedCard);

  const overviewPlayer = document.querySelector('[data-study-guide-audio]');
  const audioSlot = grid.querySelector('[data-comparison-accordion-audio]');
  if (!overviewPlayer || !audioSlot) return;

  const player = overviewPlayer.cloneNode(true);
  delete player.dataset.studyGuideAudio;
  audioSlot.replaceChildren(player);

  const overviewAudio = overviewPlayer.querySelector('audio');
  const cardAudio = player.querySelector('audio');
  const audioCard = audioSlot.closest('details');
  overviewAudio.addEventListener('play', () => cardAudio.pause());
  cardAudio.addEventListener('play', () => overviewAudio.pause());
  grid.addEventListener('toggle', event => {
    const comparison = event.target;
    if (!comparison.matches('.comparison-accordion-item')) return;
    if (comparison.open) overviewAudio.pause();
    if (comparison === audioCard ? !comparison.open : comparison.open) cardAudio.pause();
  }, true);
})();
