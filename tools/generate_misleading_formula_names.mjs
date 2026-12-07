import { writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { audioReviewReturn, studyGuideReturn } from './study_guide_navigation.mjs';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '../study-guide/comparisons');
const cssVersion = '20261026-2';

const entries = [
  {
    number: 1, slug: 'wen-dan-misleading-formula-name', title: 'Wēn Dǎn Tāng 温胆汤',
    search: 'wen dan tang warm gallbladder cool phlegm heat timid insomnia palpitations nausea ban xia zhu ru zhi shi chen pi',
    en: { summary: '“Warm the Gallbladder” is functionally a cooling Phlegm-Heat formula.', literal: 'The name sounds like a warm Interior-Cold prescription.', reality: 'Bàn Xià, Zhú Rú, Zhǐ Shí, Chén Pí, Fú Líng and assistants clear/transform Phlegm-Heat and restore the Gallbladder’s calm, decisive nature.', clue: 'Timidity, insomnia, palpitations, dizziness or nausea with Phlegm-Heat signs.', memory: 'Wēn describes restoring a gentle, harmonious Gallbladder—not necessarily raising temperature.', safety: 'Use processed Bàn Xià. New severe palpitations, syncope, neurologic deficit or persistent vomiting requires medical evaluation.' },
    es: { summary: '“Calentar la Vesícula” es funcionalmente una fórmula fresca para Flema-Calor.', literal: 'El nombre parece una receta caliente para Frío Interior.', reality: 'Bàn Xià, Zhú Rú, Zhǐ Shí, Chén Pí, Fú Líng y asistentes aclaran/transforman Flema-Calor y restauran naturaleza tranquila/decisiva de Vesícula.', clue: 'Timidez, insomnio, palpitaciones, mareo o náusea con signos Flema-Calor.', memory: 'Wēn describe restaurar una Vesícula gentil y armoniosa, no necesariamente subir temperatura.', safety: 'Usar Bàn Xià procesada. Palpitaciones graves nuevas, síncope, déficit neurológico o vómito persistente requiere evaluación médica.' }
  },
  {
    number: 2, slug: 'bu-yang-huan-wu-misleading-formula-name', title: 'Bǔ Yáng Huán Wǔ Tāng 补阳还五汤',
    search: 'bu yang huan wu tang tonify yang restore five not yang huang qi qi deficiency blood stasis post stroke hemiplegia dang gui chuan xiong tao ren hong hua di long',
    en: { summary: 'Despite “supplement Yang,” the formula primarily tonifies Qi and moves Blood after stroke.', literal: 'The title appears to promise a Kidney-Yang tonic.', reality: 'A very large Huáng Qí emphasis supplements Qi while Dāng Guī Wěi, Chì Sháo, Chuān Xiōng, Táo Rén, Hóng Huā and Dì Lóng move Blood and channels.', clue: 'Chronic post-stroke weakness or hemiplegia from Qi deficiency with Blood stasis—not acute stroke treatment.', memory: 'Huáng Qí supplies the pushing Qi; the remaining herbs reopen the “five tenths” of the body.', safety: 'Sudden facial droop, one-sided weakness, speech change or severe headache is an emergency stroke protocol. Blood-moving herbs require anticoagulant/bleeding screening.' },
    es: { summary: 'Aunque dice “suplementar Yang”, principalmente tonifica Qi y mueve Sangre tras ictus.', literal: 'El título parece prometer un tónico de Yang renal.', reality: 'Una dosis muy grande de Huáng Qí suplementa Qi mientras Dāng Guī Wěi, Chì Sháo, Chuān Xiōng, Táo Rén, Hóng Huā y Dì Lóng mueven Sangre/canales.', clue: 'Debilidad o hemiplejia crónica posictus por deficiencia Qi con estasis, no tratamiento del ictus agudo.', memory: 'Huáng Qí aporta Qi que empuja; las demás reabren las “cinco décimas” del cuerpo.', safety: 'Caída facial súbita, debilidad unilateral, alteración del habla o cefalea grave exige protocolo de ictus. Revisar anticoagulantes/sangrado.' }
  },
  {
    number: 3, slug: 'dang-gui-bu-xue-misleading-formula-name', title: 'Dāng Guī Bǔ Xuè Tāng 当归补血汤',
    search: 'dang gui bu xue tang tonify blood mostly huang qi five to one qi makes blood blood loss deficiency fever',
    en: { summary: 'The Blood-tonifying formula named for Dāng Guī is mostly Huáng Qí.', literal: 'The title suggests Dāng Guī should dominate the prescription.', reality: 'Huáng Qí and Dāng Guī are classically used in a 5:1 ratio: abundant Qi generates and holds Blood.', clue: 'Blood deficiency after loss with floating deficiency Heat, fatigue or weak recovery.', memory: 'Five parts Qi build one part Blood.', safety: 'Identify and control the source of blood loss. Heavy bleeding, faintness, chest pain or pregnancy-related bleeding requires urgent care.' },
    es: { summary: 'La fórmula que tonifica Sangre y lleva Dāng Guī en el nombre es principalmente Huáng Qí.', literal: 'El título sugiere que Dāng Guī domina la receta.', reality: 'Huáng Qí y Dāng Guī se usan clásicamente 5:1: Qi abundante genera y contiene Sangre.', clue: 'Deficiencia Sangre tras pérdida con Calor flotante por deficiencia, fatiga o recuperación débil.', memory: 'Cinco partes de Qi construyen una parte de Sangre.', safety: 'Identificar/controlar fuente de pérdida. Sangrado abundante, desmayo, dolor torácico o sangrado en embarazo exige urgencias.' }
  },
  {
    number: 4, slug: 'yu-nu-jian-misleading-formula-name', title: 'Yù Nǚ Jiān 玉女煎',
    search: 'yu nu jian jade woman not gynecology stomach heat kidney yin deficiency toothache bleeding gums shi gao shu di zhi mu mai dong niu xi',
    en: { summary: '“Jade Woman” is not a gynecology formula—it treats Stomach Heat with Kidney Yin deficiency.', literal: 'The poetic name can misdirect the learner toward women’s health.', reality: 'Shí Gāo clears blazing Stomach Heat while Shú Dì, Zhī Mǔ and Mài Dōng support Yin; Niú Xī guides downward.', clue: 'Toothache, bleeding/swollen gums, thirst and hunger with underlying Yin deficiency.', memory: 'Jade Woman cools the face and teeth while protecting deep Kidney water.', safety: 'Dental abscess, facial swelling, fever, difficulty swallowing or spreading infection requires urgent dental/medical care.' },
    es: { summary: '“Mujer de Jade” no es fórmula ginecológica: trata Calor de Estómago con deficiencia Yin renal.', literal: 'El nombre poético puede dirigir erróneamente a salud femenina.', reality: 'Shí Gāo aclara Calor ardiente de Estómago; Shú Dì, Zhī Mǔ y Mài Dōng apoyan Yin; Niú Xī guía abajo.', clue: 'Dolor dental, encías hinchadas/sangrantes, sed y hambre con deficiencia Yin subyacente.', memory: 'Mujer de Jade enfría cara/dientes mientras protege agua renal profunda.', safety: 'Absceso dental, edema facial, fiebre, dificultad para tragar o infección extendida exige atención dental/médica urgente.' }
  },
  {
    number: 5, slug: 'xi-jiao-di-huang-misleading-formula-name', title: 'Xī Jiǎo Dì Huáng Tāng 犀角地黄汤',
    search: 'xi jiao di huang tang rhinoceros horn no rhino water buffalo horn shui niu jiao cool blood heat bleeding rash delirium wildlife regulation',
    en: { summary: 'The historical title says rhinoceros horn, but modern lawful practice does not use rhino horn.', literal: 'A literal reading appears to require Xī Jiǎo (rhinoceros horn).', reality: 'Shuǐ Niú Jiǎo (water-buffalo horn), with adjusted dosing where permitted, replaces the illegal/obsolete Xī Jiǎo alongside Shēng Dì, Chì Sháo and Mǔ Dān Pí.', clue: 'Heat entering nutritive/Blood levels with bleeding, rash, high fever or delirium.', memory: 'Keep the historical formula name; replace the prohibited wildlife substance.', safety: 'Never source rhinoceros horn. High fever, delirium or significant bleeding is an emergency requiring biomedical care.' },
    es: { summary: 'El título histórico dice cuerno de rinoceronte, pero la práctica legal moderna no lo usa.', literal: 'Lectura literal parece exigir Xī Jiǎo (cuerno de rinoceronte).', reality: 'Shuǐ Niú Jiǎo (búfalo de agua), con dosis ajustada donde se permite, sustituye Xī Jiǎo ilegal/obsoleto junto a Shēng Dì, Chì Sháo y Mǔ Dān Pí.', clue: 'Calor entra niveles nutritivo/Sangre con sangrado, erupción, fiebre alta o delirio.', memory: 'Conservar nombre histórico; sustituir sustancia de fauna prohibida.', safety: 'Nunca obtener cuerno de rinoceronte. Fiebre alta, delirio o sangrado importante es emergencia biomédica.' }
  },
  {
    number: 6, slug: 'two-juan-bi-tang-misleading-formula-name', title: 'Two Formulas Called Juān Bì Tāng 蠲痹汤',
    search: 'juan bi tang two formulas same name wind cold damp general bi shoulder arm qi blood deficiency huang qi jiang huang',
    en: { summary: 'Two historical prescriptions share exactly the same name but target different Bi presentations.', literal: 'The title “Remove Painful Obstruction Decoction” does not identify which source formula is meant.', reality: 'Chéng Zhōng-Líng’s 1732 version treats general Wind-Cold-Damp Bi; an older Huáng Qí–Jiāng Huáng version emphasizes shoulder/arm pain in Qi-Blood deficiency.', clue: 'If the ingredient list features Huáng Qí and Jiāng Huáng, choose the upper-limb deficiency version.', memory: 'Same title: check author, ingredients and body region.', safety: 'Do not dispense from title alone. New weakness, hot swollen joint with fever, trauma or suspected infection requires medical evaluation.' },
    es: { summary: 'Dos prescripciones históricas comparten exactamente el nombre pero tratan presentaciones Bi distintas.', literal: '“Decocción para Eliminar Obstrucción Dolorosa” no identifica qué versión se pide.', reality: 'Versión de Chéng Zhōng-Líng de 1732 trata Bi general Viento-Frío-Humedad; versión antigua Huáng Qí–Jiāng Huáng enfatiza hombro/brazo en deficiencia Qi-Sangre.', clue: 'Si ingredientes destacan Huáng Qí y Jiāng Huáng, elegir versión de deficiencia del miembro superior.', memory: 'Mismo título: comprobar autor, ingredientes y región corporal.', safety: 'No dispensar por título solo. Debilidad nueva, articulación caliente con fiebre, trauma o infección sospechada requiere evaluación médica.' }
  }
];

