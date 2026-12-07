const studyGuideUrl = '/blocks/myprogress/study-guide.php?area=herbology&amp;view=library';

export function studyGuideReturn(isSpanish) {
  const label = isSpanish ? '← Volver a la guía de estudio' : '← Back to Study Guide';
  return `<a class="comparison-back" href="${studyGuideUrl}">${label}</a>`;
}

export function audioReviewReturn(language, topic, lesson) {
  const params = new URLSearchParams({
    topic,
    lesson,
    lang: language,
    return: studyGuideUrl.replaceAll('&amp;', '&'),
  });
  const label = language === 'es' ? '← Volver al audio' : '← Back to audio';
  return `<a class="comparison-back" id="herbology-audio-reference-return" href="/blocks/myprogress/herbology-audio-review.php?${params.toString().replaceAll('&', '&amp;')}#${encodeURIComponent(lesson)}" style="border-color:#aacec9;background:#edf8f6;color:#075e57">${label}</a>`;
}
