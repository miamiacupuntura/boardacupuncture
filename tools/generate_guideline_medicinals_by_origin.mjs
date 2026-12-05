import { readFileSync, writeFileSync } from 'node:fs';

const source = new URL('./data/ncbahm_2026_appendix_a_herbs.txt', import.meta.url);
const output = new URL('../study-guide/comparisons/', import.meta.url);
const studyGuide = '/blocks/myprogress/study-guide.php?area=herbology&view=library';
const animal = new Set([
  'Bai Hua She', 'Bai Jiang Can', 'Bie Jia', 'Chan Tui', 'Di Long', 'E Jiao',
  'Feng Mi', 'Ge Jie', 'Gui Ban', 'Hai Piao Xiao', 'Ji Nei Jin', 'Ling Yang Jiao',
  'Lu Rong', 'Mu Li', 'Niu Huang', 'Quan Xie', 'Sang Piao Xiao', 'She Xiang',
  'Shi Jue Ming', 'Shui Niu Jiao', 'Tu Bie Chong', 'Wu Gong', 'Wu Ling Zhi', 'Zhen Zhu',
]);
const mineral = new Map([
  ['Chi Shi Zhi', ['Herbs that Stabilize and Bind', 'Hierbas que estabilizan y astringen']],
  ['Ci Shi', ['Substances that Anchor, Settle, and Calm the Spirit', 'Sustancias que anclan y calman el Shen']],
  ['Dai Zhe Shi', ['Substances that Extinguish Wind and Stop Tremors', 'Sustancias que extinguen el Viento y detienen los temblores']],
  ['Hua Shi', ['Herbs that Drain Dampness', 'Hierbas que drenan la Humedad']],
  ['Liu Huang', ['Substances for External Application', 'Sustancias de aplicación externa']],
  ['Long Gu', ['Substances that Anchor, Settle, and Calm the Spirit', 'Sustancias que anclan y calman el Shen']],
  ['Mang Xiao', ['Downward-Draining Purgatives', 'Purgantes que drenan hacia abajo']],
  ['Shi Gao', ['Herbs that Clear Heat and Drain Fire', 'Hierbas que aclaran el Calor y drenan el Fuego']],
]);
const groups = { animal: [], mineral: [], plant: [] };
const names = new Set();
for (const line of readFileSync(source, 'utf8').trim().split(/\r?\n/)) {
  const match = line.match(/^(.+?) \((.+)\)$/);
  if (!match || names.has(match[1])) throw new Error(`Invalid Appendix A row: ${line}`);
  const [, name, latin] = match;
  names.add(name);
  groups[animal.has(name) ? 'animal' : mineral.has(name) ? 'mineral' : 'plant'].push({name, latin});
}
if (groups.animal.length !== 24 || groups.mineral.length !== 8 || groups.plant.length !== 272) {
  throw new Error('Expected 24 animal, 8 mineral and 272 plant and fungal entries');
}

