import { writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { audioReviewReturn, studyGuideReturn } from './study_guide_navigation.mjs';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '../study-guide/comparisons');
const cssVersion = '20261026-2';

const families = [
  {
    number: 1, slug: 'niu-xi-supplemental-herb-family', title: 'Two Niú Xī — Two Plants, One Downward Direction', titleEs: 'Dos Niú Xī — Dos Plantas, Una Dirección Descendente',
    search: 'huai niu xi achyranthes tonify liver kidney sinews bones chuan niu xi cyathula invigorate blood channels guide downward pregnancy',
    en: { summary: 'Both guide downward, but Huái Niú Xī supplements while Chuān Niú Xī moves Blood more strongly.', rule: 'Huái supports the knees; Chuān clears the channels.', rows: [['Huái Niú Xī 怀牛膝', 'Achyranthes bidentata root', 'Tonifies Liver-Kidney, strengthens sinews/bones and guides Blood/Fire downward.'], ['Chuān Niú Xī 川牛膝', 'Cyathula officinalis root', 'More strongly invigorates Blood, unblocks channels and guides downward.']], exam: 'Chronic weak low back/knees favors Huái; stronger stasis/amenorrhea favors Chuān.', safety: 'Both move Blood and guide downward and are contraindicated in pregnancy; use caution with heavy bleeding or anticoagulants.' },
    es: { summary: 'Ambas guían abajo, pero Huái Niú Xī suplementa y Chuān Niú Xī mueve Sangre más fuerte.', rule: 'Huái sostiene rodillas; Chuān despeja canales.', rows: [['Huái Niú Xī 怀牛膝', 'Raíz Achyranthes bidentata', 'Tonifica Hígado-Riñón, fortalece tendones/huesos y guía Sangre/Fuego abajo.'], ['Chuān Niú Xī 川牛膝', 'Raíz Cyathula officinalis', 'Vigoriza Sangre más fuerte, desbloquea canales y guía abajo.']], exam: 'Lumbalgia/rodillas débiles crónicas favorece Huái; estasis/amenorrea fuerte favorece Chuān.', safety: 'Ambas mueven Sangre/guían abajo y están contraindicadas en embarazo; cautela con sangrado o anticoagulantes.' }
  },
  {
    number: 2, slug: 'sophora-supplemental-herb-family', title: 'Sophora Cluster — Bud, Root and Toxic Throat Root', titleEs: 'Grupo Sophora — Brote, Raíz y Raíz Tóxica para Garganta',
    search: 'sophora huai mi pagoda tree bud cool blood stop bleeding bowel ku shen root damp heat itching shan dou gen throat toxic',
    en: { summary: 'The pea family contributes a bleeding bud, a Damp-Heat root and a more toxic throat root.', rule: 'Huái bud stops Blood; Kǔ root dries itch; Shān Dòu root clears throat toxin.', rows: [['Huái Mǐ 槐米', 'Sophora japonica flower bud', 'Cools Blood and stops bleeding, especially intestinal/hemorrhoidal bleeding.'], ['Kǔ Shēn 苦参', 'Sophora flavescens root', 'Clears Damp-Heat, kills parasites and relieves itching.'], ['Shān Dòu Gēn 山豆根', 'Sophora tonkinensis root', 'Clears Heat-toxin and benefits a severely swollen sore throat.']], exam: 'Bleeding, Damp-Heat itching and toxic throat swelling are three separate targets.', safety: 'Shān Dòu Gēn has significant dose-related neurologic/GI toxicity and requires strict professional dosing; sore throat with airway difficulty is an emergency.' },
    es: { summary: 'La familia leguminosa aporta brote hemostático, raíz para Humedad-Calor y raíz de garganta más tóxica.', rule: 'Brote Huái detiene Sangre; raíz Kǔ seca picor; raíz Shān Dòu aclara toxina de garganta.', rows: [['Huái Mǐ 槐米', 'Brote floral Sophora japonica', 'Enfría Sangre y detiene sangrado, sobre todo intestinal/hemorroidal.'], ['Kǔ Shēn 苦参', 'Raíz Sophora flavescens', 'Aclara Humedad-Calor, mata parásitos y alivia picor.'], ['Shān Dòu Gēn 山豆根', 'Raíz Sophora tonkinensis', 'Aclara Calor-toxina y beneficia garganta muy hinchada/dolorosa.']], exam: 'Sangrado, picor Humedad-Calor e hinchazón tóxica de garganta son objetivos distintos.', safety: 'Shān Dòu Gēn tiene toxicidad neurológica/GI dependiente de dosis y exige dosis profesional estricta; dificultad respiratoria es emergencia.' }
  },
  {
    number: 3, slug: 'arborvitae-supplemental-herb-family', title: 'Arborvitae 柏 — Leaf Stops Blood, Seed Calms Spirit', titleEs: 'Arborvitae 柏 — Hoja Detiene Sangre, Semilla Calma Shen',
    search: 'arborvitae platycladus ce bai ye leaf cool blood stop bleeding hair bai zi ren seed heart insomnia bowels huang bai different tree',
    en: { summary: 'One tree gives a cooling hemostatic leaf and a nourishing Spirit-calming seed.', rule: 'Cè Bǎi Yè seals bleeding; Bǎi Zǐ Rén settles sleep.', rows: [['Cè Bǎi Yè 侧柏叶', 'Platycladus leaf/twig tip', 'Cools Blood, stops bleeding, transforms Phlegm and supports hair.'], ['Bǎi Zǐ Rén 柏子仁', 'Platycladus seed', 'Nourishes Heart Blood/Yin, calms Spirit and moistens Intestines.'], ['Huáng Bǎi 黄柏', 'Phellodendron bark—not arborvitae', 'Clears Lower-Jiao Damp-Heat and deficiency Fire.']], exam: 'Leaf = bleeding; seed = insomnia/dry constipation; yellow bark = different tree.', safety: 'The shared 柏 character does not establish identical species or action. Oily Bǎi Zǐ Rén may aggravate loose stools.' },
    es: { summary: 'Un árbol da hoja hemostática refrescante y semilla nutritiva que calma Shen.', rule: 'Cè Bǎi Yè sella sangrado; Bǎi Zǐ Rén asienta sueño.', rows: [['Cè Bǎi Yè 侧柏叶', 'Hoja/punta de Platycladus', 'Enfría Sangre, detiene sangrado, transforma Flema y apoya cabello.'], ['Bǎi Zǐ Rén 柏子仁', 'Semilla Platycladus', 'Nutre Sangre/Yin de Corazón, calma Shen y humedece Intestinos.'], ['Huáng Bǎi 黄柏', 'Corteza Phellodendron—otro árbol', 'Aclara Humedad-Calor inferior y Fuego por deficiencia.']], exam: 'Hoja = sangrado; semilla = insomnio/estreñimiento seco; corteza amarilla = otro árbol.', safety: 'Carácter 柏 compartido no prueba misma especie/acción. Bǎi Zǐ Rén oleosa puede agravar heces sueltas.' }
  },
  {
    number: 4, slug: 'poria-supplemental-herb-family', title: 'Poria 茯苓 — Body, Root-Hugging Core and Skin', titleEs: 'Poria 茯苓 — Cuerpo, Centro con Raíz y Piel',
    search: 'poria fu ling fungus white body drain damp strengthen spleen calm spirit fu shen pine root spirit fu ling pi edema chi fu ling damp heat tu fu ling smilax zhu ling',
    en: { summary: 'Different portions of the pine-root fungus shift emphasis from Spleen to Spirit, edema or Damp-Heat.', rule: 'Body supports Spleen; root-hugging core calms; skin drains swelling.', rows: [['Fú Líng 茯苓', 'White fungal body', 'Promotes urination, strengthens Spleen and calms Spirit.'], ['Fú Shén 茯神', 'Poria portion surrounding pine root', 'Emphasizes calming Spirit and treating palpitations/insomnia.'], ['Fú Líng Pí 茯苓皮', 'Outer skin', 'Promotes urination and reduces edema.'], ['Chì Fú Líng 赤茯苓', 'Pink/red layer', 'Traditionally emphasizes Damp-Heat urinary patterns.'], ['Tǔ Fú Líng 土茯苓', 'Smilax root—not Poria fungus', 'Resolves toxicity and Dampness; distinct medicinal.'], ['Zhū Líng 猪苓', 'Polyporus—different fungus', 'More exclusively drains water without Spleen-tonic emphasis.']], exam: 'The modifier identifies the portion or a completely different species.', safety: 'Do not substitute Tǔ Fú Líng or Zhū Líng for Poria parts from name resemblance alone; consider additive diuretic effects.' },
    es: { summary: 'Partes del hongo de raíz de pino cambian énfasis de Bazo a Shen, edema o Humedad-Calor.', rule: 'Cuerpo apoya Bazo; centro con raíz calma; piel drena hinchazón.', rows: [['Fú Líng 茯苓', 'Cuerpo fúngico blanco', 'Promueve orina, fortalece Bazo y calma Shen.'], ['Fú Shén 茯神', 'Parte que rodea raíz de pino', 'Enfatiza calmar Shen y tratar palpitaciones/insomnio.'], ['Fú Líng Pí 茯苓皮', 'Piel externa', 'Promueve orina y reduce edema.'], ['Chì Fú Líng 赤茯苓', 'Capa rosada/roja', 'Tradicionalmente enfatiza patrones urinarios Humedad-Calor.'], ['Tǔ Fú Líng 土茯苓', 'Raíz Smilax—no hongo Poria', 'Resuelve toxicidad/Humedad; medicinal distinto.'], ['Zhū Líng 猪苓', 'Polyporus—hongo diferente', 'Drena agua más exclusivamente sin énfasis tónico de Bazo.']], exam: 'Modificador identifica parte o especie completamente diferente.', safety: 'No sustituir Tǔ Fú Líng o Zhū Líng por parecido nominal; considerar efectos diuréticos aditivos.' }
  },
  {
    number: 5, slug: 'artemisia-supplemental-herb-family', title: 'Artemisia Trio — Deficiency Heat, Jaundice and Moxa', titleEs: 'Trío Artemisia — Calor por Deficiencia, Ictericia y Moxa',
    search: 'artemisia qing hao deficiency heat summerheat malaria add late yin chen hao jaundice damp heat ai ye mugwort warm womb stop bleeding moxa',
    en: { summary: 'Three Artemisia medicinals move in different thermal and organ directions.', rule: 'Qīng clears hidden Heat; Yīn Chén clears yellow; Ài warms and stops bleeding.', rows: [['Qīng Hāo 青蒿', 'Artemisia annua herb', 'Clears deficiency/lingering Heat, Summerheat and malaria-type fever.'], ['Yīn Chén Hāo 茵陈蒿', 'Artemisia capillaris herb', 'Clears Damp-Heat from Liver/Gallbladder and treats jaundice.'], ['Ài Yè 艾叶', 'Artemisia argyi leaf', 'Warms womb/channels, stops Cold-type bleeding and supplies moxa.']], exam: 'Bone-steaming fever, jaundice and Cold uterine bleeding are the three anchors.', safety: 'Qīng Hāo is added late when decocted; Ài Yè/moxa requires pregnancy, bleeding and burn/smoke precautions.' },
    es: { summary: 'Tres Artemisia se mueven en direcciones térmicas y orgánicas diferentes.', rule: 'Qīng aclara Calor oculto; Yīn Chén aclara amarillo; Ài calienta y detiene sangrado.', rows: [['Qīng Hāo 青蒿', 'Hierba Artemisia annua', 'Aclara Calor por deficiencia/persistente, Calor de Verano y fiebre tipo malaria.'], ['Yīn Chén Hāo 茵陈蒿', 'Hierba Artemisia capillaris', 'Aclara Humedad-Calor Hígado/Vesícula y trata ictericia.'], ['Ài Yè 艾叶', 'Hoja Artemisia argyi', 'Calienta útero/canales, detiene sangrado tipo Frío y proporciona moxa.']], exam: 'Fiebre en huesos, ictericia y sangrado uterino frío son anclas.', safety: 'Qīng Hāo se añade tarde; Ài Yè/moxa requiere cautela en embarazo, sangrado, quemadura y humo.' }
  },
  {
    number: 6, slug: 'chinaberry-supplemental-herb-family', title: 'Chinaberry — Fruit Moves Qi, Bark Expels Worms', titleEs: 'Chinaberry — Fruto Mueve Qi, Corteza Expulsa Gusanos',
    search: 'chinaberry melia chuan lian zi fruit liver qi pain toxic liver ku lian pi bark expel worms toxic same tree different part',
    en: { summary: 'Fruit and bark from chinaberry share toxicity but have different clinical jobs.', rule: 'Chuān Liàn fruit treats Liver-Qi pain; Kǔ Liàn bark drives parasites.', rows: [['Chuān Liàn Zǐ 川楝子', 'Melia fruit', 'Moves Liver Qi, clears Heat and relieves flank/hernia pain.'], ['Kǔ Liàn Pí 苦楝皮', 'Melia root/stem bark', 'Expels intestinal parasites; generally outside the core list.']], exam: 'Qi pain points to fruit; worms point to bark.', safety: 'Both are toxic; Chuān Liàn Zǐ has liver-injury concern. Jaundice, dark urine, right-upper pain or severe fatigue requires stopping exposure and urgent evaluation.' },
    es: { summary: 'Fruto y corteza de chinaberry comparten toxicidad pero tienen trabajos clínicos distintos.', rule: 'Fruto Chuān Liàn trata dolor Qi de Hígado; corteza Kǔ Liàn expulsa parásitos.', rows: [['Chuān Liàn Zǐ 川楝子', 'Fruto Melia', 'Mueve Qi de Hígado, aclara Calor y alivia dolor costal/herniario.'], ['Kǔ Liàn Pí 苦楝皮', 'Corteza de raíz/tallo Melia', 'Expulsa parásitos intestinales; generalmente fuera de lista principal.']], exam: 'Dolor Qi señala fruto; gusanos señalan corteza.', safety: 'Ambos son tóxicos; Chuān Liàn Zǐ preocupa por lesión hepática. Ictericia, orina oscura, dolor superior derecho o fatiga grave exige suspender y evaluar urgente.' }
  }
];

