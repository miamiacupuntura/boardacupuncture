import { writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { audioReviewReturn, studyGuideReturn } from './study_guide_navigation.mjs';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '../study-guide/comparisons');
const cssVersion = '20261026-2';

const traps = [
  {
    number: 1, slug: 'wu-crowd-advanced-name-trap', title: 'The Wǔ Crowd: Wèi, Bèi and Líng',
    search: 'wu wei zi schisandra five flavors wu bei zi gallnut wu ling zhi flying squirrel feces blood stasis wu ling san water formula ren shen incompatibility',
    en: { summary: 'Four Wǔ names span fruit, insect gall, animal material and a complete formula.', hook: 'Wèi = five flavors; Bèi = gall; Líng Zhī moves Blood; Líng Sǎn moves water.', rows: [['Wǔ Wèi Zǐ 五味子', 'Schisandra fruit', 'Astringes Lung/Kidney, generates fluids and calms Spirit.'], ['Wǔ Bèi Zǐ 五倍子', 'Chinese gallnut / insect gall', 'Strongly astringes leakage, cough and bleeding.'], ['Wǔ Líng Zhī 五灵脂', 'Flying-squirrel feces', 'Invigorates Blood and relieves stasis pain.'], ['Wǔ Líng Sǎn 五苓散', 'Five-ingredient formula', 'Promotes urination and transforms impaired water metabolism.']], exam: 'Zhī is a Blood-moving animal substance; Sǎn is the water-regulating formula.', safety: 'Wǔ Líng Zhī is animal-derived and traditionally incompatible with Rén Shēn; verify identity and sourcing.' },
    es: { summary: 'Cuatro nombres Wǔ abarcan fruto, agalla de insecto, material animal y fórmula completa.', hook: 'Wèi = cinco sabores; Bèi = agalla; Líng Zhī mueve Sangre; Líng Sǎn mueve agua.', rows: [['Wǔ Wèi Zǐ 五味子', 'Fruto de Schisandra', 'Astringe Pulmón/Riñón, genera líquidos y calma Shen.'], ['Wǔ Bèi Zǐ 五倍子', 'Agalla china / agalla de insecto', 'Astringe fuertemente pérdidas, tos y sangrado.'], ['Wǔ Líng Zhī 五灵脂', 'Heces de ardilla voladora', 'Vigoriza Sangre y alivia dolor por estasis.'], ['Wǔ Líng Sǎn 五苓散', 'Fórmula de cinco ingredientes', 'Promueve orina y transforma metabolismo de agua alterado.']], exam: 'Zhī es material animal que mueve Sangre; Sǎn es fórmula que regula agua.', safety: 'Wǔ Líng Zhī es animal y tradicionalmente incompatible con Rén Shēn; verificar identidad/procedencia.' }
  },
  {
    number: 2, slug: 'ma-crowd-advanced-name-trap', title: 'The Má Crowd: Four Unrelated Medicinals',
    search: 'ma huang ephedra exterior lung huo ma ren hemp seed intestines sheng ma cimicifuga raise yang rash tian ma gastrodia liver wind',
    en: { summary: 'The hemp/numbing sound Má links four unrelated plants and four treatment directions.', hook: 'Huáng sweats; Huǒ Rén lubricates; Shēng rises; Tiān stops Wind.', rows: [['Má Huáng 麻黄', 'Ephedra stem', 'Releases closed Exterior, disseminates Lung Qi and promotes urination.'], ['Huǒ Má Rén 火麻仁', 'Hemp seed', 'Nourishes and moistens Intestines.'], ['Shēng Má 升麻', 'Asian Actaea/Cimicifuga rhizome', 'Raises Yang and vents rashes.'], ['Tiān Má 天麻', 'Gastrodia tuber', 'Extinguishes Liver Wind and relieves dizziness/spasm.']], exam: 'Surface, bowel, upward lifting and internal Wind are four separate categories.', safety: 'Má Huáng requires cardiovascular/stimulant screening; do not generalize its risks or actions to other Má names.' },
    es: { summary: 'El sonido Má de cáñamo/adormecer une cuatro plantas y direcciones terapéuticas distintas.', hook: 'Huáng suda; Huǒ Rén lubrica; Shēng eleva; Tiān detiene Viento.', rows: [['Má Huáng 麻黄', 'Tallo de Ephedra', 'Libera Exterior cerrado, difunde Qi pulmonar y promueve orina.'], ['Huǒ Má Rén 火麻仁', 'Semilla de cáñamo', 'Nutre y humedece Intestinos.'], ['Shēng Má 升麻', 'Rizoma asiático Actaea/Cimicifuga', 'Eleva Yang y ventila erupciones.'], ['Tiān Má 天麻', 'Tubérculo de Gastrodia', 'Extingue Viento de Hígado y alivia mareo/espasmo.']], exam: 'Superficie, intestino, elevación y Viento interno son cuatro categorías separadas.', safety: 'Má Huáng requiere evaluación cardiovascular/estimulantes; no generalizar riesgos/acciones a otros Má.' }
  },
  {
    number: 3, slug: 'hong-hua-vs-saffron-advanced-name-trap', title: 'Hóng Huā 红花 vs. Zàng/Xī Hóng Huā 藏红花/西红花',
    search: 'hong hua safflower carthamus zang hong hua xi hong hua saffron crocus cool blood calm spirit counterfeit dyed pregnancy',
    en: { summary: 'Safflower and saffron share “red flower” language but differ in species, potency, cost and secondary actions.', hook: 'Plain Hóng Huā is safflower; geographic Hóng Huā is saffron.', rows: [['Hóng Huā 红花', 'Carthamus tinctorius / safflower', 'Invigorates Blood, dispels stasis and regulates menses.'], ['Zàng/Xī Hóng Huā 藏红花/西红花', 'Crocus sativus / saffron', 'Invigorates and cools Blood and may calm Spirit; used in much smaller quantities.']], exam: 'Crocus identity and geographic prefix distinguish saffron from common safflower.', safety: 'Both are contraindicated in pregnancy. Saffron is costly and commonly adulterated with dyed safflower; require authenticated sourcing.' },
    es: { summary: 'Cártamo y azafrán comparten lenguaje “flor roja” pero difieren en especie, potencia, costo y acciones.', hook: 'Hóng Huā simple es cártamo; Hóng Huā geográfica es azafrán.', rows: [['Hóng Huā 红花', 'Carthamus tinctorius / cártamo', 'Vigoriza Sangre, elimina estasis y regula menstruación.'], ['Zàng/Xī Hóng Huā 藏红花/西红花', 'Crocus sativus / azafrán', 'Vigoriza/enfría Sangre y puede calmar Shen; se usa en cantidades mucho menores.']], exam: 'Identidad Crocus y prefijo geográfico distinguen azafrán de cártamo común.', safety: 'Ambos contraindicados en embarazo. Azafrán es costoso y se adultera con cártamo teñido; exigir autenticación.' }
  },
  {
    number: 4, slug: 'shen-crowd-advanced-name-trap', title: 'The Shēn Group: One Sound, Many Roots',
    search: 'ren shen xi yang shen dang shen tai zi shen qi sha shen yin xuan shen cool blood ku shen damp heat dan shen blood stasis li lu incompatibility',
    en: { summary: 'Shēn is not a botanical family: it labels Qi tonics, Yin tonics, Heat-clearers and a Blood mover.', hook: 'Rén/Xī Yáng/Dǎng/Tài Zǐ = Qi; Shā = Yin; Xuán/Kǔ = Heat; Dān = Blood.', rows: [['Rén Shēn / Xī Yáng Shēn', 'Panax roots', 'Powerfully tonify Qi; Xī Yáng also nourishes Yin and clears Heat.'], ['Dǎng Shēn / Tài Zǐ Shēn', 'Codonopsis / Pseudostellaria', 'Gentler Qi tonics from other families.'], ['Shā Shēn', 'Adenophora/Glehnia roots', 'Nourishes Lung-Stomach Yin.'], ['Xuán Shēn / Kǔ Shēn', 'Scrophularia / Sophora roots', 'Cools Blood/softens lumps versus clears Damp-Heat/itching.'], ['Dān Shēn 丹参', 'Salvia miltiorrhiza root', 'Invigorates Blood and cools irritability.']], exam: 'Never swap Dǎng Shēn (Qi) and Dān Shēn (Blood).', safety: 'Classical sources list the Shēn group as incompatible with Lí Lú. Dān Shēn requires anticoagulant/bleeding screening.' },
    es: { summary: 'Shēn no es familia botánica: etiqueta tónicos Qi/Yin, aclaradores de Calor y un móvil de Sangre.', hook: 'Rén/Xī Yáng/Dǎng/Tài Zǐ = Qi; Shā = Yin; Xuán/Kǔ = Calor; Dān = Sangre.', rows: [['Rén Shēn / Xī Yáng Shēn', 'Raíces Panax', 'Tonifican Qi con fuerza; Xī Yáng también nutre Yin y aclara Calor.'], ['Dǎng Shēn / Tài Zǐ Shēn', 'Codonopsis / Pseudostellaria', 'Tónicos Qi más suaves de otras familias.'], ['Shā Shēn', 'Raíces Adenophora/Glehnia', 'Nutre Yin Pulmón-Estómago.'], ['Xuán Shēn / Kǔ Shēn', 'Raíces Scrophularia / Sophora', 'Enfría Sangre/ablanda masas versus aclara Humedad-Calor/picor.'], ['Dān Shēn 丹参', 'Raíz Salvia miltiorrhiza', 'Vigoriza Sangre y refresca irritabilidad.']], exam: 'Nunca intercambiar Dǎng Shēn (Qi) y Dān Shēn (Sangre).', safety: 'Fuentes clásicas listan grupo Shēn incompatible con Lí Lú. Dān Shēn exige revisar anticoagulantes/sangrado.' }
  },
  {
    number: 5, slug: 'chuan-prefix-advanced-name-trap', title: 'Chuān 川 Is an Address, Not a Family',
    search: 'chuan sichuan prefix chuan xiong ligusticum chuan bei mu fritillaria chuan wu aconite chuan niu xi cyathula chuan lian zi melia chuan mu tong clematis',
    en: { summary: 'Chuān usually signals Sichuan origin or tradition; the medicinals are botanically unrelated.', hook: 'Read the word after Chuān—the address does not tell the job.', rows: [['Chuān Xiōng 川芎', 'Ligusticum rhizome', 'Moves Blood and Qi; treats pain/headache.'], ['Chuān Bèi Mǔ 川贝母', 'Fritillaria bulb', 'Moistens Lung and transforms hot Phlegm.'], ['Chuān Wū 川乌', 'Cultivated aconite mother root', 'Toxic processed analgesic for severe Cold-Bi.'], ['Chuān Niú Xī 川牛膝', 'Cyathula root', 'Invigorates Blood and guides downward.'], ['Chuān Liàn Zǐ 川楝子', 'Melia fruit', 'Moves Liver Qi and relieves pain; toxicity concern.'], ['Chuān Mù Tōng 川木通', 'Clematis stem', 'Promotes urination; distinct from obsolete Guān Mù Tōng.']], exam: 'Sichuan prefix never licenses family-level substitution.', safety: 'Chuān Wū is aconite-toxic; Chuān Liàn Zǐ has liver-toxicity concerns; Chuān Mù Tōng requires exact botanical verification.' },
    es: { summary: 'Chuān suele señalar origen/tradición de Sichuan; los medicinales no están relacionados botánicamente.', hook: 'Leer palabra después de Chuān: la dirección no indica trabajo.', rows: [['Chuān Xiōng 川芎', 'Rizoma Ligusticum', 'Mueve Sangre/Qi; trata dolor/cefalea.'], ['Chuān Bèi Mǔ 川贝母', 'Bulbo Fritillaria', 'Humedece Pulmón y transforma Flema-Calor.'], ['Chuān Wū 川乌', 'Raíz madre de acónito cultivado', 'Analgésico tóxico procesado para Bi-Frío grave.'], ['Chuān Niú Xī 川牛膝', 'Raíz Cyathula', 'Vigoriza Sangre y guía abajo.'], ['Chuān Liàn Zǐ 川楝子', 'Fruto Melia', 'Mueve Qi de Hígado y alivia dolor; riesgo tóxico.'], ['Chuān Mù Tōng 川木通', 'Tallo Clematis', 'Promueve orina; distinto de Guān Mù Tōng obsoleta.']], exam: 'Prefijo Sichuan nunca autoriza sustitución por familia.', safety: 'Chuān Wū es acónito tóxico; Chuān Liàn Zǐ preocupa por hígado; Chuān Mù Tōng exige verificación botánica.' }
  },
  {
    number: 6, slug: 'sheng-ma-vs-black-cohosh-advanced-name-trap', title: 'Shēng Má Is Not Western Black Cohosh',
    search: 'sheng ma cimicifuga actaea asian species raise yang vent rash black cohosh actaea racemosa menopause western supplement',
    en: { summary: 'Related genera/common labels do not make Asian Shēng Má and North American black cohosh interchangeable.', hook: 'Shēng Má rises and vents; black cohosh is a Western menopause supplement.', rows: [['Shēng Má 升麻', 'Asian Actaea/Cimicifuga species', 'Vents rashes, clears toxicity and raises clear Yang.'], ['Black cohosh', 'Actaea racemosa', 'Western botanical used mainly for menopausal symptoms; different materia medica.']], exam: 'A shared English genus history is not a prescribing equivalence.', safety: 'Black-cohosh products have liver-safety and product-quality considerations; Shēng Má has different indications and dosing. Verify species.' },
    es: { summary: 'Género/etiqueta común relacionados no hacen intercambiables Shēng Má asiática y black cohosh norteamericana.', hook: 'Shēng Má eleva/ventila; black cohosh es suplemento occidental de menopausia.', rows: [['Shēng Má 升麻', 'Especies asiáticas Actaea/Cimicifuga', 'Ventila erupciones, aclara toxicidad y eleva Yang claro.'], ['Black cohosh', 'Actaea racemosa', 'Botánico occidental para síntomas menopáusicos; materia médica distinta.']], exam: 'Historia de género inglés compartida no equivale terapéuticamente.', safety: 'Black cohosh tiene consideraciones hepáticas/calidad; Shēng Má tiene otras indicaciones/dosis. Verificar especie.' }
  },
  {
    number: 7, slug: 'man-jing-zi-vs-chasteberry-advanced-name-trap', title: 'Màn Jīng Zǐ Is Not Chasteberry',
    search: 'man jing zi vitex trifolia rotundifolia wind heat head eyes chasteberry vitex agnus castus western menstrual cycle herb',
    en: { summary: 'Two Vitex species share a genus but belong to different medical traditions and indications.', hook: 'Màn Jīng clears the head; chasteberry targets the Western reproductive axis.', rows: [['Màn Jīng Zǐ 蔓荆子', 'Vitex trifolia / V. rotundifolia fruit', 'Disperses Wind-Heat and clears head/eyes.'], ['Chasteberry', 'Vitex agnus-castus fruit', 'Western botanical used for selected menstrual/premenstrual indications.']], exam: 'Vitex on the label is incomplete—species decides the drug.', safety: 'Chasteberry may interact with hormonal/dopaminergic therapy; Màn Jīng Zǐ cannot be substituted from a Western supplement bottle.' },
    es: { summary: 'Dos especies Vitex comparten género pero pertenecen a tradiciones e indicaciones distintas.', hook: 'Màn Jīng aclara cabeza; chasteberry apunta al eje reproductivo occidental.', rows: [['Màn Jīng Zǐ 蔓荆子', 'Fruto Vitex trifolia / V. rotundifolia', 'Dispersa Viento-Calor y aclara cabeza/ojos.'], ['Chasteberry', 'Fruto Vitex agnus-castus', 'Botánico occidental usado en indicaciones menstruales/premenstruales seleccionadas.']], exam: 'Vitex en etiqueta es incompleto: la especie decide la droga.', safety: 'Chasteberry puede interactuar con terapia hormonal/dopaminérgica; no sustituir Màn Jīng Zǐ con suplemento occidental.' }
  },
  {
    number: 8, slug: 'cassia-western-advanced-name-trap', title: 'Two Western “Cassia” Names',
    search: 'cassia rou gui cinnamomum cassia cinnamon bark warm interior jue ming zi cassia seed senna obtusifolia clear liver eyes bowels',
    en: { summary: '“Cassia bark” and “cassia seed” are unrelated medicinals hidden by an English common name.', hook: 'Ròu Guì is cinnamon heat; Jué Míng Zǐ is a cooling Senna seed.', rows: [['Ròu Guì 肉桂', 'Cinnamomum cassia bark', 'Warms Kidney Yang/Mìngmén and channels.'], ['Jué Míng Zǐ 决明子', 'Senna obtusifolia/tora seed; “cassia seed”', 'Clears Liver, brightens eyes and moistens bowels.']], exam: 'Bark warms and enters Kidney; seed cools Liver and bowel.', safety: 'Common English “cassia” is unsafe shorthand. Ròu Guì and Jué Míng Zǐ have opposite thermal directions.' },
    es: { summary: '“Corteza cassia” y “semilla cassia” son medicinales no relacionados ocultos por nombre común inglés.', hook: 'Ròu Guì es calor de canela; Jué Míng Zǐ es semilla Senna refrescante.', rows: [['Ròu Guì 肉桂', 'Corteza Cinnamomum cassia', 'Calienta Yang renal/Mìngmén y canales.'], ['Jué Míng Zǐ 决明子', 'Semilla Senna obtusifolia/tora; “cassia seed”', 'Aclara Hígado, mejora ojos y humedece intestino.']], exam: 'Corteza calienta/entra Riñón; semilla enfría Hígado/intestino.', safety: '“Cassia” inglés es abreviatura insegura. Ròu Guì y Jué Míng Zǐ tienen direcciones térmicas opuestas.' }
  }
];

