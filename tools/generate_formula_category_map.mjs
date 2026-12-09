import { readFileSync, writeFileSync } from 'node:fs';
import { studyGuideReturn } from './study_guide_navigation.mjs';

const source = new URL('./data/ncbahm_2026_formula_categories.json', import.meta.url);
const output = new URL('../study-guide/comparisons/', import.meta.url);
const categories = JSON.parse(readFileSync(source, 'utf8'));
const formulas = categories.flatMap(category => category.formulas);
if (formulas.length !== 181 || new Set(formulas).size !== formulas.length ||
    new Set(categories.map(category => category.key)).size !== categories.length) {
  throw new Error('Expected 181 unique Appendix C formulas with unique category keys');
}

const reference = 'https://www.ncbahm.org/wp-content/uploads/pdf/NCBAHM_CH_Exam_Content_Outline-w-Bibliography_Jan_2026.pdf#page=18';
const library = '/blocks/myprogress/study-guide.php?area=herbology&view=library';
const escapeHtml = value => value.replace(/[&<>"]/g, char => ({'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;'}[char]));

for (const language of ['en', 'es']) {
  const es = language === 'es';
  const alternate = `formula-category-map${es ? '' : '-es'}.html`;
  const title = es ? 'Mapa de categorías de fórmulas' : 'Formula Category Map';
  const searchLabel = es ? 'Buscar fórmula o categoría' : 'Search formula or category';
  const audioParams = new URLSearchParams({topic:'main-study-guide', lang:language, return:library});
  const audio = `/blocks/myprogress/herbology-audio-review.php?${audioParams}#formula-category-map`;
  const groups = categories.map(category => {
    const links = category.formulas.map(name => {
      const params = new URLSearchParams({formula:name, sort:'az', from:'library'});
      if (es) params.set('lang', 'es');
      return `    <li><a href="/blocks/myprogress/formula-list.php?${escapeHtml(params.toString())}">${escapeHtml(name)}</a></li>`;
    }).join('\n');
    return `<details class="category-map__branch" data-category="${category.key}">
  <summary><span data-category-name>${escapeHtml(category[language])}</span> <span class="category-map__count" data-category-count>${category.formulas.length}</span></summary>
  <ul>
${links}
  </ul>
</details>`;
  }).join('\n');

  writeFileSync(new URL(`formula-category-map${es ? '-es' : ''}.html`, output), `<!doctype html>
<html lang="${language}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>${title} | AcupunctureTests</title>
  <link rel="alternate" hreflang="${es ? 'en' : 'es'}" href="${alternate}">
  <link rel="stylesheet" href="comparisons.css?v=20261026-2">
  <link rel="stylesheet" href="formula-category-map.css?v=2">
  <script defer src="formula-category-map.js?v=1"></script>
</head>
<body>
<header class="comparison-topbar">
  <div class="comparison-shell comparison-topbar__inner category-map__topbar">
    <div class="category-map__return">
      ${studyGuideReturn(es)}
      <a class="comparison-back category-map__audio" href="${escapeHtml(audio)}">${es ? '← Volver al audio' : '← Back to audio'}</a>
    </div>
    <a class="comparison-back" data-map-language href="${alternate}">${es ? 'English' : 'Español'}</a>
  </div>
</header>
<main class="comparison-shell">
  <section class="comparison-hero category-map__hero">
    <p class="comparison-eyebrow">${es ? 'NCBAHM 2026 · Apéndice C' : 'NCBAHM 2026 · Appendix C'}</p>
    <h1>${title}</h1>
    <p>${es ? 'Abre una categoría o busca una fórmula por su nombre. Selecciona la fórmula para abrir su ficha.' : 'Open a category or search for a formula by name. Select a formula to open its study card.'}</p>
  </section>
  <section class="comparison-tools comparison-tools--search-only" data-map-tools hidden>
    <label>
      <span class="sr-only">${searchLabel}</span>
      <input class="comparison-search" type="search" data-map-search placeholder="${searchLabel}">
    </label>
  </section>
  <section class="category-map" aria-labelledby="category-map-title">
    <header class="comparison-summary">
      <h2 id="category-map-title">${es ? 'Categorías de estudio' : 'Study categories'}</h2>
      <p role="status"><span data-map-count>181</span> ${es ? 'de 181 fórmulas' : 'of 181 formulas'}</p>
    </header>
${groups}
    <p class="comparison-empty" data-map-empty hidden>${es ? 'No hay fórmulas que coincidan con la búsqueda.' : 'No formulas match your search.'}</p>
  </section>
  <p><a href="${reference}">${es ? 'Consultar el listado oficial del Apéndice C' : 'View the official Appendix C roster'}</a></p>
</main>
</body>
</html>
`);
}
