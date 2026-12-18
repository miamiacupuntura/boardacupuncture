(() => {
  const incoming = new URL(location.href);
  const destination = new URL(document.getElementById('formula-modifications-destination').href);
  const lang = incoming.searchParams.get('lang');
  if (lang === 'en' || lang === 'es') destination.searchParams.set('lang', lang);
  const returnPath = incoming.searchParams.get('quizreturn');
  if (returnPath) destination.searchParams.set('quizreturn', returnPath);
  destination.hash = incoming.hash;
  location.replace(destination);
})();
