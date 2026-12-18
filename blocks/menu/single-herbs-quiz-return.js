(() => {
    const board = '/blocks/menu/herbology-board.php';
    const marker = 'fromsingleherbsquiz';
    const page = new URL(location.href);
    const referrer = document.referrer ? new URL(document.referrer) : null;
    const isBoard = url => url?.origin === page.origin && url.pathname.endsWith(board);
    const isList = url => isBoard(url) && url.searchParams.get('track') === 'quiz'
        && url.searchParams.get('quizsection') === 'herbs' && !url.hash
        && [...url.searchParams.keys()].every(key => ['track', 'quizsection', 'lang', 'from'].includes(key));
    const spanish = (page.searchParams.get('lang') || document.documentElement.lang).toLowerCase().startsWith('es');
    const main = document.querySelector('main,[role="main"],#region-main');

    if (!main) {
        return;
    }
    if (isList(page)) {
        const category = /^(single herbs quiz|herbs\b|(?:aromatic )?substances\b|medicinals\b|hierbas\b|sustancias\b|cuestionario de hierbas)/i;
        for (const link of main.querySelectorAll('a[href]')) {
            const destination = new URL(link.href);
            if (destination.origin === page.origin && !isList(destination)
                    && category.test(link.textContent.trim())) {
                destination.searchParams.set(marker, '1');
                link.href = destination.href;
            }
        }
        return;
    }

    const followedCategory = page.searchParams.get(marker) === '1'
        || (referrer?.origin === page.origin && referrer.searchParams.get(marker) === '1'
            && (isBoard(page) || page.pathname.includes('/mod/quiz/')));
    if (!followedCategory || main.querySelector('[data-single-herbs-quiz-return]')) {
        return;
    }
    const prefix = (isBoard(page) ? page.pathname : isBoard(referrer) ? referrer.pathname : board).slice(0, -board.length);
    const destination = new URL(prefix + board, page.origin);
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
