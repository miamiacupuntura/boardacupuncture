// Curated study groupings. A related strategy is not evidence of direct historical derivation.
const bilingual = (en, es) => ({en, es});

export const categories = {
  exterior: bilingual('Exterior & Harmonize', 'Exterior y armonización'),
  heat: bilingual('Clear Heat', 'Aclarar Calor'),
  warm: bilingual('Warm the Interior', 'Calentar el Interior'),
  tonify: bilingual('Tonify', 'Tonificar'),
  accumulation: bilingual('Phlegm, Damp & Blood Stasis', 'Flema, Humedad y estasis'),
  digestion: bilingual('Food Stagnation & Purgation', 'Estancamiento de alimentos y purgación'),
};

const family = (groups, extra = {}) => ({
  groups: groups.split(' '), ...extra,
});

export const metadata = {
  'ma-huang-tang-family': family('exterior heat'),
  'si-jun-zi-tang-family': family('tonify accumulation'),
  'si-wu-tang-family': family('tonify warm'),
  'liu-wei-di-huang-wan-family': family('tonify heat'),
  'er-chen-tang-family': family('accumulation heat'),
  'cheng-qi-tang-family': family('digestion heat accumulation'),
  'gui-zhi-tang-family': family('exterior warm', {links: ['jian-zhong-tang-family', 'dang-gui-si-ni-tang-family']}),
  'xiao-chai-hu-tang-family': family('exterior heat', {links: ['gui-zhi-tang-family']}),
  'bai-hu-tang-family': family('heat'),
  'si-ni-tang-family': family('warm'),
  'wu-ling-san-family': family('accumulation warm', {links: ['ping-wei-san-family']}),
  'zhu-yu-tang-family': family('accumulation'),
  'xiao-yao-san-family': family('tonify heat'),
  'ping-wei-san-family': family('accumulation exterior', {links: ['wu-ling-san-family']}),
  'li-zhong-wan-family': family('warm tonify'),
  'zuo-you-gui-family': family('tonify warm'),
  'bao-he-wan-family': family('digestion'),
  'ban-xia-xie-xin-tang-family': family('exterior heat digestion'),
  'jian-zhong-tang-family': family('warm tonify', {badge: bilingual('Derived from Gui Zhi Tang · Shang Han Lun', 'Derivada de Gui Zhi Tang · Shang Han Lun'), links: ['gui-zhi-tang-family']}),
  'si-miao-san-family': family('accumulation heat'),
  'si-shen-wan-family': family('warm'),
  'dang-gui-si-ni-tang-family': family('warm tonify', {badge: bilingual('Related to Gui Zhi Tang · Shang Han Lun', 'Relacionada con Gui Zhi Tang · Shang Han Lun'), links: ['gui-zhi-tang-family']}),
};