function esc(value) {
  return String(value).replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');
}

function comparisonSections(entry, language) {
  const es = language === 'es';
  const data = entry[language];
  return `<section class="study-note__block"><h2 class="study-note__heading">${es ? 'Nombre frente a realidad' : 'Name versus reality'}</h2><table class="study-note__focus"><tbody><tr><th>${es ? 'Lo que parece' : 'What it suggests'}</th><td>${esc(data.literal)}</td></tr><tr><th>${es ? 'Realidad' : 'Reality'}</th><td>${esc(data.reality)}</td></tr></tbody></table></section>
<section class="study-note__block"><h2 class="study-note__heading study-note__heading--orange">${es ? 'Cómo responder' : 'How to answer'}</h2><table class="study-note__focus"><tbody><tr><th>${es ? 'Pista decisiva' : 'Decisive clue'}</th><td>${esc(data.clue)}</td></tr><tr><th>${es ? 'Memoria' : 'Memory'}</th><td>${esc(data.memory)}</td></tr></tbody></table></section>
<section class="study-note__block"><h2 class="study-note__heading study-note__heading--purple">${es ? 'Seguridad' : 'Safety'}</h2><table class="study-note__focus"><tbody><tr><th>${es ? 'Alerta' : 'Alert'}</th><td>${esc(data.safety)}</td></tr></tbody></table></section>`;
}