function esc(value) {
  return String(value).replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');
}

function comparisonSections(trap, language) {
  const es = language === 'es';
  const data = trap[language];
  const rows = data.rows.map(row => `<tr><th scope="row">${esc(row[0])}</th><td>${esc(row[1])}</td><td>${esc(row[2])}</td></tr>`).join('');
  return `<section class="study-note__block"><h2 class="study-note__heading">${es ? 'Regla de memoria' : 'Memory rule'}</h2><table class="study-note__focus"><tbody><tr><th>${es ? 'Ancla' : 'Anchor'}</th><td>${esc(data.hook)}</td></tr></tbody></table></section>
<section class="study-note__block"><h2 class="study-note__heading study-note__heading--orange">${es ? 'Identidades' : 'Identities'}</h2><table><thead><tr><th>${es ? 'Nombre' : 'Name'}</th><th>${es ? 'Identidad' : 'Identity'}</th><th>${es ? 'Trabajo' : 'Job'}</th></tr></thead><tbody>${rows}</tbody></table></section>
<section class="study-note__block"><h2 class="study-note__heading study-note__heading--purple">${es ? 'Examen y seguridad' : 'Exam and safety'}</h2><table class="study-note__focus"><tbody><tr><th>${es ? 'Clave' : 'Exam key'}</th><td>${esc(data.exam)}</td></tr><tr><th>${es ? 'Seguridad' : 'Safety'}</th><td>${esc(data.safety)}</td></tr></tbody></table></section>`;
}

