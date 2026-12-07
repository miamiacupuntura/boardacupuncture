(() => {
  const grid = document.querySelector('.name-traps-grid');
  const overviewPlayer = document.querySelector('[data-study-guide-audio="name-traps"]');
  const audioSlot = grid?.querySelector('[data-name-trap-audio]');
  if (!grid || !overviewPlayer || !audioSlot) return;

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
    if (!comparison.matches('.name-trap-row')) return;
    if (comparison.open) overviewAudio.pause();
    if (comparison === audioCard ? !comparison.open : comparison.open) cardAudio.pause();
  }, true);
})();
