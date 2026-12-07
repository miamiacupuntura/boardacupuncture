import { readFileSync, writeFileSync } from 'node:fs';

const output = new URL('../study-guide/comparisons/', import.meta.url);
const sections = ['safety-herb-specific-cautions', 'safety-pregnancy'];

for (const language of ['en', 'es']) {
  const es = language === 'es';
  const suffix = es ? '-es' : '';
  const alternate = es ? '' : '-es';
  const title = es ? 'Precauciones y contraindicaciones' : 'Cautions and Contraindications';
  const intro = es
    ? 'Consulta las precauciones de cada hierba y las contraindicaciones durante el embarazo y la lactancia.'
    : 'Review herb-specific cautions and contraindications during pregnancy and lactation.';
  const cards = sections.map(slug => {
    const filename = `${slug}${suffix}.html`;
    const document = readFileSync(new URL(filename, output), 'utf8');
    const chapter = document.match(/<article class="study-note">([\s\S]*?)<\/article>/)?.[1];
    const heading = chapter?.match(/<h1 class="study-note__title">([\s\S]*?)<\/h1>/)?.[1];
    const start = chapter?.indexOf('<section class="study-note__block">');
    if (!heading || start === undefined || start < 0) {
      throw new Error(`Missing safety chapter content in ${filename}`);
    }
    return `    <details class="comparison-card comparison-accordion-item" open>
      <summary><h3>${heading}</h3></summary>
      <div class="study-note comparison-accordion-content">
${chapter.slice(start).trim()}
      </div>
    </details>`;
  }).join('\n');

  writeFileSync(new URL(`cautions-contraindications${suffix}.html`, output), `<!doctype html>
<html lang="${language}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>${title} | AcupunctureTests</title>
  <link rel="alternate" hreflang="${es ? 'en' : 'es'}" href="cautions-contraindications${alternate}.html">
  <link rel="stylesheet" href="comparisons.css?v=20261026-2">
  <link rel="stylesheet" href="comparison-accordion.css?v=3">
</head>
<body>
<header class="comparison-topbar">
  <nav class="comparison-shell comparison-topbar__inner">
    <a class="comparison-back" href="safety${suffix}.html">${es ? '← Biblioteca de seguridad' : '← Safety Library'}</a>
    <a class="comparison-back" href="cautions-contraindications${alternate}.html">${es ? 'English' : 'Español'}</a>
  </nav>
</header>
<main class="comparison-shell comparison-accordion">
  <section class="comparison-hero comparison-accordion-intro">
    <h1>${title}</h1>
    <p>${intro}</p>
  </section>
  <div class="comparison-grid comparison-accordion-grid">
${cards}
  </div>
</main>
</body>
</html>
`);
}
