# Herbal Medicine · Punto de cierre antes de Foundations

**Fecha de corte** · 9 de diciembre de 2026.

**Estado** · el módulo principal está armado. Quedan comprobaciones puntuales de despliegue y funcionamiento en producción.

## Por dónde entrar

| Recurso | Ubicación |
|---|---|
| Biblioteca de Herbal Medicine | [Study Guide de Moodle](https://acupuncturetests.com/blocks/myprogress/study-guide.php?area=herbology&view=library) |
| Ruta de estudio y alcance del examen | [Board Guideline en inglés](https://acupuncturetests.com/study-guide/guidelines/chinese-herbal-medicine.html) · [Guía en español](https://acupuncturetests.com/study-guide/guidelines/chinese-herbal-medicine-es.html) |
| Índice de comparaciones y fichas individuales | [Single Herbs Comparisons](https://acupuncturetests.com/study-guide/comparisons/index.html) |
| Preguntas, flashcards y gráficos | [Herbal Comparisons Question Bank](https://acupuncturetests.com/study-guide/comparisons/herb-comparison-bank.html) |
| Combinaciones herbales de uso común | [Commonly Used Herbal Combinations](https://acupuncturetests.com/blocks/myprogress/common-herbal-combinations.php) |
| Repasos y orientación de la práctica | [Audio Review de Moodle](https://acupuncturetests.com/blocks/myprogress/herbology-audio-review.php) |
| Resultados de práctica | [My Study Score](https://acupuncturetests.com/blocks/myprogress/study-score.php) |

## Qué quedó construido

- **Board Guideline bilingüe.** Lectura continua del temario NCBAHM 2026, con los apéndices A–D, un orden de estudio, prioridades y repaso final. Los conteos de referencia son 304 hierbas del Apéndice A, 51 parejas Duì Yào del Apéndice B y 181 fórmulas del Apéndice C. El Apéndice D cubre sustancias obsoletas y sustituciones. [Temario de Chinese Herbal Medicine de NCBAHM](https://www.ncbahm.org/wp-content/uploads/pdf/NCBAHM_CH_Exam_Content_Outline-w-Bibliography_Jan_2026.pdf)
- **Guías y fichas.** Single Herbs y Formula Study Guide, listados y mapas por categoría, comparaciones de hierbas, fórmulas, patrones y patologías. El índice de hierbas muestra 247 notas comparativas. El banco aparte contiene 249 preguntas, 17 capítulos y 117 gráficos.
- **Audio y pronunciación.** Repasos generales, audio por pregunta en el banco y audio por ficha en las comparaciones. Las fichas con preguntas finales incorporan respuestas habladas y un desplegable para seguirlas por escrito. Los nombres chinos del audio se prepararon en pinyin sin marcas escritas de tono. El primer análisis de gráficos se revisó para partir de la categoría e interpretar lo que muestra cada comparación.
- **Práctica y seguimiento.** Quiz, Mock Exam, Exams y Simulation. El menú de Audio Review reúne orientaciones para usar esos recursos. My Study Score reúne resultados e indicadores por dominio.

## Comprobado en producción durante el trabajo

| Recurso | Evidencia de cierre |
|---|---|
| Safety Library | La terminal confirmó la publicación de las dos páginas y, para cada idioma, 12 audios individuales más el repaso general. |
| Duì Yào | La terminal confirmó el audio de pronunciación en pinyin para las 51 parejas, en el índice y en las fichas de ambos idiomas. |
| Combinaciones comunes | El instalador de Moodle confirmó el repaso general en inglés y español. |
| Preguntas al final de fichas | Una captura mostró el audio de preguntas y respuestas en reproducción. La cobertura completa y las transcripciones se verificaron en el código, sin una comprobación ficha por ficha en el sitio. |
| Lector de Single Herbs | Una captura posterior a la recarga de Apache mostró el lector compacto en reproducción y el progreso por fragmento. |
| My Study Score | La terminal confirmó la instalación de resultados de simulación y del rendimiento por dominio. |

## Qué revisar al retomar

1. **Últimos ajustes de interfaz.** Confirmar en Moodle el botón **Detener** de Single Herbs y Formula Study Guide, la eliminación del recuadro introductorio de Single Herbs, la altura del Formula Category Map y el banner de Audio Review. Las versiones están en GitHub y se probaron en réplicas. Falta constancia de que esas versiones concretas se hayan publicado y revisado en el sitio.
2. **Audio por ficha y por gráfico.** Probar una combinación común individual, una comparación en el lector continuo, una pregunta del banco y un gráfico, en inglés y español. El código y los archivos de audio están preparados. La comprobación en producción de todas esas rutas sigue pendiente.
3. **Pronunciación y edición del texto.** Escuchar una respuesta con categorías separadas por un punto medio para comprobar la fluidez tras el ajuste del guion. La revisión de Ma Huang + Gui Zhi está en GitHub. Comprobar en el sitio la ficha y el audio en el pasaje sobre la capa nutritiva y muscular.
4. **Subtítulos de Chrome.** El recuadro negro de las capturas corresponde a Subtítulos automáticos del navegador. Se controla en `chrome://settings/accessibility`.

## Referencias para retomar el trabajo

| Cambio | Referencia |
|---|---|
| Pronunciación de Duì Yào | [fb9aeac5](https://github.com/miamiacupuntura/boardacupuncture/commit/fb9aeac5) · [Revisión Ma Huang + Gui Zhi](https://github.com/miamiacupuntura/boardacupuncture/commit/990fae57) |
| Audio de las 70 combinaciones comunes | [ca57a8da](https://github.com/miamiacupuntura/boardacupuncture/commit/ca57a8da) |
| Interpretación de gráficos y nuevo audio de preguntas | [5f255344](https://github.com/miamiacupuntura/boardacupuncture/commit/5f255344) · [e46a4bc0](https://github.com/miamiacupuntura/boardacupuncture/commit/e46a4bc0) |
| Audio y respuestas escritas en fichas | [717f30ad](https://github.com/miamiacupuntura/boardacupuncture/commit/717f30ad) · [8e7e15e5](https://github.com/miamiacupuntura/boardacupuncture/commit/8e7e15e5) |
| Ajustes finales de Single Herbs, Formula Study Guide y Formula Category Map | [f3ae25c3](https://github.com/miamiacupuntura/boardacupuncture/commit/f3ae25c3) · [837f45c0](https://github.com/miamiacupuntura/boardacupuncture/commit/837f45c0) · [547a81d4](https://github.com/miamiacupuntura/boardacupuncture/commit/547a81d4) |
| Banner de Audio Review | [41cf6b2e](https://github.com/miamiacupuntura/boardacupuncture/commit/41cf6b2e) |

**Punto de partida en Foundations.** La estructura en GitHub sigue la ruta **Study Guide → Introduction → Yin and Yang → Five Elements**. La **Board Guideline** queda como segundo botón de la guía principal. [Estructura de Foundations](https://github.com/miamiacupuntura/boardacupuncture/commit/3aea77bcb56ba6d1284861e489304526398fb809)