const esc = value => value.replace(/[&<>"]/g, char => ({'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;'}[char]));
const text = {
  en: {
    title: 'Guideline Medicinals by Origin', back: '← Back to audio',
    studyGuide: '← Back to Study Guide', language: 'Español',
    source: 'NCBAHM 2026 · Appendix A · 304 medicinal substances',
    intro: 'Compare the medicinal substances in the guideline by origin.',
    filter: 'Filter by origin', count: 'entries', pharmaceutical: 'Pharmaceutical name', category: 'Bensky category',
    mineralNote: 'Includes inorganic and fossilized materials. Long Gu is grouped here because it is fossilized, mineralized bone.',
    labels: {animal: 'Animal', mineral: 'Mineral', plant: 'Plant & fungal'},
    headings: {animal: 'Animal-derived', mineral: 'Mineral-derived', plant: 'Plant and fungal'},
  },
  es: {
    title: 'Sustancias medicinales de la guía por origen', back: '← Volver al audio',
    studyGuide: '← Volver a la guía de estudio', language: 'English',
    source: 'NCBAHM 2026 · Apéndice A · 304 sustancias medicinales',
    intro: 'Compara las sustancias medicinales de la guía según su origen.',
    filter: 'Filtrar por origen', count: 'entradas', pharmaceutical: 'Nombre farmacéutico', category: 'Categoría de Bensky',
    mineralNote: 'Incluye materiales inorgánicos y fosilizados. Long Gu se agrupa aquí porque es hueso fosilizado y mineralizado.',
    labels: {animal: 'Animal', mineral: 'Mineral', plant: 'Vegetal y fúngico'},
    headings: {animal: 'De origen animal', mineral: 'De origen mineral', plant: 'De origen vegetal y fúngico'},
  },
};

for (const [language, copy] of Object.entries(text)) {
  const isSpanish = language === 'es';
  const alternate = `guideline-herbs-by-origin${isSpanish ? '' : '-es'}.html`;
  const params = new URLSearchParams({
    topic: 'secondary-study-guide', lang: language,
    return: studyGuide,
  });
  const audio = `/blocks/myprogress/herbology-audio-review.php?${params}#guideline-medicinals-by-origin`;
  const filters = Object.entries(groups).map(([id, items]) =>
    `<button type="button" data-origin-filter="${id}" aria-controls="origin-${id}" aria-pressed="false">${esc(copy.labels[id])} · ${items.length}</button>`).join('\n  ');
  const panels = Object.entries(groups).map(([id, items]) => {
    const cards = items.map(({name, latin}) => {
      const category = mineral.get(name);
      return `    <article class="origin-card">
      <h3>${esc(name)}</h3>
      <p><strong>${copy.pharmaceutical}</strong> ${esc(latin)}</p>${category ? `\n      <p><strong>${copy.category}</strong> ${esc(category[Number(isSpanish)])}</p>` : ''}
    </article>`;
    }).join('\n');
    return `<section id="origin-${id}" class="origin-section" aria-labelledby="heading-${id}">
  <div class="origin-section__header">
    <h2 id="heading-${id}">${copy.headings[id]}</h2>
    <span>${items.length} ${copy.count}</span>${id === 'mineral' ? `\n    <p>${copy.mineralNote}</p>` : ''}
  </div>
  <div class="origin-grid">
${cards}
  </div>
</section>`;
  }).join('\n');
  const html = `<!doctype html>
<html lang="${language}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>${copy.title} | AcupunctureTests</title>
  <link rel="alternate" hreflang="${isSpanish ? 'en' : 'es'}" href="${alternate}">
  <link rel="stylesheet" href="comparisons.css?v=20261026-2">
  <link rel="stylesheet" href="guideline-herbs-by-origin.css?v=2">
  <script defer src="guideline-herbs-by-origin.js?v=1"></script>
</head>
<body>
<header class="comparison-topbar">
  <div class="comparison-shell comparison-topbar__inner origin-topbar">
    <div class="origin-return-links">
      <a class="comparison-back origin-audio" id="herbology-audio-reference-return" href="${esc(audio)}">${copy.back}</a>
      <a class="comparison-back" href="${esc(studyGuide)}">${copy.studyGuide}</a>
    </div>
    <a class="comparison-back" data-origin-language href="${alternate}">${copy.language}</a>
  </div>
</header>
<main class="comparison-shell">
  <div class="comparison-hero">
    <p class="comparison-kicker">${copy.source}</p>
    <h1>${copy.title}</h1>
    <p>${copy.intro}</p>
  </div>
  <div class="origin-filters" role="group" aria-label="${copy.filter}" hidden>
  ${filters}
  </div>
  <p class="sr-only" data-origin-status role="status"></p>
${panels}
</main>
</body>
</html>
`;
  writeFileSync(new URL(`guideline-herbs-by-origin${isSpanish ? '-es' : ''}.html`, output), html);
}