function detailPage(entry, language) {
  const es = language === 'es';
  const data = entry[language];
  const index = `misleading-formula-names${es ? '-es' : ''}.html`;
  const alternate = `${entry.slug}${es ? '' : '-es'}.html`;
  const audioReturn = entry.slug === 'dang-gui-bu-xue-misleading-formula-name'
    ? audioReviewReturn(language, 'secondary-study-guide', 'misleading-formula-names')
    : '';
  return `<!doctype html><html lang="${es ? 'es' : 'en'}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="${esc(data.summary)}"><title>${esc(entry.title)} | ${es ? 'Nombres Engañosos' : 'Misleading Formula Names'} | AcupunctureTests</title><link rel="alternate" hreflang="${es ? 'en' : 'es'}" href="${alternate}"><link rel="stylesheet" href="comparisons.css?v=${cssVersion}"></head><body>
<header class="comparison-topbar"><div class="comparison-shell comparison-topbar__inner"><a class="comparison-brand" href="${index}"><span class="comparison-brand__mark" aria-hidden="true">☯</span><span>${es ? 'Nombres Engañosos' : 'Misleading Formula Names'}</span></a><span style="display:flex;gap:8px;flex-wrap:wrap">${audioReturn}<a class="comparison-back" href="${alternate}">${es ? 'English' : 'Español'}</a><a class="comparison-back" href="${index}">${es ? '← Volver' : '← Back'}</a></span></div></header>
<main class="comparison-shell"><article class="study-note"><p class="comparison-eyebrow">${es ? `Nombre engañoso ${entry.number} de 6` : `Misleading name ${entry.number} of 6`}</p><h1 class="study-note__title">${esc(entry.title)}</h1><p>${esc(data.summary)}</p>
${comparisonSections(entry, language)}
</article></main><footer class="comparison-footer"><div class="comparison-shell">${es ? 'Grupo 11 · El nombre no es la estrategia' : 'Group 11 · The name is not the strategy'}</div></footer></body></html>`;
}

