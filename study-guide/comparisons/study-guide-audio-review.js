(() => {
  const script = document.currentScript;
  const review = script?.dataset.studyGuideReview;
  if (!review) return;

  const params = new URLSearchParams(window.location.search);
  if (script.dataset.reviewTrack && params.get('track') !== script.dataset.reviewTrack) return;
  if (document.querySelector('[data-study-guide-audio]')) return;

  const main = document.querySelector('#region-main') || document.querySelector('main');
  if (!main) return;

  const language = params.get('ui') || params.get('lang') || document.documentElement.lang;
  const spanish = /^es(?:-|$)/i.test(language);
  const label = spanish ? 'Repaso en audio' : 'Audio Review';
  const directory = new URL('.', script.src);
  const file = new URL(`audio-reviews/${review}-${spanish ? 'es' : 'en'}.mp3`, directory);
  const style = document.createElement('link');
  style.rel = 'stylesheet';
  style.href = new URL('study-guide-audio-review.css?v=1', directory).href;
  document.head.append(style);

  const player = document.createElement('div');
  player.className = 'study-guide-audio-review';
  player.dataset.studyGuideAudio = review;
  player.setAttribute('role', 'group');
  player.setAttribute('aria-label', label);
  const title = document.createElement('strong');
  title.textContent = label;
  const audio = document.createElement('audio');
  audio.controls = true;
  audio.preload = 'none';
  audio.setAttribute('aria-label', label);
  const source = document.createElement('source');
  source.src = file.href;
  source.type = 'audio/mpeg';
  const download = document.createElement('a');
  download.href = file.href;
  download.textContent = spanish ? 'Descargar el audio' : 'Download the audio';
  audio.append(source, download);
  player.append(title, audio);

  const heading = main.querySelector('h1, h2');
  if (heading) {
    const intro = heading.nextElementSibling;
    (intro?.matches('p') ? intro : heading).after(player);
  } else {
    main.prepend(player);
  }
})();
