(() => {
    const board = '/blocks/menu/herbology-board.php';
    const page = new URL(location.href);
    const referrer = document.referrer ? new URL(document.referrer) : null;
    const main = document.querySelector('main,[role="main"],#region-main');
    const isBoard = url => url?.origin === page.origin && url.pathname.endsWith(board);
    const isHerbsQuiz = url => isBoard(url) && url.searchParams.get('track') === 'quiz'
        && url.searchParams.get('quizsection') === 'herbs';
    const isSelector = url => isHerbsQuiz(url) && !url.hash
        && [...url.searchParams.keys()].every(key => ['track', 'quizsection', 'lang', 'from'].includes(key));
    if (!main || !isSelector(referrer) || isSelector(page) || main.querySelector('[data-single-herbs-quiz-return]')) {
        return;
    }
    if (!isBoard(page) && !page.pathname.includes('/mod/quiz/')) {
        return;
    }
    const spanish = (page.searchParams.get('lang') || referrer.searchParams.get('lang') ||
        document.documentElement.lang).toLowerCase().startsWith('es');
    const destination = new URL(referrer.pathname, page.origin);
    destination.searchParams.set('track', 'quiz');
    destination.searchParams.set('quizsection', 'herbs');
    if (spanish) {
        destination.searchParams.set('lang', 'es');
    }
    const back = document.createElement('a');
    back.className = 'btn btn-outline-secondary mb-3';
    back.dataset.singleHerbsQuizReturn = '';
    back.href = destination.href;
    back.textContent = spanish ? '← Volver a Quiz de hierbas individuales' : '← Back to Single Herbs Quiz';
    main.prepend(back);
})();