function esc(value) {
  return String(value).replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');
}

function comparisonSections(family, language) {
  const es = language === 'es';
  const data = family[language];
  const rows = data.rows.map(row => `<tr><th scope="row">${esc(row[0])}</th><td>${esc(row[1])}</td><td>${esc(row[2])}</td></tr>`).join('');
  return `<section class="study-note__block"><h2 class="study-note__heading">${es ? 'Regla de memoria' : 'Memory rule'}</h2><table class="study-note__focus"><tbody><tr><th>${es ? 'Ancla' : 'Anchor'}</th><td>${esc(data.rule)}</td></tr></tbody></table></section>
<section class="study-note__block"><h2 class="study-note__heading study-note__heading--orange">${es ? 'La identidad decide el trabajo' : 'Identity decides the job'}</h2><table><thead><tr><th>${es ? 'Medicinal' : 'Medicinal'}</th><th>${es ? 'Identidad' : 'Identity'}</th><th>${es ? 'Trabajo' : 'Job'}</th></tr></thead><tbody>${rows}</tbody></table></section>
<section class="study-note__block"><h2 class="study-note__heading study-note__heading--purple">${es ? 'Examen y seguridad' : 'Exam and safety'}</h2><table class="study-note__focus"><tbody><tr><th>${es ? 'Clave' : 'Exam key'}</th><td>${esc(data.exam)}</td></tr><tr><th>${es ? 'Seguridad' : 'Safety'}</th><td>${esc(data.safety)}</td></tr></tbody></table></section>`;
}