export const studyFocus = {
  'ma-huang-tang-family': {
    purpose: bilingual("Tell Cold from Heat when both cases mention wheezing.", "Distingue Frío de Calor cuando ambos casos mencionan sibilancias."),
    example: bilingual("Think Ma Huang Tang when chills stand out and there is no sweat. Think Ma Xing Shi Gan Tang when wheezing comes with fever and thirst.", "Recuerda Ma Huang Tang si predominan los escalofríos y no hay sudor. Si las sibilancias vienen con fiebre y sed, repasa Ma Xing Shi Gan Tang."),
  },
  'si-jun-zi-tang-family': {
    purpose: bilingual("See what changes when weak digestion comes with Phlegm.", "Reconoce qué cambia cuando la digestión débil viene con Flema."),
    example: bilingual("Si Jun Zi Tang is the base for Spleen Qi deficiency. Liu Jun Zi Tang adds Chen Pi and Ban Xia when Phlegm joins the picture.", "Si Jun Zi Tang es la base para la deficiencia de Qi de Bazo. Liu Jun Zi Tang añade Chen Pi y Ban Xia cuando también hay Flema."),
  },
  'si-wu-tang-family': {
    purpose: bilingual("Tell Blood deficiency apart from combined Qi and Blood deficiency.", "Distingue la deficiencia de Sangre de la deficiencia de Qi y Sangre."),
    example: bilingual("Si Wu Tang nourishes Blood. Ba Zhen Tang combines it with Si Jun Zi Tang to tonify Qi as well.", "Si Wu Tang nutre la Sangre. Ba Zhen Tang la combina con Si Jun Zi Tang para tonificar también el Qi."),
  },
  'liu-wei-di-huang-wan-family': {
    purpose: bilingual("Recognize when Kidney Yin deficiency comes with signs of Heat.", "Reconoce cuándo la deficiencia de Yin de Riñón viene con signos de Calor."),
    example: bilingual("Liu Wei Di Huang Wan is the Yin base. Review Zhi Bai Di Huang Wan when signs such as night sweats and heat in the palms and soles stand out.", "Liu Wei Di Huang Wan es la base para el Yin. Si destacan el sudor nocturno y el calor en palmas y plantas, repasa Zhi Bai Di Huang Wan."),
  },
  'er-chen-tang-family': {
    purpose: bilingual("Compare ordinary Damp-Phlegm with Phlegm-Heat.", "Compara la Flema-Humedad con la Flema-Calor."),
    example: bilingual("Er Chen Tang is the base for Damp-Phlegm. A bitter taste and a greasy yellow coating are clues to review Wen Dan Tang.", "Er Chen Tang es la base para la Flema-Humedad. El sabor amargo y la capa amarilla y grasosa son pistas para repasar Wen Dan Tang."),
  },
  'cheng-qi-tang-family': {
    purpose: bilingual("Use abdominal fullness to tell two constipation formulas apart.", "Usa la distensión abdominal para distinguir dos fórmulas de estreñimiento."),
    example: bilingual("Marked, firm distension points toward Da Cheng Qi Tang. If dryness and irritability stand out and the abdomen is less full, review Tiao Wei Cheng Qi Tang.", "La distensión marcada con dureza orienta hacia Da Cheng Qi Tang. Si destacan la sequedad y la irritabilidad con menos distensión, repasa Tiao Wei Cheng Qi Tang."),
  },
  'gui-zhi-tang-family': {
    purpose: bilingual("Notice what sweating and neck stiffness tell you about the Exterior pattern.", "Fíjate en el sudor y la rigidez de nuca para distinguir patrones de Exterior."),
    example: bilingual("Think Gui Zhi Tang when sweating comes with aversion to wind. For marked neck stiffness without sweating, review Ge Gen Tang.", "Recuerda Gui Zhi Tang si hay sudor y aversión al viento. Si hay rigidez marcada de nuca sin sudor, repasa Ge Gen Tang."),
  },
  'xiao-chai-hu-tang-family': {
    purpose: bilingual("Spot the clue that adds an Exterior pattern to Shaoyang.", "Reconoce la pista que indica un patrón de Exterior además del Shaoyang."),
    example: bilingual("Alternating chills and fever are a clue for Xiao Chai Hu Tang. Review Chai Hu Gui Zhi Tang when body aches suggest a concurrent Exterior pattern.", "La alternancia de escalofríos y fiebre orienta hacia Xiao Chai Hu Tang. Si también hay dolores corporales que sugieren un patrón de Exterior, repasa Chai Hu Gui Zhi Tang."),
  },
  'bai-hu-tang-family': {
    purpose: bilingual("Tell intense Heat from Heat that lingers after an illness.", "Distingue el Calor intenso del Calor que persiste después de una enfermedad."),
    example: bilingual("High fever, strong thirst and heavy sweating suggest Bai Hu Tang. Lingering Heat with fatigue and nausea suggests Zhu Ye Shi Gao Tang.", "Fiebre alta, mucha sed y sudor abundante orientan hacia Bai Hu Tang. Si persiste el Calor con fatiga y náuseas, repasa Zhu Ye Shi Gao Tang."),
  },
  'si-ni-tang-family': {
    purpose: bilingual("Recognize the signs of severe Yang deficiency with Cold.", "Reconoce los signos de deficiencia grave de Yang con Frío."),
    example: bilingual("For Si Ni Tang, remember the combination of icy limbs and a very weak pulse in a severe internal Cold pattern.", "Para recordar Si Ni Tang, asocia las extremidades heladas y el pulso muy débil con un patrón de Frío interno grave."),
  },
  'wu-ling-san-family': {
    purpose: bilingual("Check what accompanies difficult urination when comparing fluid patterns.", "Fíjate en qué acompaña a la micción difícil al comparar patrones de líquidos."),
    example: bilingual("Wu Ling San is a starting point for retained fluids. Thirst and signs of Heat with difficult urination are clues to review Zhu Ling Tang.", "Wu Ling San es un punto de partida para la retención de líquidos. Si la micción difícil viene con sed y signos de Calor, repasa Zhu Ling Tang."),
  },
  'zhu-yu-tang-family': {
    purpose: bilingual("Use the location of fixed pain to compare Blood stasis formulas.", "Usa la localización del dolor fijo para comparar fórmulas de estasis de Sangre."),
    example: bilingual("Review Xue Fu Zhu Yu Tang for fixed chest pain. For fixed lower abdominal pain with Cold signs, review Shao Fu Zhu Yu Tang.", "Repasa Xue Fu Zhu Yu Tang para el dolor fijo en el pecho. Si el dolor fijo está en el abdomen bajo y hay signos de Frío, repasa Shao Fu Zhu Yu Tang."),
  },
  'xiao-yao-san-family': {
    purpose: bilingual("Spot when a Xiao Yao San pattern also shows Heat.", "Reconoce cuándo un patrón de Xiao Yao San también muestra Calor."),
    example: bilingual("Compare Xiao Yao San with Jia Wei Xiao Yao San. In an exam vignette, irritability with flushing or a bitter taste can point toward the Jia Wei version.", "Compara Xiao Yao San con Jia Wei Xiao Yao San. En una pregunta de examen, la irritabilidad con rubor o sabor amargo puede orientar hacia Jia Wei."),
  },
  'ping-wei-san-family': {
    purpose: bilingual("Recognize when digestive Dampness comes with an Exterior pattern.", "Reconoce cuándo la Humedad digestiva viene con un patrón de Exterior."),
    example: bilingual("A heavy feeling and fullness after eating fit the Ping Wei San pattern. Think of Huo Xiang Zheng Qi San when vomiting or diarrhea comes with chills and headache.", "La pesadez y la plenitud después de comer encajan con Ping Wei San. Si hay vómitos o diarrea con escalofríos y dolor de cabeza, repasa Huo Xiang Zheng Qi San."),
  },
  'li-zhong-wan-family': {
    purpose: bilingual("Distinguish digestive Cold from a deeper Yang deficiency pattern.", "Distingue el Frío digestivo de un patrón más profundo de deficiencia de Yang."),
    example: bilingual("Abdominal pain eased by warmth is a clue for Li Zhong Wan. Marked cold limbs and profuse watery stools point toward Fu Zi Li Zhong Wan.", "El dolor abdominal que mejora con el calor orienta hacia Li Zhong Wan. Las extremidades muy frías y las heces acuosas abundantes orientan hacia Fu Zi Li Zhong Wan."),
  },
  'zuo-you-gui-family': {
    purpose: bilingual("Tell Kidney Yin and Kidney Yang deficiency apart.", "Distingue la deficiencia de Yin de Riñón de la de Yang."),
    example: bilingual("Associate Zuo Gui Wan with Kidney Yin and Essence. Associate You Gui Wan with Kidney Yang and Essence, especially when Cold stands out.", "Asocia Zuo Gui Wan con el Yin y la Esencia de Riñón. Asocia You Gui Wan con el Yang y la Esencia de Riñón, sobre todo cuando predomina el Frío."),
  },
  'bao-he-wan-family': {
    purpose: bilingual("Recognize the exam clues for food stagnation after overeating.", "Reconoce las pistas de estancamiento de alimentos después de comer en exceso."),
    example: bilingual("For Bao He Wan, remember a heavy meal followed by sour belching and abdominal distension.", "Para recordar Bao He Wan, piensa en una comida abundante seguida de eructos agrios y distensión abdominal."),
  },
  'ban-xia-xie-xin-tang-family': {
    purpose: bilingual("Recognize the combination of painless upper belly fullness and diarrhea.", "Reconoce la combinación de plenitud sin dolor en la parte alta del abdomen y diarrea."),
    example: bilingual("For Ban Xia Xie Xin Tang, look for fullness just below the sternum without pain, plus nausea, rumbling or diarrhea.", "Para recordar Ban Xia Xie Xin Tang, busca plenitud debajo del esternón sin dolor, con náuseas, ruidos intestinales o diarrea."),
  },
  'jian-zhong-tang-family': {
    purpose: bilingual("Spot when abdominal cramps come with marked fatigue.", "Distingue los cólicos abdominales cuando también hay cansancio marcado."),
    example: bilingual("Review Xiao Jian Zhong Tang for cramps eased by warmth and pressure. If there is also marked fatigue, compare it with Huang Qi Jian Zhong Tang.", "Repasa Xiao Jian Zhong Tang para los cólicos que mejoran con calor y presión. Si también hay cansancio marcado, compárala con Huang Qi Jian Zhong Tang."),
  },
  'si-miao-san-family': {
    purpose: bilingual("Recognize Damp-Heat that mainly affects the legs.", "Reconoce la Humedad-Calor que afecta sobre todo a las piernas."),
    example: bilingual("Er Miao San is the two-herb starting point. Review Si Miao Wan when the case emphasizes hot, heavy or swollen legs and joints.", "Er Miao San es el punto de partida con dos hierbas. Repasa Si Miao Wan si el caso destaca calor, pesadez o hinchazón en las piernas y articulaciones."),
  },
  'si-shen-wan-family': {
    purpose: bilingual("Use the timing of diarrhea as a clue in an exam question.", "Usa la hora de la diarrea como pista en una pregunta de examen."),
    example: bilingual("For Si Shen Wan, remember watery diarrhea before dawn with Cold and weakness.", "Para recordar Si Shen Wan, piensa en diarrea acuosa antes del amanecer, acompañada de Frío y debilidad."),
  },
  'dang-gui-si-ni-tang-family': {
    purpose: bilingual("Connect persistently cold hands and feet with signs of Blood deficiency.", "Relaciona las manos y los pies fríos con signos de deficiencia de Sangre."),
    example: bilingual("For Dang Gui Si Ni Tang, remember cold hands and feet with a pale tongue and a thin pulse.", "Para recordar Dang Gui Si Ni Tang, asocia manos y pies fríos con lengua pálida y pulso fino."),
  },
};