function indexPage(language) {
  const es = language === 'es';
  const suffix = es ? '-es' : '';
  const cards = entries.map(entry => {
    const data = entry[language];
    const audio = entry.slug === 'dang-gui-bu-xue-misleading-formula-name' ? '<div data-comparison-accordion-audio></div>' : '';
    return `<details class="comparison-card comparison-accordion-item" data-type="misleading-formula-names" data-sequence="${entry.number}" data-search="${esc(entry.search)}">
  <summary><h3>${esc(entry.title)}</h3></summary>
  <div class="study-note comparison-accordion-content">
    <p>${esc(data.summary)}</p>${audio}
    ${comparisonSections(entry, language)}
    <a class="comparison-card__open comparison-accordion-reader-link" data-chapter-url="${entry.slug}${suffix}.html" data-chapter-number="${entry.number}" href="continuous-reader.html?group=misleading-formula-names&amp;lang=${language}&amp;chapter=${entry.number}">${es ? 'Lectura continua →' : 'Continuous reading →'}</a>
  </div>
</details>`;
  }).join('\n');
  return `<!doctype html><html lang="${es ? 'es' : 'en'}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="${es ? 'Fórmulas cuyo nombre literal puede ocultar su estrategia clínica real.' : 'Formulas whose literal name can hide their real clinical strategy.'}"><title>${es ? 'Nombres Engañosos de Fórmulas' : 'Misleading Formula Names'} | AcupunctureTests</title><link rel="alternate" hreflang="${es ? 'en' : 'es'}" href="misleading-formula-names${es ? '' : '-es'}.html"><link rel="stylesheet" href="comparisons.css?v=${cssVersion}"><link rel="stylesheet" href="comparison-accordion.css?v=1"><script defer src="comparisons.js?v=20261026-3"></script><script defer src="comparison-accordion.js?v=1"></script></head><body>
<header class="comparison-topbar"><div class="comparison-shell comparison-topbar__inner"><span class="comparison-brand"><span class="comparison-brand__mark" aria-hidden="true">☯</span><span>AcupunctureTests</span></span><span style="display:flex;gap:8px;flex-wrap:wrap">${audioReviewReturn(language, 'secondary-study-guide', 'misleading-formula-names')}<a class="comparison-back" href="misleading-formula-names${es ? '' : '-es'}.html">${es ? 'English' : 'Español'}</a>${studyGuideReturn(es)}</span></div></header>
<main class="comparison-shell comparison-accordion"><section class="comparison-hero comparison-accordion-intro"><h1>${es ? 'Nombres Engañosos de Fórmulas' : 'Misleading Formula Names'}</h1><p>${es ? 'Aprende las fórmulas cuyo nombre histórico, poético o compartido no describe literalmente su estrategia actual.' : 'Learn the formulas whose historical, poetic or shared name does not literally describe the modern clinical strategy.'}</p></section>
<div class="comparison-accordion-tools"><label><span class="sr-only">${es ? 'Buscar nombres' : 'Search names'}</span><input class="comparison-search" type="search" placeholder="${es ? 'Buscar fórmula, nombre o estrategia' : 'Search formula, name or strategy'}" data-comparison-search></label></div><section><header class="comparison-summary"><h2>${es ? 'Nombres disponibles' : 'Available names'}</h2><p><span data-visible-count>${entries.length}</span> ${es ? 'nombres engañosos' : 'misleading names'}</p></header><div class="comparison-grid comparison-accordion-grid" data-comparison-grid>${cards}</div><p class="comparison-empty" data-comparison-empty hidden>${es ? 'Ningún nombre coincide.' : 'No misleading formula names match this search.'}</p></section></main><footer class="comparison-footer"><div class="comparison-shell">${es ? 'Hoja 31 · Nombres que mienten o desorientan' : 'Sheet 31 · Names that lie or mislead'}</div></footer></body></html>`;
}

for (const entry of entries) {
  writeFileSync(resolve(root, `${entry.slug}.html`), detailPage(entry, 'en'));
  writeFileSync(resolve(root, `${entry.slug}-es.html`), detailPage(entry, 'es'));
}
writeFileSync(resolve(root, 'misleading-formula-names.html'), indexPage('en'));
writeFileSync(resolve(root, 'misleading-formula-names-es.html'), indexPage('es'));
console.log(`Generated ${entries.length * 2} Misleading Formula Name pages and 2 indexes`);
