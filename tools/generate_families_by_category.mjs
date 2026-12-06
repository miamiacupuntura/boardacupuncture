import { readFileSync, writeFileSync } from 'node:fs';
import { studyGuideReturn } from './study_guide_navigation.mjs';

const readJson = name => JSON.parse(readFileSync(new URL(`./data/${name}.json`, import.meta.url), 'utf8'));
const categories = readJson('ncbahm_2026_formula_categories');
const notes = readJson('families_by_category');
const families = {
  'release-exterior': ['Ma Huang Tang', 'Gui Zhi Tang'],
  'clear-heat': ['Bai Hu Tang', 'Ma Huang Tang'],
  purge: ['Cheng Qi Tang', 'Zeng Ye Tang'],
  harmonize: ['Xiao Chai Hu Tang', 'Gui Zhi Tang', 'Xiao Yao San', 'Ban Xia Xie Xin Tang', 'Si Ni San'],
  'expel-damp': ['Wu Ling San', 'Ping Wei San', 'Si Miao Wan'],
  'warm-interior': ['Li Zhong Wan', 'Jian Zhong Tang', 'Gui Zhi Tang', 'Si Ni Tang', 'Dang Gui Si Ni Tang'],
  tonify: ['Si Jun Zi Tang', 'Si Wu Tang', 'Liu Wei Di Huang Wan', 'Zuo Gui / You Gui'],
  'regulate-qi': ['Si Ni San'],
  'invigorate-blood': ['Zhu Yu Tang', 'Cheng Qi Tang'],
  'stabilize-bind': ['Gui Zhi Tang', 'Si Shen Wan'],
  'calm-shen': ['Xiao Chai Hu Tang'],
  'expel-wind': ['Chuan Xiong Cha Tiao San'],
  'transform-phlegm': ['Er Chen Tang'],
  digestive: ['Bao He Wan'],
  'dispel-summerheat': ['Liu Yi San'],
  'exterior-interior-excess': ['Xiao Chai Hu Tang'],
  'treat-dryness': ['Zeng Ye Tang'],
  'treat-abscesses': [],
};
if (categories.length !== Object.keys(notes).length ||
    categories.some(({key}) => notes[key]?.length !== 2 || notes[key].some(note => !note))) {
  throw new Error('Each formula category requires a Spanish and English note');
}
if (categories.some(({key}) => !Object.hasOwn(families, key))) {
  throw new Error('Each formula category requires a family list, which may be empty');
}

const escapeHtml = value => value.replace(/[&<>"]/g, char => ({'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;'}[char]));
const emphasize = value => escapeHtml(value)
  .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
  .replace(/\*([^*]+)\*/g, '<em>$1</em>');

for (const language of ['en', 'es']) {
  const es = language === 'es';
  const suffix = es ? '-es' : '';
  const alternate = `families-by-category${es ? '' : '-es'}.html`;
  const title = es ? 'Familias por categoría' : 'Families by Category';
  const audioParams = new URLSearchParams({
    topic: 'secondary-study-guide',
    lesson: 'families-by-category',
    lang: language,
    return: '/blocks/myprogress/study-guide.php?area=herbology&view=library',
  });
  const audioReturn = `/blocks/myprogress/herbology-audio-review.php?${audioParams}#families-by-category`;
  const rows = categories.map(({key,en,es: spanish}) => {
    const familyItems = families[key].map(name =>
      `<li>${escapeHtml(es ? `La familia ${name}` : `${name} Family`)}</li>`
    ).join('');
    const familyList = familyItems
      ? `<ul class="families-by-category__family-list" role="list">${familyItems}</ul>`
      : '';
    return `      <tr>
        <th scope="row"><a href="formula-category-map${suffix}.html?category=${key}">${escapeHtml(es ? spanish : en)}</a>${es ? `<span>${escapeHtml(en)}</span>` : ''}${familyList}</th>
        <td>${emphasize(notes[key][es ? 0 : 1])}</td>
      </tr>`;
  }).join('\n');

  writeFileSync(new URL(`../study-guide/comparisons/families-by-category${suffix}.html`, import.meta.url), `<!doctype html>
<html lang="${language}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>${title} | AcupunctureTests</title>
  <link rel="alternate" hreflang="${es ? 'en' : 'es'}" href="${alternate}">
  <link rel="stylesheet" href="comparisons.css?v=20261026-2">
  <link rel="stylesheet" href="families-by-category.css?v=4">
</head>
<body>
<header class="comparison-topbar">
  <div class="comparison-shell comparison-topbar__inner families-by-category__nav">
    <div class="families-by-category__return-links">
      <a class="comparison-back families-by-category__audio-return" id="herbology-audio-reference-return" href="${escapeHtml(audioReturn)}">${es ? '← Volver al audio' : '← Back to audio'}</a>
      ${studyGuideReturn(es)}
    </div>
    <a class="comparison-back" href="${alternate}">${es ? 'English' : 'Español'}</a>
  </div>
</header>
<main class="comparison-shell study-note families-by-category">
  <h1 class="study-note__title">${title}</h1>
  <p>${es ? 'Parte de una categoría para identificar qué fórmulas comparten una base y cuáles se estudian por comparación.' : 'Start with a category to find formulas that share a base and formulas worth comparing.'}</p>
  <section class="families-by-category__audio" aria-labelledby="audio-review-title">
    <h2 id="audio-review-title">${es ? 'Repaso en audio' : 'Audio Review'}</h2>
    <audio controls preload="none" aria-labelledby="audio-review-title">
      <source src="families-by-category-review-${language}.mp3" type="audio/mpeg">
      <a href="families-by-category-review-${language}.mp3">${es ? 'Descargar el audio' : 'Download the audio'}</a>
    </audio>
  </section>
  <table>
    <thead><tr><th scope="col">${es ? 'Categoría del Study Guide' : 'Study Guide category'}</th><th scope="col">${es ? 'Familias y ramas' : 'Families and branches'}</th></tr></thead>
    <tbody>
${rows}
    </tbody>
  </table>
</main>
</body>
</html>
`);
}