export const relatedComparisons = [
  ['yin-qiao-san-vs-sang-ju-yin', 'Yin Qiao San / Sang Ju Yin'],
  ['tian-ma-gou-teng-yin-vs-zhen-gan-xi-feng-tang', 'Tian Ma Gou Teng Yin / Zhen Gan Xi Feng Tang'],
  ['suan-zao-ren-tang-vs-tian-wang-bu-xin-dan-vs-gan-mai-da-zao-tang', 'Suan Zao Ren Tang / Tian Wang Bu Xin Dan'],
  ['ba-zheng-san-vs-zhu-ling-tang', 'Ba Zheng San / Zhu Ling Tang'],
  ['yin-chen-hao-tang-important-formula', 'Yin Chen Hao Tang'],
  ['xue-fu-zhu-yu-tang-vs-bu-yang-huan-wu-tang', 'Xue Fu Zhu Yu Tang / Bu Yang Huan Wu Tang'],
];

// Exact Appendix C (NCBAHM, Jan 2026) names used in the review and catalog.
export const appendixC = new Set([
  'Ba Zhen Tang',
  'Ba Zheng San',
  'Bai Hu Tang',
  'Ban Xia Bai Zhu Tian Ma Tang',
  'Ban Xia Xie Xin Tang',
  'Bao He Wan',
  'Bu Zhong Yi Qi Tang',
  'Chai Hu Gui Zhi Tang',
  'Chai Hu Jia Long Gu Mu Li Tang',
  'Da Chai Hu Tang',
  'Da Cheng Qi Tang',
  'Da Qing Long Tang',
  'Dang Gui Bu Xue Tang',
  'Dang Gui Si Ni Tang',
  'Er Chen Tang',
  'Er Miao San',
  'Fu Zi Li Zhong Wan',
  'Ge Gen Tang',
  'Ge Xia Zhu Yu Tang',
  'Gui Zhi Jia Long Gu Mu Li Tang',
  'Gui Zhi Tang',
  'Huang Qi Jian Zhong Tang',
  'Huo Xiang Zheng Qi San',
  'Huang Lian Jie Du Tang',
  'Jia Wei Xiao Yao San',
  'Li Zhong Wan',
  'Ling Gui Zhu Gan Tang',
  'Liu Jun Zi Tang',
  'Liu Wei Di Huang Wan',
  'Ma Zi Ren Wan',
  'Ma Huang Tang',
  'Ma Xing Shi Gan Tang',
  'Ping Wei San',
  'Qing Ying Tang',
  'Qi Ju Di Huang Wan',
  'Shao Fu Zhu Yu Tang',
  'Shen Ling Bai Zhu San',
  'Sang Ju Yin',
  'Shen Qi Wan',
  'Shen Tong Zhu Yu Tang',
  'Shi Quan Da Bu Tang',
  'Si Jun Zi Tang',
  'Si Miao Wan',
  'Si Ni San',
  'Si Ni Tang',
  'Si Shen Wan',
  'Si Wu Tang',
  'Tao Hong Si Wu Tang',
  'Suan Zao Ren Tang',
  'Tao He Cheng Qi Tang',
  'Tian Wang Bu Xin Dan',
  'Tiao Wei Cheng Qi Tang',
  'Wen Dan Tang',
  'Wu Ling San',
  'Wu Zhu Yu Tang',
  'Xiang Sha Liu Jun Zi Tang',
  'Xi Jiao Di Huang Wan',
  'Xiao Chai Hu Tang',
  'Xiao Cheng Qi Tang',
  'Xiao Jian Zhong Tang',
  'Xiao Qing Long Tang',
  'Xiao Yao San',
  'Xue Fu Zhu Yu Tang',
  'Yin Qiao San',
  'You Gui Wan',
  'You Gui Yin',
  'Zeng Ye Cheng Qi Tang',
  'Zhi Bai Di Huang Wan',
  'Zhen Wu Tang',
  'Zhu Ling Tang',
  'Zhu Ye Shi Gao Tang',
  'Zuo Gui Wan',
  'Zuo Gui Yin',
]);