function detailPage(family, language) {
  const es = language === 'es';
  const data = family[language];
  const title = es ? family.titleEs : family.title;
  const index = `supplemental-herb-families${es ? '-es' : ''}.html`;
  const alternate = `${family.slug}${es ? '' : '-es'}.html`;
  const audioReturn = family.slug === 'niu-xi-supplemental-herb-family'
    ? audioReviewReturn(language, 'secondary-study-guide', 'supplemental-herb-families')
    : '';
  return `<!doctype html><html lang="${es ? 'es' : 'en'}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="${esc(data.summary)}"><title>${esc(title)} | ${es ? 'Familias Adicionales' : 'Supplemental Herb Families'} | AcupunctureTests</title><link rel="alternate" hreflang="${es ? 'en' : 'es'}" href="${alternate}"><link rel="stylesheet" href="comparisons.css?v=${cssVersion}"></head><body>
<header class="comparison-topbar"><div class="comparison-shell comparison-topbar__inner"><a class="comparison-brand" href="${index}"><span class="comparison-brand__mark" aria-hidden="true">☯</span><span>${es ? 'Familias Adicionales' : 'Supplemental Herb Families'}</span></a><span style="display:flex;gap:8px;flex-wrap:wrap">${audioReturn}<a class="comparison-back" href="${alternate}">${es ? 'English' : 'Español'}</a><a class="comparison-back" href="${index}">${es ? '← Volver' : '← Back'}</a></span></div></header>
<main class="comparison-shell"><article class="study-note"><p class="comparison-eyebrow">${es ? `Familia adicional ${family.number} de 6` : `Supplemental family ${family.number} of 6`}</p><h1 class="study-note__title">${esc(title)}</h1><p>${esc(data.summary)}</p>
${comparisonSections(family, language)}
</article></main><footer class="comparison-footer"><div class="comparison-shell">${es ? 'Grupo 13 · Familias adicionales' : 'Group 13 · Supplemental families'}</div></footer></body></html>`;
}

