import { readFileSync, writeFileSync } from 'node:fs';
import { audioReviewReturn } from './study_guide_navigation.mjs';

const readJson = path => JSON.parse(readFileSync(new URL(path, import.meta.url), 'utf8'));
const output = new URL('../study-guide/comparisons/', import.meta.url);
const formulas = readJson('./data/chief-herbs-formulas.json');
const official = readJson('../study-guide/comparisons/formula-practice-data.json').formulas;
if (formulas.length !== 63 || official.length !== formulas.length ||
    formulas.some((row, i) => row.number !== official[i].number ||
      row.name !== official[i].name || !row.kings || !row.action || !row.actionEs)) {
  throw new Error('Chief herb records must match the 63 formulas in the Study Guide');
}

const library = '/blocks/myprogress/study-guide.php?area=herbology&view=library';
const esc = value => value.replace(/[&<>"]/g, char => ({'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;'}[char]));

for (const language of ['en', 'es']) {
  const es = language === 'es';
  const page = `chief-herbs-property${es ? '-es' : ''}.html`;
  const alternate = `chief-herbs-property${es ? '' : '-es'}.html`;
  const title = es ? 'Hierbas principales y acciones de las fórmulas' : 'Chief Herbs and Formula Actions';
  const cards = formulas.map(row => {
    const formulaParams = new URLSearchParams({formula:row.name, sort:'az', from:'library'});
    if (es) formulaParams.set('lang','es');
    const category = es ? row.categoryEs : row.category;
    const action = es ? row.actionEs : row.action;
    const herb = es ? row.kings : row.kings.replace(' (según linaje)', ' (varies by lineage)');
    const example = row.name === 'Bu Zhong Yi Qi Tang';
    const id = example ? ' id="bu-zhong-yi-qi-tang"' : '';
    const player = example ? '<div data-comparison-accordion-audio></div>' : '';
    return `<details class="comparison-card comparison-accordion-item"${id} data-sequence="${row.number}" data-search="${esc(`${row.name} ${herb} ${category}`)}">
  <summary><h3 class="chief-formula-heading"><span>${esc(row.name)}</span><span class="chief-formula-herbs">${es ? 'Hierba principal' : 'Chief herb'} · ${esc(herb)}</span></h3></summary>
  <div class="study-note comparison-accordion-content">
    <p class="comparison-card__type">${esc(category)}</p>
    <p><strong>${es ? 'Acción de la fórmula' : 'Formula action'}</strong> · ${esc(action)}</p>
${player}
    <a class="comparison-card__open comparison-accordion-reader-link" href="/blocks/myprogress/formula-list.php?${esc(formulaParams.toString())}">${es ? 'Abrir ficha' : 'Open formula card'} →</a>
  </div>
</details>`;
  }).join('\n');

  writeFileSync(new URL(page, output), `<!doctype html>
<html lang="${language}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>${title} | AcupunctureTests</title>
  <link rel="alternate" hreflang="${es ? 'en' : 'es'}" href="${alternate}">
  <link rel="stylesheet" href="comparisons.css?v=20261026-2">
  <link rel="stylesheet" href="comparison-accordion.css?v=2">
  <script defer src="comparisons.js?v=20261205-12"></script>
  <script defer src="comparison-accordion.js?v=2"></script>
</head>
<body>
<header class="comparison-topbar">
  <div class="comparison-shell comparison-topbar__inner" style="flex-wrap:wrap;padding-block:10px;gap:8px">
    <div style="display:flex;flex-wrap:wrap;gap:8px">
      ${audioReviewReturn(language, 'secondary-study-guide', 'chief-herbs-property')}
      <a class="comparison-back" href="${esc(library)}">${es ? '← Volver a la guía de estudio' : '← Back to Study Guide'}</a>
    </div>
    <a class="comparison-back" data-filter-language href="${alternate}">${es ? 'English' : 'Español'}</a>
  </div>
</header>
<main class="comparison-shell comparison-accordion">
  <section class="comparison-hero comparison-accordion-intro">
    <p class="comparison-eyebrow">${es ? 'NCBAHM 2026 · Apéndice C' : 'NCBAHM 2026 · Appendix C'}</p>
    <h1>${title}</h1>
    <p>${es ? 'Busca una hierba principal y compara la acción de las fórmulas en las que aparece.' : 'Find a chief herb and compare the actions of the formulas it leads.'}</p>
  </section>
  <section class="comparison-accordion-tools" data-comparison-filter-mode="categories">
    <label>
      <span class="sr-only">${es ? 'Buscar por hierba, fórmula o categoría' : 'Search by herb, formula, or category'}</span>
      <input class="comparison-search" type="search" placeholder="${es ? 'Buscar hierba, fórmula o categoría' : 'Search herb, formula, or category'}" data-comparison-search>
    </label>
  </section>
  <section aria-labelledby="chief-herb-results">
    <header class="comparison-summary">
      <h2 id="chief-herb-results">${es ? 'Fórmulas de la guía' : 'Guideline formulas'}</h2>
      <p role="status"><span data-visible-count>63</span> ${es ? 'de 63 fórmulas' : 'of 63 formulas'}</p>
    </header>
    <div class="comparison-grid comparison-accordion-grid" data-comparison-grid>
${cards}
    </div>
    <p class="comparison-empty" data-comparison-empty hidden>${es ? 'Ninguna fórmula coincide con la búsqueda.' : 'No formulas match your search.'}</p>
  </section>
</main>
</body>
</html>
`);

  const mapPage = `chief-herbs-formula-map${es ? '-es' : ''}.html`;
  writeFileSync(new URL(mapPage, output), `<!doctype html>
<html lang="${language}">
<head>
  <meta charset="utf-8">
  <title>${title} | AcupunctureTests</title>
  <link rel="canonical" href="${page}">
  <script>location.replace('${page}' + location.search + location.hash);</script>
  <noscript><meta http-equiv="refresh" content="0;url=${page}"></noscript>
</head>
<body><a href="${page}">${title}</a></body>
</html>
`);
}