function detailPage(trap, language) {
  const es = language === 'es';
  const data = trap[language];
  const index = `advanced-name-traps${es ? '-es' : ''}.html`;
  const alternate = `${trap.slug}${es ? '' : '-es'}.html`;
  const audioReturn = trap.slug === 'hong-hua-vs-saffron-advanced-name-trap'
    ? audioReviewReturn(language, 'secondary-study-guide', 'advanced-name-traps')
    : '';
  return `<!doctype html><html lang="${es ? 'es' : 'en'}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="${esc(data.summary)}"><title>${esc(trap.title)} | ${es ? 'Trampas Avanzadas' : 'Advanced Name Traps'} | AcupunctureTests</title><link rel="alternate" hreflang="${es ? 'en' : 'es'}" href="${alternate}"><link rel="stylesheet" href="comparisons.css?v=${cssVersion}"></head><body>
<header class="comparison-topbar"><div class="comparison-shell comparison-topbar__inner"><a class="comparison-brand" href="${index}"><span class="comparison-brand__mark" aria-hidden="true">☯</span><span>${es ? 'Trampas Avanzadas' : 'Advanced Name Traps'}</span></a><span style="display:flex;gap:8px;flex-wrap:wrap">${audioReturn}<a class="comparison-back" href="${alternate}">${es ? 'English' : 'Español'}</a><a class="comparison-back" href="${index}">${es ? '← Volver' : '← Back'}</a></span></div></header>
<main class="comparison-shell"><article class="study-note"><p class="comparison-eyebrow">${es ? `Trampa avanzada ${trap.number} de 8` : `Advanced trap ${trap.number} of 8`}</p><h1 class="study-note__title">${esc(trap.title)}</h1><p>${esc(data.summary)}</p>
${comparisonSections(trap, language)}
</article></main><footer class="comparison-footer"><div class="comparison-shell">${es ? 'Grupo 12 · Sonido, especie y procedencia' : 'Group 12 · Sound, species and source'}</div></footer></body></html>`;
}

