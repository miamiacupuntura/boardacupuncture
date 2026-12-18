(() => {
    const page = new URL(location.href);
    const assets = new URL('.', document.currentScript.src);
    const key = 'quizreturn';
    const board = '/blocks/menu/herbology-board.php';
    const guide = '/blocks/myprogress/study-guide.php';
    const player = '/blocks/myprogress/foundations-exam-one.php';
    const foundationArticle = /\/study-guide\/foundations\/[^/]+\.html$/;
    const isFoundationGuide = url => url?.origin === page.origin && url.pathname.endsWith(guide)
        && url.searchParams.get('area') === 'foundations' && url.searchParams.get('view') !== 'construction';
    const isFoundationPlayer = url => url?.origin === page.origin && url.pathname.endsWith(player);
    const isFoundation = url => isFoundationGuide(url) || isFoundationPlayer(url)
        || (url?.origin === page.origin && foundationArticle.test(url.pathname));
    const foundations = isFoundation(page);
    const moduleNames = new Map([
        ['pointlocation', ['Acupuncture', 'Acupuntura']],
        ['biomedicine', ['Biomedicine', 'Biomedicina']],
        ['cleanneedle', ['CNT', 'CNT']],
    ]);
    const moduleGuide = url => url?.origin === page.origin && url.pathname.endsWith(guide)
        && ['library', null, ''].includes(url.searchParams.get('view')) && moduleNames.get(url.searchParams.get('area'));
    const studyModule = moduleGuide(page);
    const formulaPractice = /\/study-guide\/comparisons\/formula-practice(?:-es)?\.html$/.test(page.pathname);
    const modificationsPractice = formulaPractice && page.searchParams.get('scope') === 'modifications';
    const staticActivity = /\/study-guide\/comparisons\/(?:single-herb-practice|formula-practice|maciocia-formula-practice|dui-yao(?:-practice|-quiz)?(?:-v[0-9]+)?|formula-modifications?(?:-practice|-quiz)?|miscellaneous-practice|(?:herbology-)?clinical-cases(?:-quiz)?)(?:-es)?\.html$/;
    const isBoard = url => url?.origin === page.origin && url.pathname.endsWith(board);
    const isMenu = url => isBoard(url) && url.searchParams.get('track') === 'quiz';
    const isLibrary = url => url?.origin === page.origin && url.pathname.endsWith(guide)
        && url.searchParams.get('area') === 'herbology';
    const isActivity = url => url?.origin === page.origin
        && (isFoundation(url) || isLibrary(url) || moduleGuide(url) || isBoard(url) || staticActivity.test(url.pathname)
            || /\/mod\/quiz\/[^/]+\.php$/.test(url.pathname));
    const localPath = url => url.pathname + url.search + url.hash;
    const isDashboard = url => url?.origin === page.origin && /\/my(?:\/index\.php|\/)?$/.test(url.pathname);
    const tracks = new Map([
        ['herbs', 'practice'], ['formulas', 'practice'], ['domains', 'practice'],
        ['quiz', 'quiz'], ['formula_modifications', 'quiz'], ['clinical_cases', 'quiz'], ['clinicalcases', 'quiz'],
        ['mock', 'mock'], ['exams', 'exams'], ['simulation', 'simulation'],
    ]);
    const foundationViews = new Map([
        ['practice', 'practice'], ['flashcards', 'practice'], ['quiz', 'quiz'], ['matching', 'quiz'],
        ['response', 'quiz'], ['patterns', 'quiz'], ['pathology', 'quiz'], ['mock', 'mock'],
        ['exams', 'exams'], ['simulation', 'simulation'],
    ]);
    const sectionFor = url => {
        if (isFoundationGuide(url)) return foundationViews.get(url.searchParams.get('view')) || 'guide';
        if (isFoundationPlayer(url)) {
            if (url.searchParams.has('mock')) return 'mock';
            return url.searchParams.get('simulation') === '1' ? 'simulation' : 'exams';
        }
        if (isFoundation(url)) return /(?:flashcards|case-histories)(?:-es)?\.html$/.test(url.pathname) ? 'practice' : 'guide';
        if (isLibrary(url) || moduleGuide(url)) return 'guide';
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
        const dashboard = foundations && isDashboard(url);
        if (foundations ? !isFoundation(url) && !dashboard
            : isFoundation(url) || moduleGuide(url) || (!sectionFor(url) && !dashboard && !modificationsLauncher && !formulaGuide)) return null;
        url.searchParams.delete('sesskey');
        return url;
    };
    const referrer = document.referrer ? new URL(document.referrer) : null;
    const spanish = (page.searchParams.get('lang') || document.documentElement.lang).toLowerCase().startsWith('es');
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
    const subject = studyModule ? studyModule[spanish ? 1 : 0] : foundations ? 'Foundations' : 'Herbology';
    nav.setAttribute('aria-label', spanish ? `Navegación de ${subject}` : `${subject} navigation`);
    const sections = [
        ['guide', 'Study Guide', 'Guía de estudio', 'library', 'library'],
        ['practice', 'Practice', 'Práctica', 'practice', 'herbs'],
        ['quiz', 'Quiz', 'Cuestionarios', 'quiz', 'quiz'],
        ['mock', 'Mock Exam', 'Simulacros', 'mock', 'mock'],
        ['exams', 'Exams', 'Exámenes', 'exams', 'exams'],
        ['simulation', 'Simulation', 'Simulación', 'simulation', 'simulation'],
    ];
    if (currentSection) {
        const sectionTargets = new Map();
        for (const [id, en, es, foundationView, herbologyTrack] of sections) {
            const link = document.createElement('a');
            link.textContent = spanish ? es : en;
            if (studyModule) {
                const panel = main.querySelector(`[data-section="${id === 'guide' ? 'main' : id}"]`);
                const anchor = panel?.querySelector('[id^="module-library-"]')?.id;
                if (id !== 'guide' && (!anchor || !panel.querySelector('a[href]'))) {
                    const unavailable = document.createElement('span');
                    unavailable.setAttribute('role', 'link');
                    unavailable.setAttribute('aria-disabled', 'true');
                    unavailable.textContent = link.textContent;
                    nav.append(unavailable);
                    continue;
                }
                const url = new URL(page);
                url.searchParams.delete('sesskey');
                url.hash = id === 'guide' ? '' : anchor;
                link.href = url.href;
                sectionTargets.set(url.hash, link);
                nav.append(link);
                continue;
            }
            const studyGuide = foundations || id === 'guide';
            const url = new URL(subdirectory + (studyGuide ? guide : board), page.origin);
            if (studyGuide) {
                url.searchParams.set('area', subject.toLowerCase());
                url.searchParams.set('view', foundationView);
            } else {
                url.searchParams.set('track', herbologyTrack);
            }
            if (spanish) url.searchParams.set('lang', 'es');
            if (id === currentSection) {
                link.setAttribute('aria-current', 'location');
            } else if (id !== 'guide' || foundations) {
                url.searchParams.set(key, localPath(source));
            }
            link.href = url.href;
            nav.append(link);
        }
        if (studyModule) {
            const highlight = () => {
                for (const link of sectionTargets.values()) link.removeAttribute('aria-current');
                (sectionTargets.get(location.hash) || sectionTargets.get(''))?.setAttribute('aria-current', 'location');
            };
            highlight();
            window.addEventListener('hashchange', highlight);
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
            sessionStorage.setItem(`${subject.toLowerCase()}-quiz-origin:${topic}`, localPath(url));
        } catch (_) {
            // The link already carries the origin if browser storage is unavailable.
        }
    };
    const remembered = topic => {
        if (!topic) return null;
        try {
            return allowedOrigin(sessionStorage.getItem(`${subject.toLowerCase()}-quiz-origin:${topic}`));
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
    const languageControl = link => link.matches('[data-practice-language],[hreflang]')
        || /^(english|espanol)$/.test(normalize(link.textContent));

    if (foundations) {
        for (const link of main.querySelectorAll('a[href]')) {
            if (toolbar.contains(link) || languageControl(link) || link.textContent.trim().startsWith('←')) continue;
            const destination = new URL(link.href, page);
            if (!isFoundation(destination) ||
                    (destination.pathname === page.pathname && destination.search === page.search)) continue;
            destination.searchParams.set(key, localPath(source));
            link.href = destination.href;
            if (isFoundationPlayer(destination)
                    || (destination.searchParams.has('exam') && /^(linear|adaptive)$/.test(destination.searchParams.get('mode')))) {
                link.addEventListener('click', () => remember(`player-${sectionFor(destination)}`, source), {capture: true});
            }
        }
        if (currentSection === 'mock' && isFoundationGuide(page)) {
            main.addEventListener('submit', event => {
                const action = new URL(event.target.action, page);
                if (isFoundationGuide(action)) remember('player-mock', source);
            }, {capture: true});
        }
    }
    if (!isActivity(page) && !isTargetActivity(page)) {
        if (currentSection) attachStyles();
        return;
    }

    const playing = isFoundationPlayer(page);
    const topic = foundations ? (playing ? `player-${currentSection}` : null)
        : (modificationsPractice ? 'formula-modifications' : topicFromUrl(page)) || (!isMenu(page)
            ? topicFromText(main.querySelector('h1, h2')?.textContent || '') : null);
    const explicit = allowedOrigin(page.searchParams.get(key));
    const fromRedirect = isActivity(referrer) || isTargetActivity(referrer)
        ? allowedOrigin(referrer.searchParams.get(key)) : null;
    const direct = referrer?.origin === page.origin ? allowedOrigin(localPath(referrer)) : null;
    const isHerbCategory = /\/single-herb-practice(?:-es)?\.html$/.test(page.pathname)
        && page.searchParams.has('chapter');
    const standaloneFormula = formulaPractice && !page.searchParams.has('from') && !modificationsPractice;
    const fallback = standaloneFormula ? new URL(spanish ? 'formula-navigator-es.html' : 'formula-navigator.html', page)
        : new URL(subdirectory + (isHerbCategory ? board + '?track=quiz&quizsection=herbs'
            : guide + '?area=' + subject.toLowerCase() + '&view=' + (playing ? currentSection : 'library')), page.origin);
    if (spanish && !standaloneFormula) fallback.searchParams.set('lang', 'es');
    const heading = main.querySelector('h1, h2')?.textContent || document.title;
    const isHerbologyQuiz = currentSection || isTargetActivity(page) || (isBoard(page) && card.test(normalize(heading)));
    const guideHome = (isFoundationGuide(page) || isLibrary(page) || studyModule)
        && ['library', null, ''].includes(page.searchParams.get('view'));
    if (guideHome) {
        const targetLanguage = spanish ? 'en' : 'es';
        const languageLabel = spanish ? 'English' : 'Español';
        const guideLanguage = [...main.querySelectorAll('a[href]')].find(link => {
            if (toolbar.contains(link) || !languageControl(link)) return false;
            const target = new URL(link.href, page);
            return target.origin === page.origin && target.pathname === page.pathname
                && target.searchParams.get('area') === page.searchParams.get('area')
                && (target.searchParams.get('lang') === targetLanguage
                    || normalize(link.textContent) === normalize(languageLabel));
        }) || document.createElement('a');
        if (!guideLanguage.hasAttribute('href')) {
            const target = new URL(source);
            target.searchParams.set('lang', targetLanguage);
            guideLanguage.href = target.href;
            guideLanguage.textContent = languageLabel;
        }
        guideLanguage.lang = targetLanguage;
        nav.append(guideLanguage);
    }
    const label = guideHome ? (spanish ? '← Panel principal' : '← Dashboard')
        : (spanish ? '← Volver a la página anterior' : '← Back to previous page');
    const previousPage = foundations
        ? (isFoundationPlayer(referrer) ? fromRedirect : direct || fromRedirect)
        : (formulaPractice || isLibrary(referrer) ? direct || fromRedirect : fromRedirect || direct);
    const origin = guideHome ? new URL(subdirectory + '/my/?level=board', page.origin)
        : explicit || previousPage || remembered(topic) || (isHerbologyQuiz ? fallback : null);
    if (!origin || localPath(origin) === localPath(page)) {
        if (currentSection) attachStyles();
        return;
    }
    remember(topic, origin);

    // Keep the origin when Moodle goes from the launcher to the attempt or review.
    if (!explicit && !guideHome) {
        page.searchParams.set(key, localPath(origin));
        history.replaceState(history.state, '', page);
        if (foundations && localPath(page).length <= 3500) {
            const previousSource = localPath(source);
            source.searchParams.set(key, localPath(origin));
            for (const link of main.querySelectorAll('a[href]')) {
                const destination = new URL(link.href, page);
                if (isFoundation(destination) && destination.searchParams.get(key) === previousSource) {
                    destination.searchParams.set(key, localPath(source));
                    link.href = destination.href;
                }
            }
        }
    }

    const backLabel = /^(back|go back|study guide|back to (?:the )?(?:study guide|library|quiz|quizzes|herbology quiz)|volver|regresar|guia de estudio|(?:volver|regresar) (?:a|al|a la) (?:guia de estudio|biblioteca|cuestionario|cuestionarios))$/;
    const primarySelector = '.quiz-back,[data-herbology-quiz-origin],[data-single-herbs-quiz-return]';
    const previous = [...main.querySelectorAll(primarySelector)];
    if (guideHome) {
        for (const link of main.querySelectorAll('a[href]')) {
            if (isDashboard(new URL(link.href, page)) && !previous.includes(link)) previous.push(link);
        }
    }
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
    if (guideHome) {
        const guideControls = main.querySelector('.foundations-library__nav, .module-library__nav, .subject-study-guide__top-actions');
        if (guideControls && !guideControls.children.length) guideControls.remove();
    }

    const existing = [...main.querySelectorAll('a[href], button, [role="button"]')].filter(control =>
        control !== primary && !foundations && topic && (backLabel.test(normalize(control.textContent))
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
        stylesheet.href = new URL('herbology-quiz-origin.css?v=3', assets).href;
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
        if (link === primary || existing.includes(link) || !languageControl(link)) continue;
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
