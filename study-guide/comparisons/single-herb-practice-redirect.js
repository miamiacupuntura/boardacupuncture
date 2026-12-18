(() => {
  const incoming = new URL(location.href);
  const destination = new URL(document.getElementById('single-herb-practice-destination').href);
  const lang = incoming.searchParams.get('lang');
  if (lang === 'en' || lang === 'es') {
    destination.searchParams.set('lang', lang);
  }
  if (incoming.searchParams.get('fromsingleherbsquiz') === '1') {
    destination.searchParams.set('track', 'quiz');
    destination.searchParams.set('quizsection', 'herbs');
    destination.searchParams.delete('from');
    if (destination.searchParams.get('lang') === 'en') destination.searchParams.delete('lang');
  } else {
    destination.hash = incoming.hash;
  }
  location.replace(destination);
})();
