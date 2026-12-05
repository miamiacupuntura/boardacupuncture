const studyGuideUrl = '/blocks/myprogress/study-guide.php?area=herbology&amp;view=library';

export function studyGuideReturn(isSpanish) {
  const label = isSpanish ? '← Volver a la guía de estudio' : '← Back to Study Guide';
  return `<a class="comparison-back" href="${studyGuideUrl}">${label}</a>`;
}