function indexPage(language) {
  const es = language === 'es';
  const suffix = es ? '-es' : '';
  const cards = families.map(family => {
    const data = family[language];
    const audio = family.slug === 'niu-xi-supplemental-herb-family' ? '<div data-comparison-accordion-audio></div>' : '';
    return `<details class="comparison-card comparison-accordion-item" data-type="supplemental-herb-families" data-sequence="${family.number}" data-search="${esc(family.search)}">
  <summary><h3>${esc(es ? family.titleEs : family.title)}</h3></summary>
  <div class="study-note comparison-accordion-content">
    <p>${esc(data.summary)}</p>${audio}
    ${comparisonSections(family, language)}
    <a class="comparison-card__open comparison-accordion-reader-link" data-chapter-url="${family.slug}${suffix}.html" data-chapter-number="${family.number}" href="continuous-reader.html?group=supplemental-herb-families&amp;lang=${language}&amp;chapter=${family.number}">${es ? 'Lectura continua →' : 'Continuous reading →'}</a>
  </div>
</details>`;
  }).join('\n');
  return `<!doctype html><html lang="${es ? 'es' : 'en'}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="${es ? 'Seis familias botánicas adicionales comparadas por parte, identidad y seguridad.' : 'Six supplemental botanical families compared by part, identity and safety.'}"><title>${es ? 'Familias Adicionales de Hierbas' : 'Supplemental Herb Families'} | AcupunctureTests</title><link rel="alternate" hreflang="${es ? 'en' : 'es'}" href="supplemental-herb-families${es ? '' : '-es'}.html"><link rel="stylesheet" href="comparisons.css?v=${cssVersion}"><link rel="stylesheet" href="comparison-accordion.css?v=1"><script defer src="comparisons.js?v=20261026-3"></script><script defer src="comparison-accordion.js?v=1"></script></head><body>
<header class="comparison-topbar"><div class="comparison-shell comparison-topbar__inner"><span class="comparison-brand"><span class="comparison-brand__mark" aria-hidden="true">☯</span><span>AcupunctureTests</span></span><span style="display:flex;gap:8px;flex-wrap:wrap">${audioReviewReturn(language, 'secondary-study-guide', 'supplemental-herb-families')}<a class="comparison-back" href="supplemental-herb-families${es ? '' : '-es'}.html">${es ? 'English' : 'Español'}</a>${studyGuideReturn(es)}</span></div></header>
<main class="comparison-shell comparison-accordion"><section class="comparison-hero comparison-accordion-intro"><h1>${es ? 'Familias Adicionales de Hierbas' : 'Supplemental Herb Families'}</h1><p>${es ? 'Completa la hoja maestra con seis conjuntos de plantas, partes y parientes que suelen confundirse.' : 'Complete the master sheet with six plant, part and relative clusters that are commonly confused.'}</p></section>
<div class="comparison-accordion-tools"><label><span class="sr-only">${es ? 'Buscar familias' : 'Search families'}</span><input class="comparison-search" type="search" placeholder="${es ? 'Buscar familia, parte o función' : 'Search family, part or job'}" data-comparison-search></label></div><section><header class="comparison-summary"><h2>${es ? 'Familias disponibles' : 'Available families'}</h2><p><span data-visible-count>${families.length}</span> ${es ? 'familias adicionales' : 'supplemental families'}</p></header><div class="comparison-grid comparison-accordion-grid" data-comparison-grid>${cards}</div><p class="comparison-empty" data-comparison-empty hidden>${es ? 'Ninguna familia coincide.' : 'No supplemental families match this search.'}</p></section></main><footer class="comparison-footer"><div class="comparison-shell">${es ? 'Hoja 31 · Conjuntos adicionales completos' : 'Sheet 31 · Complete supplemental clusters'}</div></footer></body></html>`;
}

for (const family of families) {
  writeFileSync(resolve(root, `${family.slug}.html`), detailPage(family, 'en'));
  writeFileSync(resolve(root, `${family.slug}-es.html`), detailPage(family, 'es'));
}
writeFileSync(resolve(root, 'supplemental-herb-families.html'), indexPage('en'));
writeFileSync(resolve(root, 'supplemental-herb-families-es.html'), indexPage('es'));
console.log(`Generated ${families.length * 2} Supplemental Herb Family pages and 2 indexes`);
