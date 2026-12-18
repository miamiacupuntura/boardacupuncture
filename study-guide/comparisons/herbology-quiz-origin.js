(() => {
    const page = new URL(location.href);
    const assets = new URL('.', document.currentScript.src);
    const key = 'quizreturn';
    const board = '/blocks/menu/herbology-board.php';
    const guide = '/blocks/myprogress/study-guide.php';
    const formulaPractice = /\/study-guide\/comparisons\/formula-practice(?:-es)?\.html$/.test(page.pathname);
    const modificationsPractice = formulaPractice && page.searchParams.get('scope') === 'modifications';
    const staticActivity = /\/study-guide\/comparisons\/(?:single-herb-practice|formula-practice|maciocia-formula-practice|dui-yao(?:-practice|-quiz)?(?:-v[0-9]+)?|formula-modifications?(?:-practice|-quiz)?|miscellaneous-practice|(?:herbology-)?clinical-cases(?:-quiz)?)(?:-es)?\.html$/;
    const isBoard = url => url?.origin === page.origin && url.pathname.endsWith(board);
    const isMenu = url => isBoard(url) && url.searchParams.get('track') === 'quiz';
    const isLibrary = url => url?.origin === page.origin && url.pathname.endsWith(guide)
        && url.searchParams.get('area') === 'herbology';
    const isActivity = url => url?.origin === page.origin
        && (isBoard(url) || staticActivity.test(url.pathname) || /\/mod\/quiz\/[^/]+\.php$/.test(url.pathname));
    const localPath = url => url.pathname + url.search + url.hash;
    const tracks = new Map([
        ['herbs', 'practice'], ['formulas', 'practice'], ['domains', 'practice'],
        ['quiz', 'quiz'], ['formula_modifications', 'quiz'], ['clinical_cases', 'quiz'], ['clinicalcases', 'quiz'],
        ['mock', 'mock'], ['exams', 'exams'], ['simulation', 'simulation'],
    ]);
    const sectionFor = url => {
        if (isLibrary(url)) return 'guide';
        if (isBoard(url)) {
            const track = (url.searchParams.get('track') || '').toLowerCase().replace(/-/g, '_');
            return tracks.get(track) || (/quiz|dui_?yao|formula_modifications|clinical_?cases/.test(track) ? 'quiz' : null);
        }
        if (url?.origin === page.origin && staticActivity.test(url.pathname)) return 'quiz';
        return null;
    };
    const normalize = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9]+/g, ' ').trim();
    const topicFromText = text => {
        const topic = normalize(text);
        if (/\bdui\s*yao\b/.test(topic)) return 'dui-yao';
        if (/\b(formula\s*modifications?|modificaciones? de formulas)\b/.test(topic)) return 'formula-modifications';
        return null;
    };
    const topicFromUrl = url => {
        if (url?.origin !== page.origin) return null;
        return topicFromText([
            url.pathname, ...['track', 'quizsection', 'quiztype', 'section'].map(name => url.searchParams.get(name)),
        ].join(' '));
    };
    const allowedOrigin = raw => {
        if (!raw || raw.length > 4096 || !raw.startsWith('/') || raw.startsWith('//')) return null;
        const url = new URL(raw, page.origin);
        const modificationsLauncher = modificationsPractice && isBoard(url)
            && /^formula[ _-]?modifications$/.test(url.searchParams.get('track') || '');
        const formulaGuide = formulaPractice && url.origin === page.origin
            && /\/study-guide\/comparisons\/formula-navigator(?:-es)?\.html$/.test(url.pathname);
        if (!sectionFor(url) && !modificationsLauncher && !formulaGuide) return null;
        url.searchParams.delete('sesskey');
        return url;
    };
    const referrer = document.referrer ? new URL(document.referrer) : null;
    const spanish = (page.searchParams.get('lang') || document.documentElement.lang).toLowerCase().startsWith('es');
    const label = spanish ? '← Volver a la página anterior' : '← Back to previous page';
    const main = document.querySelector('main,[role="main"],#region-main');
    if (!main) return;

    const source = new URL(page);
    source.searchParams.delete('sesskey');
    if (localPath(source).length > 3500) source.searchParams.delete(key);
    const currentSection = sectionFor(page);
    const subdirectory = assets.pathname.split('/study-guide/comparisons/')[0];
    const toolbar = document.createElement('div');
    toolbar.className = 'herbology-navigation';
    const nav = document.createElement('nav');
    nav.className = 'herbology-navigation__links';
    nav.setAttribute('aria-label', spanish ? 'Navegación de Herbology' : 'Herbology navigation');
    const sections = [
        ['guide', 'Study Guide', 'Guía de estudio', guide, {area: 'herbology', view: 'library'}],
        ['practice', 'Practice', 'Práctica', board, {track: 'herbs'}],
        ['quiz', 'Quiz', 'Cuestionarios', board, {track: 'quiz'}],
        ['mock', 'Mock Exam', 'Simulacros', board, {track: 'mock'}],
        ['exams', 'Exams', 'Exámenes', board, {track: 'exams'}],
        ['simulation', 'Simulation', 'Simulación', board, {track: 'simulation'}],
    ];
    if (currentSection) {
        for (const [id, en, es, path, parameters] of sections) {
            const link = document.createElement('a');
            const url = new URL(subdirectory + path, page.origin);
            for (const [name, value] of Object.entries(parameters)) url.searchParams.set(name, value);
            if (spanish) url.searchParams.set('lang', 'es');
            if (id === currentSection) {
                link.setAttribute('aria-current', 'location');
            } else if (id !== 'guide') {
                url.searchParams.set(key, localPath(source));
            }
            link.href = url.href;
            link.textContent = spanish ? es : en;
            nav.append(link);
        }
        toolbar.append(nav);
        main.prepend(toolbar);
    }

    function destinationFromLink(link) {
        const dest = new URL(link.href, page);
        return isActivity(dest) && localPath(dest) !== localPath(page) ? dest : null;
    }

    const card = /^(single herbs quiz|formula quiz|dui yao quiz|formula modifications quiz|miscellaneous quiz|clinical cases|cuestionario de hierbas individuales|cuestionario de formulas|cuestionario de dui yao|cuestionario de modificaciones de formulas|cuestionario de temas variados|casos clinicos)( |$)/;
    const isTargetActivity = url => Boolean(topicFromUrl(url))
        && (isBoard(url) || url.pathname.includes('/study-guide/comparisons/'));
    const remember = (topic, url) => {
        if (!topic || !url) return;
        try {
            sessionStorage.setItem(`herbology-quiz-origin:${topic}`, localPath(url));
        } catch (_) {
            // The link already carries the origin if browser storage is unavailable.
        }
    };
    const remembered = topic => {
        if (!topic) return null;
        try {
            return allowedOrigin(sessionStorage.getItem(`herbology-quiz-origin:${topic}`));
        } catch (_) {
            return null;
        }
    };
    if (isLibrary(page) || isMenu(page)) {
        for (const control of main.querySelectorAll('a[href], button, [role="button"]')) {
            if (toolbar.contains(control)) continue;
            const destination = control.matches('a[href]') ? new URL(control.href, page) : null;
            const title = normalize(control.textContent);
            const topic = topicFromUrl(destination) || topicFromText(title);
            if (!card.test(title) && !isTargetActivity(destination)) continue;
            if (topic) control.addEventListener('click', () => remember(topic, source), {capture: true});
            if (!destination || (!isActivity(destination) && !isTargetActivity(destination))
                    || localPath(destination) === localPath(page)) continue;
            destination.searchParams.set(key, localPath(source));
            control.href = destination.href;
        }
    }
    if (!isActivity(page) && !isTargetActivity(page)) {
        if (currentSection) attachStyles();
        return;
    }

    const topic = (modificationsPractice ? 'formula-modifications' : topicFromUrl(page)) || (!isMenu(page)
        ? topicFromText(main.querySelector('h1, h2')?.textContent || '') : null);
    const explicit = allowedOrigin(page.searchParams.get(key));
    const fromRedirect = isActivity(referrer) || isTargetActivity(referrer)
        ? allowedOrigin(referrer.searchParams.get(key)) : null;
    const direct = referrer?.origin === page.origin ? allowedOrigin(localPath(referrer)) : null;
    const isHerbCategory = /\/single-herb-practice(?:-es)?\.html$/.test(page.pathname)
        && page.searchParams.has('chapter');
    const standaloneFormula = formulaPractice && !page.searchParams.has('from') && !modificationsPractice;
    const fallback = standaloneFormula ? new URL(spanish ? 'formula-navigator-es.html' : 'formula-navigator.html', page)
        : new URL(isHerbCategory ? board + '?track=quiz&quizsection=herbs'
            : guide + '?area=herbology&view=library', page.origin);
    if (spanish && !standaloneFormula) fallback.searchParams.set('lang', 'es');
    const heading = main.querySelector('h1, h2')?.textContent || document.title;
    const isHerbologyQuiz = currentSection || isTargetActivity(page) || (isBoard(page) && card.test(normalize(heading)));
    const previousPage = formulaPractice ? direct || fromRedirect : fromRedirect || direct;
    const origin = explicit || previousPage || remembered(topic) || (isHerbologyQuiz ? fallback : null);
    if (!origin || localPath(origin) === localPath(page)) {
        if (currentSection) attachStyles();
        return;
    }
    remember(topic, origin);

    // Keep the origin when Moodle goes from the launcher to the attempt or review.
    if (!explicit) {
        page.searchParams.set(key, localPath(origin));
        history.replaceState(history.state, '', page);
    }

    const backLabel = /^(back|go back|study guide|back to (?:the )?(?:study guide|library|quiz|quizzes|herbology quiz)|volver|regresar|guia de estudio|(?:volver|regresar) (?:a|al|a la) (?:guia de estudio|biblioteca|cuestionario|cuestionarios))$/;
    const primarySelector = '.quiz-back,[data-herbology-quiz-origin],[data-single-herbs-quiz-return]';
    const previous = [...main.querySelectorAll(primarySelector)];
    if (formulaPractice) {
        const guideBack = [...document.querySelectorAll('.comparison-topbar a[href]')].find(link =>
            link.hasAttribute('data-quiz-guide-back') ||
            /^(back to (the )?guide|volver a la guia)$/.test(normalize(link.textContent)));
        if (guideBack && !previous.includes(guideBack)) previous.push(guideBack);
    }
    const primary = previous.find(control => control.matches('a')) || document.createElement('a');
    for (const control of previous) {
        if (control !== primary) control.remove();
    }

    // The same link stays above the activity controls on Moodle and standalone quizzes.
    attachStyles();
    primary.className = 'herbology-quiz-back';
    primary.href = origin.href;
    primary.textContent = label;
    primary.dataset.herbologyQuizOrigin = '';
    if (currentSection) toolbar.prepend(primary);
    else main.prepend(primary);

    const existing = [...main.querySelectorAll('a[href], button, [role="button"]')].filter(control =>
        control !== primary && topic && (backLabel.test(normalize(control.textContent))
            || (control.matches('a[href]') && isLibrary(new URL(control.href, page)))));
    for (const back of existing) {
        if (back.matches('a')) {
            back.href = origin.href;
        } else if (back.matches('button')) {
            back.type = 'button';
        }
        back.addEventListener('click', event => {
            if (back.matches('a') && (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey)) return;
            event.preventDefault();
            event.stopImmediatePropagation();
            location.assign(origin);
        }, {capture: true});
    }
    function attachStyles() {
        const stylesheet = document.createElement('link');
        stylesheet.rel = 'stylesheet';
        stylesheet.href = new URL('herbology-quiz-origin.css?v=2', assets).href;
        document.head.append(stylesheet);
    }

    // Language switches and another page of the same activity keep the original launcher.
    const languageLinks = new Set(main.querySelectorAll('a[href]'));
    if (formulaPractice) {
        for (const link of document.querySelectorAll('.comparison-topbar a[data-practice-language]')) {
            languageLinks.add(link);
        }
    }
    for (const link of languageLinks) {
        if (link === primary || existing.includes(link) || !(link.matches('[data-practice-language],[hreflang]') ||
                /^(english|espanol)$/.test(normalize(link.textContent)))) continue;
        const destination = destinationFromLink(link);
        if (destination) {
            if (modificationsPractice) {
                destination.searchParams.set('scope', 'modifications');
            }
            destination.searchParams.set(key, localPath(origin));
            link.href = destination.href;
        }
    }
})();
