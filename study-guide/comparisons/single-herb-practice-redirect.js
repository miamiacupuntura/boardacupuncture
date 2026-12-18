(() => {
  const incoming = new URL(location.href);
  const destination = new URL(document.getElementById('single-herb-practice-destination').href);
  const lang = incoming.searchParams.get('lang');
  if (lang === 'en' || lang === 'es') {
    destination.searchParams.set('lang', lang);
  }
  destination.hash = incoming.hash;
  location.replace(destination);
})();
