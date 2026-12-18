(() => {
    const page = new URL(location.href);
    const key = 'quizreturn';
    const board = '/blocks/menu/herbology-board.php';
    const guide = '/blocks/myprogress/study-guide.php';
    const staticActivity = /\/study-guide\/comparisons\/(?:single-herb-practice|formula-practice|maciocia-formula-practice|dui-yao(?:-practice|-quiz)?|formula-modifications|miscellaneous-practice|(?:herbology-)?clinical-cases(?:-quiz)?)(?:-es)?\.html$/;
    const isBoard = url => url?.origin === page.origin && url.pathname.endsWith(board);
    const isMenu = url => isBoard(url) && url.searchParams.get('track') === 'quiz';
    const isLibrary = url => url?.origin === page.origin && url.pathname.endsWith(guide)
        && url.searchParams.get('area') === 'herbology';
    const isActivity = url => url?.origin === page.origin
        && (isBoard(url) || staticActivity.test(url.pathname) || /\/mod\/quiz\/[^/]+\.php$/.test(url.pathname));
    const localPath = url => url.pathname + url.search + url.hash;
    const allowedOrigin = raw => {
        if (!raw || raw.length > 4096 || !raw.startsWith('/') || raw.startsWith('//')) return null;
        const url = new URL(raw, page.origin);
        return isLibrary(url) || isMenu(url) ? url : null;
    };
    const referrer = document.referrer ? new URL(document.referrer) : null;
    const spanish = (page.searchParams.get('lang') || document.documentElement.lang).toLowerCase().startsWith('es');
    const label = spanish ? '← Volver a la página anterior' : '← Back to previous page';
    const main = document.querySelector('main,[role="main"],#region-main');
    if (!main) return;

    function destinationFromLink(link) {
        const dest = new URL(link.href, page);
        return isActivity(dest) && localPath(dest) !== localPath(page) ? dest : null;
    }

    const normalize = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9]+/g, ' ').trim();
    const card = /^(single herbs quiz|formula quiz|dui yao quiz|formula modifications quiz|miscellaneous quiz|clinical cases|cuestionario de hierbas individuales|cuestionario de formulas|cuestionario de dui yao|cuestionario de modificaciones de formulas|cuestionario de temas variados|casos clinicos)( |$)/;
    if (isLibrary(page) || isMenu(page)) {
        for (const link of main.querySelectorAll('a[href]')) {
            if (!card.test(normalize(link.textContent))) continue;
            const destination = destinationFromLink(link);
            if (!destination) continue;
            destination.searchParams.set(key, localPath(page));
            link.href = destination.href;
        }
    }
    if (!isActivity(page)) return;

    const explicit = allowedOrigin(page.searchParams.get(key));
    const fromRedirect = isActivity(referrer) ? allowedOrigin(referrer.searchParams.get(key)) : null;
    const direct = referrer && allowedOrigin(localPath(referrer));
    const origin = explicit || fromRedirect || (referrer?.origin === page.origin ? direct : null);
    if (!origin || localPath(origin) === localPath(page)) return;

    // Keep the origin when Moodle goes from the launcher to the attempt or review.
    if (!explicit) {
        page.searchParams.set(key, localPath(origin));
        history.replaceState(history.state, '', page);
    }

    const previous = main.querySelector('.quiz-back');
    const back = previous || document.createElement('a');
    back.href = origin.href;
    back.textContent = label;
    back.dataset.herbologyQuizOrigin = '';
    if (!previous) {
        back.className = 'comparison-back btn btn-outline-secondary mb-3';
        const header = main.querySelector('h1, h2');
        if (header) header.before(back);
        else main.prepend(back);
    }
    // Language switches and another page of the same activity keep the original launcher.
    for (const link of main.querySelectorAll('a[href]')) {
        if (link === back || !(link.matches('[data-practice-language],[hreflang]') ||
                /^(english|espanol)$/.test(normalize(link.textContent)))) continue;
        const destination = destinationFromLink(link);
        if (destination) {
            destination.searchParams.set(key, localPath(origin));
            link.href = destination.href;
        }
    }
})();