function indexPage(language) {
  const es = language === 'es';
  const suffix = es ? '-es' : '';
  const cards = traps.map(trap => {
    const data = trap[language];
    const audio = trap.slug === 'hong-hua-vs-saffron-advanced-name-trap' ? '<div data-comparison-accordion-audio></div>' : '';
    return `<details class="comparison-card comparison-accordion-item" data-type="advanced-name-traps" data-sequence="${trap.number}" data-search="${esc(trap.search)}">
  <summary><h3>${esc(trap.title)}</h3></summary>
  <div class="study-note comparison-accordion-content">
    <p>${esc(data.summary)}</p>${audio}
    ${comparisonSections(trap, language)}
    <a class="comparison-card__open comparison-accordion-reader-link" data-chapter-url="${trap.slug}${suffix}.html" data-chapter-number="${trap.number}" href="continuous-reader.html?group=advanced-name-traps&amp;lang=${language}&amp;chapter=${trap.number}">${es ? 'Lectura continua →' : 'Continuous reading →'}</a>
  </div>
</details>`;
  }).join('\n');
  return `<!doctype html><html lang="${es ? 'es' : 'en'}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="${es ? 'Trampas avanzadas de pinyin, especies y nombres comunes occidentales.' : 'Advanced pinyin, species and Western common-name traps.'}"><title>${es ? 'Trampas Avanzadas de Nombres' : 'Advanced Name Traps'} | AcupunctureTests</title><link rel="alternate" hreflang="${es ? 'en' : 'es'}" href="advanced-name-traps${es ? '' : '-es'}.html"><link rel="stylesheet" href="comparisons.css?v=${cssVersion}"><link rel="stylesheet" href="comparison-accordion.css?v=1"><script defer src="comparisons.js?v=20261026-3"></script><script defer src="comparison-accordion.js?v=1"></script></head><body>
<header class="comparison-topbar"><div class="comparison-shell comparison-topbar__inner"><span class="comparison-brand"><span class="comparison-brand__mark" aria-hidden="true">☯</span><span>AcupunctureTests</span></span><span style="display:flex;gap:8px;flex-wrap:wrap">${audioReviewReturn(language, 'secondary-study-guide', 'advanced-name-traps')}<a class="comparison-back" href="advanced-name-traps${es ? '' : '-es'}.html">${es ? 'English' : 'Español'}</a>${studyGuideReturn(es)}</span></div></header>
<main class="comparison-shell comparison-accordion"><section class="comparison-hero comparison-accordion-intro"><h1>${es ? 'Trampas Avanzadas de Nombres' : 'Advanced Name Traps'}</h1><p>${es ? 'Distingue multitudes de pinyin, prefijos geográficos y nombres occidentales que esconden especies diferentes.' : 'Separate pinyin crowds, geographic prefixes and Western common names that hide different species.'}</p></section>
<div class="comparison-accordion-tools"><label><span class="sr-only">${es ? 'Buscar trampas' : 'Search traps'}</span><input class="comparison-search" type="search" placeholder="${es ? 'Buscar nombre, especie o procedencia' : 'Search name, species or source'}" data-comparison-search></label></div><section><header class="comparison-summary"><h2>${es ? 'Trampas disponibles' : 'Available traps'}</h2><p><span data-visible-count>${traps.length}</span> ${es ? 'trampas avanzadas' : 'advanced traps'}</p></header><div class="comparison-grid comparison-accordion-grid" data-comparison-grid>${cards}</div><p class="comparison-empty" data-comparison-empty hidden>${es ? 'Ninguna trampa coincide.' : 'No advanced name traps match this search.'}</p></section></main><footer class="comparison-footer"><div class="comparison-shell">${es ? 'Hoja 31 · Identidad avanzada completa' : 'Sheet 31 · Complete advanced identity set'}</div></footer></body></html>`;
}

for (const trap of traps) {
  writeFileSync(resolve(root, `${trap.slug}.html`), detailPage(trap, 'en'));
  writeFileSync(resolve(root, `${trap.slug}-es.html`), detailPage(trap, 'es'));
}
writeFileSync(resolve(root, 'advanced-name-traps.html'), indexPage('en'));
writeFileSync(resolve(root, 'advanced-name-traps-es.html'), indexPage('es'));
console.log(`Generated ${traps.length * 2} Advanced Name Trap pages and 2 indexes`);
