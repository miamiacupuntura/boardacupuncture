(function initialize(script, ready = false) {
    const page = new URL(location.href);
    const moodleHerbPages = [
        'single-herbs-study-guide', 'single-herbs-list', 'single-herbs-dui-yao-reference',
        'formulas-study-guide', 'formula-actions', 'formula-chief-herbs-map', 'formula-composition', 'formula-ingredient-hierarchy',
        'formula-list', 'formula-tongue-pulse', 'herb-formula-category-map', 'herbs-category-comparison',
        'common-herbal-combinations', 'safety-library', 'herbology-audio-review', 'study-score', 'smart-study-tools',
    ];
    const practiceLabel = /^(practice|practica|practicar)$/;
    const isHerbMoodleResource = url => url?.origin === page.origin
        && moodleHerbPages.includes(/\/blocks\/myprogress\/([^/]+)\.php$/.exec(url.pathname)?.[1]);
    if (!ready && script.defer && isHerbMoodleResource(page) && document.readyState !== 'complete') {
        document.addEventListener('DOMContentLoaded', () => initialize(script, true), {once: true});
        return;
    }

    const assets = new URL('.', script.src);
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
    if (isFoundationGuide(page) && page.searchParams.get('view') === 'exams' && page.hash === '#classic-clinical-cases') {
        page.searchParams.set('view', 'quiz');
        page.searchParams.delete('exam');
        page.hash = 'foundations-clinical-cases';
        location.replace(page.href);
        return;
    }
    const referrer = document.referrer ? new URL(document.referrer) : null;
    const isDashboard = url => url?.origin === page.origin && /\/my(?:\/index\.php|\/)?$/.test(url.pathname);
    const moduleNames = new Map([
        ['pointlocation', ['Acupuncture', 'Acupuntura']],
        ['biomedicine', ['Biomedicine', 'Biomedicina']],
        ['cleanneedle', ['CNT', 'CNT']],
    ]);
    const moduleGuide = url => url?.origin === page.origin && url.pathname.endsWith(guide)
        && ['library', null, ''].includes(url.searchParams.get('view')) && moduleNames.get(url.searchParams.get('area'));
    const studyModule = moduleGuide(page);
    const pointChapter = url => url?.origin === page.origin
        && /\/study-guide\/(?:channel-pathways|point-contraindications)\/(?:index\.html)?$/.test(url.pathname);
    const moodleCourse = url => url?.origin === page.origin && url.pathname.endsWith('/course/view.php');
    const moodleActivity = url => url?.origin === page.origin
        && /\/mod\/[a-z0-9_]+\/(?:view|attempt|review|summary|player)\.php$/.test(url.pathname);
    const moduleSection = url => {
        const section = /^#module-library-(main|comparison|secondary|practice|quiz|mock|exams|simulation)$/.exec(url.hash)?.[1];
        return section === 'main' ? 'guide' : section === 'secondary' ? 'summary' : section;
    };
    const parseOrigin = raw => {
        if (!raw || raw.length > 4096 || !raw.startsWith('/')) return null;
        try {
            const url = new URL(raw, page.origin);
            if (url.origin !== page.origin) return null;
            url.searchParams.delete('sesskey');
            return url;
        } catch (_) {
            return null;
        }
    };
    const formulaPractice = /\/study-guide\/comparisons\/formula-practice(?:-es)?\.html$/.test(page.pathname);
    const modificationsPractice = formulaPractice && page.searchParams.get('scope') === 'modifications';
    const staticActivity = /\/study-guide\/comparisons\/(?:single-herb-practice|formula-practice|maciocia-formula-practice|dui-yao(?:-practice|-quiz)?(?:-v[0-9]+)?|formula-modifications?(?:-practice|-quiz)?|miscellaneous-practice|(?:herbology-)?clinical-cases(?:-quiz)?)(?:-es)?\.html$/;
    const herbComparison = /\/study-guide\/comparisons\/(?:[^/]+\.html)?$/;
    const herbGuideline = /\/study-guide\/guidelines\/chinese-herbal-medicine(?:-cards)?(?:-es)?\.html$/;
    const isHerbReference = url => url?.origin === page.origin
        && !staticActivity.test(url.pathname)
        && (herbComparison.test(url.pathname) || herbGuideline.test(url.pathname) || isHerbMoodleResource(url));
    const isHerbAudio = url => url?.origin === page.origin
        && url.pathname.endsWith('/blocks/myprogress/herbology-audio-review.php');
    const isBoard = url => url?.origin === page.origin && url.pathname.endsWith(board);
    const isMenu = url => isBoard(url) && url.searchParams.get('track') === 'quiz';
    const isLibrary = url => url?.origin === page.origin && url.pathname.endsWith(guide)
        && url.searchParams.get('area') === 'herbology';
    const dashboardArea = url => {
        if (!isDashboard(url) || url.searchParams.get('level') !== 'board') return null;
        const area = url.searchParams.get('boardarea');
        return area === 'foundations' || area === 'herbology' || moduleNames.has(area) ? area : null;
    };
    const launcherSection = url => {
        const section = url?.searchParams.get('boardsection');
        return ['practice', 'quiz', 'exams', 'mock', 'simulation'].includes(section) ? section : null;
    };
    const examSection = url => {
        const section = launcherSection(url) || (url && moduleSection(url))
            || (isFoundationGuide(url) && url.searchParams.get('view'));
        return ['exams', 'simulation'].includes(section) ? section : null;
    };
    const activityLauncher = [parseOrigin(page.searchParams.get(key)),
        parseOrigin(referrer?.searchParams.get(key)), referrer].find(url =>
        (moduleGuide(url) && (moduleSection(url) || examSection(url))) || (dashboardArea(url) && launcherSection(url))
        || pointChapter(url) || isFoundationGuide(url) || isBoard(url) || isLibrary(url));
    const launcherArea = dashboardArea(activityLauncher);
    const boardCourse = moodleCourse(page) && (moduleGuide(activityLauncher) || launcherArea || isFoundationGuide(activityLauncher))
        && examSection(activityLauncher);
    const launchedMoodle = boardCourse || (moodleActivity(page) && Boolean(activityLauncher));
    const isPointChapter = pointChapter(page);
    if (moodleActivity(page) && !launchedMoodle) return;
    const foundations = isFoundation(page) || (launchedMoodle && (isFoundationGuide(activityLauncher) || launcherArea === 'foundations'));
    const moduleArea = studyModule ? page.searchParams.get('area') : isPointChapter || (launchedMoodle && pointChapter(activityLauncher))
        ? 'pointlocation'
        : launchedMoodle && moduleGuide(activityLauncher) ? activityLauncher.searchParams.get('area')
        : launchedMoodle && moduleNames.has(launcherArea) ? launcherArea : null;
    const isActivity = url => url?.origin === page.origin
        && (isFoundation(url) || isLibrary(url) || moduleGuide(url) || isBoard(url) || staticActivity.test(url.pathname)
            || isHerbReference(url) || isHerbAudio(url)
            || moodleActivity(url) || pointChapter(url) || (url === page && boardCourse));
    const localPath = url => url.pathname + url.search + url.hash;
    const tracks = new Map([
        ['herbs', 'practice'], ['formulas', 'practice'], ['domains', 'practice'],
        ['quiz', 'quiz'], ['formula_modifications', 'quiz'], ['clinical_cases', 'quiz'], ['clinicalcases', 'quiz'],
        ['mock', 'mock'], ['exams', 'exams'], ['simulation', 'simulation'],
    ]);
    const foundationViews = new Map([
        ['practice', 'practice'], ['flashcards', 'practice'], ['quiz', 'quiz'], ['matching', 'quiz'],
        ['response', 'quiz'], ['patterns', 'quiz'], ['pathology', 'quiz'], ['mock', 'mock'],
        ['exams', 'exams'], ['simulation', 'simulation'],
        ['secondary', 'summary'], ['zangfutips', 'comparison'], ['comparison', 'comparison'],
    ]);
    const sectionFor = url => {
        if (url === page && launchedMoodle) {
            const section = examSection(activityLauncher) || moduleSection(activityLauncher)
                || (launcherArea && launcherSection(activityLauncher)) || sectionFor(activityLauncher);
            return section || 'quiz';
        }
        if (pointChapter(url)) {
            return ({'#pathway-flashcards': 'practice', '#flashcards': 'practice',
                '#quick-check': 'quiz', '#board-level-exam': 'mock', '#objective-11': 'comparison'})[url.hash] || 'guide';
        }
        if (isFoundationGuide(url)) return foundationViews.get(url.searchParams.get('view')) || 'guide';
        if (isFoundationPlayer(url)) {
            if (url.searchParams.has('mock')) return 'mock';
            if (url.searchParams.has('case')) return 'quiz';
            return url.searchParams.get('simulation') === '1' ? 'simulation' : 'exams';
        }
        if (isFoundation(url)) {
            if (/\/zang-fu-cam-fcm-comparison(?:-es)?\.html$/.test(url.pathname)) return 'comparison';
            return /(?:flashcards|case-histories)(?:-es)?\.html$/.test(url.pathname) ? 'practice' : 'guide';
        }
        if (isLibrary(url) || moduleGuide(url)) return 'guide';
        if (isBoard(url)) {
            const track = (url.searchParams.get('track') || '').toLowerCase().replace(/-/g, '_');
            return tracks.get(track) || (/quiz|dui_?yao|formula_modifications|clinical_?cases/.test(track) ? 'quiz' : null);
        }
        if (url?.origin === page.origin && staticActivity.test(url.pathname)) {
            const launcher = url === page && activityLauncher;
            return launcher && sectionFor(launcher) === 'practice' ? 'practice' : 'quiz';
        }
        if (isHerbReference(url) || isHerbAudio(url)) {
            if (/\/herb-comparison-bank(?:-es)?\.html$/.test(url.pathname)) {
                return url.searchParams.get('mode') === 'flashcards' ? 'practice' : 'quiz';
            }
            if ((/\/comparisons\//.test(url.pathname) && !/\/formula-navigator/.test(url.pathname)) || /\/herbs-category-comparison\.php$/.test(url.pathname)) {
                return 'comparison';
            }
            if (herbGuideline.test(url.pathname) || /\/(?:single-herbs|formula)-list\.php$/.test(url.pathname)) {
                return 'summary';
            }
            return 'guide';
        }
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
        const url = parseOrigin(raw);
        if (!url) return null;
        if (moduleArea && moduleGuide(url) && url.searchParams.get('area') === moduleArea) return url;
        if (moduleArea === 'pointlocation' && pointChapter(url) && localPath(url) !== localPath(page)) return url;
        const modificationsLauncher = modificationsPractice && isBoard(url)
            && /^formula[ _-]?modifications$/.test(url.searchParams.get('track') || '');
        const formulaGuide = formulaPractice && url.origin === page.origin
            && /\/study-guide\/comparisons\/formula-navigator(?:-es)?\.html$/.test(url.pathname);
        const dashboard = isDashboard(url);
        if (foundations ? !isFoundation(url) && !dashboard
            : isFoundation(url) || moduleGuide(url) || (!sectionFor(url) && !dashboard && !modificationsLauncher && !formulaGuide)) return null;
        url.searchParams.delete('sesskey');
        return url;
    };
    const displayLanguage = (isHerbMoodleResource(page) && page.searchParams.get('ui'))
        || page.searchParams.get('lang') || document.documentElement.lang;
    const spanish = displayLanguage.toLowerCase().startsWith('es');
    const main = document.querySelector('main,[role="main"],#region-main');
    if (!main) return;

    const source = new URL(page);
    source.searchParams.delete('sesskey');
    if (localPath(source).length > 3500) source.searchParams.delete(key);
    const currentSection = sectionFor(page);
    const flashcardIndex = main.querySelector('[data-foundations-flashcards]');
    const studyIndex = flashcardIndex || main.querySelector('[data-foundations-lectures], [data-foundations-summaries]');
    const classicIndex = main.querySelector('[data-foundations-classic-exams]');
    const clinicalQuiz = main.querySelector('.foundations-quiz__clinical');
    const pageView = page.searchParams.get('view');
    const comparisonIndex = isFoundationGuide(page) && pageView === 'comparison';
    const guideHome = (isFoundationGuide(page) || isLibrary(page) || studyModule)
        && ['library', null, ''].includes(page.searchParams.get('view'));
    const subdirectory = assets.pathname.split('/study-guide/comparisons/')[0];
    const toolbar = document.createElement('div');
    toolbar.className = 'herbology-navigation';
    const nav = document.createElement('nav');
    nav.className = 'herbology-navigation__links';
    const subject = moduleArea ? moduleNames.get(moduleArea)[spanish ? 1 : 0] : foundations ? 'Foundations' : 'Herbology';
    nav.setAttribute('aria-label', spanish ? `Navegación de ${subject}` : `${subject} navigation`);
    const sections = [
        ['guide', 'Lecture', 'Lección'],
        ['comparison', 'Comparison', 'Comparación'],
        ['summary', 'Summary', 'Resumen'],
        ['practice', 'Flash Card', 'Flash Card', 'practice', 'herbs'],
        ['quiz', 'Quiz', 'Cuestionarios', 'quiz', 'quiz'],
        ['exams', 'Classic Exam', 'Examen clásico', 'exams', 'exams'],
        ['mock', 'Mock Exam', 'Simulacros', 'mock', 'mock'],
        ['simulation', 'Simulation Exam', 'Examen de simulación', 'simulation', 'simulation'],
    ];
    const readingSections = new Map([
        ['guide', ['board-lecture', 'main']],
        ['comparison', ['board-comparison', 'comparison']],
        ['summary', ['board-summary', 'secondary']],
    ]);
    const foundationReadingViews = {guide: 'introduction', comparison: 'comparison', summary: 'secondary'};
    const readingHash = id => {
        const [anchor, modulePanel] = readingSections.get(id);
        return moduleArea ? `#module-library-${modulePanel}` : `#${anchor}`;
    };
    const area = moduleArea || (foundations ? 'foundations' : 'herbology');
    const moduleTitle = moduleArea ? moduleNames.get(moduleArea)[0] : foundations ? 'Foundation' : 'Herbology';
    const moduleDashboardUrl = new URL(subdirectory + guide, page.origin);
    moduleDashboardUrl.searchParams.set('area', area);
    if (spanish) moduleDashboardUrl.searchParams.set('lang', 'es');
    const moduleDashboard = document.createElement('a');
    moduleDashboard.href = moduleDashboardUrl.href;
    moduleDashboard.textContent = `Dash Board ${moduleTitle}`;

    const guideUrl = guideHome ? new URL(source) : new URL(moduleDashboardUrl);
    guideUrl.searchParams.set('area', area);
    guideUrl.searchParams.set('view', 'library');
    if (spanish) guideUrl.searchParams.set('lang', 'es');
    const sectionTargets = new Map();
    const sectionLinks = new Map();
    const activityLinks = new Map();
    let availabilityMessage;
    let moduleSections = null;
    if (moduleArea) {
        const storageKey = `board-guide-sections:${moduleArea}`;
        if (studyModule) {
            moduleSections = [...main.querySelectorAll('[data-section]:has(a[href])')].map(panel => panel.dataset.section);
        }
        try {
            if (studyModule) sessionStorage.setItem(storageKey, moduleSections.join(','));
            else moduleSections = sessionStorage.getItem(storageKey)?.split(',') || null;
        } catch (_) {
            // The guide links work without browser storage.
        }
    }
    if (currentSection) {
        nav.append(moduleDashboard);
        for (const control of main.querySelectorAll('a[href], button, [role="tab"]')) {
            if (!practiceLabel.test(normalize(control.textContent))) continue;
            control.textContent = 'Flash Card';
            if (practiceLabel.test(normalize(control.getAttribute('aria-label') || ''))) {
                control.setAttribute('aria-label', 'Flash Card');
            }
        }
        for (const [id, en, es, foundationView, herbologyTrack] of sections) {
            const link = document.createElement('a');
            link.textContent = spanish ? es : en;
            sectionLinks.set(id, link);
            if (readingSections.has(id)) {
                const target = new URL(guideUrl);
                target.hash = readingHash(id);
                if (foundations) {
                    const view = foundationReadingViews[id];
                    const currentIndex = view === pageView && (studyIndex || comparisonIndex);
                    target.searchParams.set('view', view);
                    target.hash = '';
                    if (!currentIndex) target.searchParams.set(key, localPath(source));
                    link.href = currentIndex ? source.href : target.href;
                    if (guideHome) sectionTargets.set(readingHash(id), link);
                    else if (id === currentSection) link.setAttribute('aria-current', 'location');
                } else if (guideHome) {
                    sectionTargets.set(target.hash, link);
                    if (studyModule) sectionTargets.set(`#${readingSections.get(id)[0]}`, link);
                    link.href = target.hash;
                } else {
                    link.href = target.href;
                    if (id === currentSection) link.setAttribute('aria-current', 'location');
                }
                nav.append(link);
                continue;
            }
            if (moduleArea) {
                const panel = main.querySelector(`[data-section="${id}"]`);
                const anchor = panel?.querySelector('[id^="module-library-"]')?.id;
                if ((studyModule || id !== currentSection) && moduleSections && !moduleSections.includes(id)) {
                    const unavailable = document.createElement('span');
                    unavailable.setAttribute('role', 'link');
                    unavailable.setAttribute('aria-disabled', 'true');
                    unavailable.textContent = link.textContent;
                    sectionLinks.set(id, unavailable);
                    if (studyModule) sectionTargets.set(`#module-library-${id}`, unavailable);
                    nav.append(unavailable);
                    continue;
                }
                const course = panel?.querySelector('a[href*="/course/view.php"]');
                const examLink = studyModule && ['exams', 'simulation'].includes(id) && course
                    ? new URL(course.href) : null;
                if (examLink && moodleCourse(examLink)) {
                    if (spanish) examLink.searchParams.set('lang', 'es');
                    link.href = examLink.href;
                    activityLinks.set(link, id);
                    nav.append(link);
                    continue;
                }
                const url = studyModule ? new URL(page) : new URL(subdirectory + guide, page.origin);
                if (!studyModule) {
                    url.searchParams.set('area', moduleArea);
                    url.searchParams.set('view', 'library');
                    if (spanish) url.searchParams.set('lang', 'es');
                    if (id === currentSection) link.setAttribute('aria-current', 'location');
                }
                url.searchParams.delete('sesskey');
                url.hash = anchor || `module-library-${id}`;
                link.href = url.href;
                sectionTargets.set(url.hash, link);
                nav.append(link);
                continue;
            }
            const studyGuide = foundations;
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
            } else {
                url.searchParams.set(key, localPath(source));
                if (guideHome) activityLinks.set(link, null);
            }
            link.href = (flashcardIndex && id === 'practice') || (classicIndex && id === 'exams') ? source.href : url.href;
            nav.append(link);
        }
        toolbar.append(nav);
        main.prepend(toolbar);
    }

    if (studyModule || isPointChapter || boardCourse) {
        for (const link of main.querySelectorAll('a[href]')) {
            const destination = new URL(link.href, page);
            const section = link.closest('[data-section]')?.dataset.section || currentSection;
            const examCourse = studyModule && moodleCourse(destination) && ['exams', 'simulation'].includes(section);
            if (!moodleActivity(destination) && !pointChapter(destination) && !examCourse) continue;
            if (!section) continue;
            const launcher = new URL(boardCourse ? activityLauncher : source);
            if (studyModule) {
                const reading = section === 'main' ? 'guide' : section === 'secondary' ? 'summary' : section;
                launcher.hash = readingSections.has(reading) ? readingHash(reading) : `module-library-${section}`;
            }
            destination.searchParams.set(key, localPath(launcher));
            if (spanish && !destination.searchParams.has('lang')) destination.searchParams.set('lang', 'es');
            link.href = destination.href;
        }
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
    if (isLibrary(page) || isBoard(page)) {
        for (const control of main.querySelectorAll('a[href], button, [role="button"]')) {
            if (toolbar.contains(control)) continue;
            let destination = control.matches('a[href]') ? new URL(control.href, page) : null;
            const title = normalize(control.textContent);
            if (isMenu(page) && !page.searchParams.has('quizsection') && isMenu(destination)) {
                const quizSection = destination.searchParams.get('quizsection');
                const quizPages = {herbs: 'single-herb-practice', formulas: 'formula-practice'};
                if (Object.hasOwn(quizPages, quizSection)) {
                    const suffix = spanish ? '-es' : '';
                    destination = new URL(subdirectory + `/study-guide/comparisons/${quizPages[quizSection]}${suffix}.html`, page.origin);
                    if (quizSection === 'formulas') destination.searchParams.set('from', 'library');
                }
            }
            const topic = topicFromUrl(destination) || topicFromText(title);
            if (!card.test(title) && !isTargetActivity(destination)
                    && !(isBoard(page) && (moodleActivity(destination)
                        || (destination?.origin === page.origin && staticActivity.test(destination.pathname))))) continue;
            if (topic) control.addEventListener('click', () => remember(topic, source), {capture: true});
            if (!destination || (!isActivity(destination) && !isTargetActivity(destination))
                    || localPath(destination) === localPath(page)) continue;
            destination.searchParams.set(key, localPath(source));
            control.href = destination.href;
        }
    }
    const languageControl = link => link.matches('[data-practice-language],[data-misc-language],[hreflang]')
        || /^(english|espanol)$/.test(normalize(link.textContent));

    if (foundations && !boardCourse) {
        for (const link of main.querySelectorAll('a[href]')) {
            if (toolbar.contains(link) || languageControl(link) || link.textContent.trim().startsWith('←')) continue;
            const destination = new URL(link.href, page);
            const classicCourse = classicIndex?.contains(link) && link.hasAttribute('data-foundations-classic-course')
                && moodleCourse(destination);
            if ((!isFoundation(destination) && !moodleActivity(destination) && !classicCourse) ||
                    (destination.pathname === page.pathname && destination.search === page.search)) continue;
            if (classicIndex?.contains(link) && link.matches('.foundations-exams__exam-details')) {
                const originalLauncher = parseOrigin(source.searchParams.get(key)) || referrer;
                if (originalLauncher && (isFoundationGuide(originalLauncher) || isDashboard(originalLauncher))) {
                    destination.searchParams.set(key, localPath(originalLauncher));
                }
                link.href = destination.href;
                continue;
            }
            const launcher = new URL(source);
            const topic = (studyIndex?.contains(link) || classicIndex?.contains(link)) && link.closest('section[aria-labelledby]');
            if (clinicalQuiz?.contains(link)) launcher.hash = clinicalQuiz.id;
            else if (topic) launcher.hash = topic.getAttribute('aria-labelledby');
            destination.searchParams.set(key, localPath(launcher));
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
    const referenceHeader = isHerbReference(page) ? document.querySelector('.comparison-topbar, .guide-topbar, .guideline-topbar') : null;
    const resourceLinks = isHerbReference(page) ? [...main.querySelectorAll('a[href]'),
        ...(referenceHeader?.querySelectorAll('a[href]') || [])] : [];
    const audioReturn = resourceLinks.find(link => isHerbAudio(new URL(link.href, page))
        && (link.id === 'herbology-audio-reference-return'
            || /^(?:back to audio|volver al audio|regresar al audio|volver al repaso en audio)$/.test(normalize(link.textContent))));
    const listLink = /\/(?:single-herbs|formulas)-study-guide\.php$/.test(page.pathname) && resourceLinks.find(link =>
        /^(?:single herbs list|formula list|lista de hierbas individuales|lista de formulas)$/.test(normalize(link.textContent))
        && new URL(link.href, page).origin === page.origin);
    const referenceBack = audioReturn || [...(referenceHeader?.querySelectorAll('a[href]') || [])].find(link => {
        if (languageControl(link) || !/^(?:←|‹|«)/.test(link.textContent.trim())) return false;
        const target = new URL(link.href, page);
        return isHerbReference(target) || isHerbAudio(target) || isLibrary(target) || isBoard(target);
    });
    const activityBackLink = staticActivity.test(page.pathname)
        ? document.querySelector('.comparison-topbar a[data-history-back][href]') : null;
    const fallbackLink = referenceBack || activityBackLink;
    const activityBackTarget = fallbackLink ? new URL(fallbackLink.href, page) : null;
    const fallback = activityBackTarget?.origin === page.origin ? activityBackTarget
        : standaloneFormula ? new URL(spanish ? 'formula-navigator-es.html' : 'formula-navigator.html', page)
        : new URL(subdirectory + (isHerbCategory ? board + '?track=quiz&quizsection=herbs'
            : guide + '?area=' + subject.toLowerCase() + '&view=' + (playing ? currentSection : 'library')), page.origin);
    if (spanish && !standaloneFormula) fallback.searchParams.set('lang', 'es');
    const heading = main.querySelector('h1, h2')?.textContent || document.title;
    const isHerbologyQuiz = currentSection || isTargetActivity(page) || (isBoard(page) && card.test(normalize(heading)));
    if (guideHome) {
        const titleBar = document.createElement('h2');
        titleBar.className = 'board-dashboard-title-bar';
        titleBar.textContent = `${moduleTitle} Dash Board`;
        let libraryTitle = null;
        if (foundations) {
            libraryTitle = main.querySelector('#foundations-library-title');
        } else if (studyModule) {
            libraryTitle = main.querySelector('#module-library-title');
        } else if (isLibrary(page)) {
            const herbologyTitle = /^(?:(?:chinese )?herbology(?: study guide| dash ?board| comprehensive review)?|(?:guia de estudio de )?herbologia(?: china)?)$/;
            libraryTitle = [...main.querySelectorAll('h1, h2, h3')].find(candidate =>
                herbologyTitle.test(normalize(candidate.textContent)));
        }
        toolbar.before(titleBar);
        if (libraryTitle) {
            const id = libraryTitle.id;
            libraryTitle.remove();
            if (id) titleBar.id = id;
        }
        const sectionLabels = [
            [/^(?:lecture|leccion|main study guide|guia principal|guia principal de estudio|guia de estudio principal)$/, 'Lecture', 'Lección'],
            [/^(?:comparisons?|comparacion(?:es)?)$/, 'Comparison', 'Comparación'],
            [/^(?:summary|resumen|secondary study guide|guia de estudio complementaria|guia secundaria de estudio)$/, 'Summary', 'Resumen'],
            [/^(?:exams|examenes)$/, 'Classic Exam', 'Examen clásico'],
            [/^(?:simulation|simulacion|simulaciones)$/, 'Simulation Exam', 'Examen de simulación'],
        ];
        const shortcutTargets = new Map();
        if (isLibrary(page)) {
            const herbologyLabels = [...sectionLabels,
                [/^(?:herbology practice|practica de herbologia)$/, 'Flash Card', 'Flash Card']];
            const textNodes = document.createTreeWalker(main, NodeFilter.SHOW_TEXT);
            while (textNodes.nextNode()) {
                const node = textNodes.currentNode;
                const label = herbologyLabels.find(([match]) => match.test(normalize(node.data)));
                if (!label || node.parentElement.closest('script, style, select, textarea, .herbology-navigation')) continue;
                const control = node.parentElement.closest('a, button, [role="button"]');
                if (control) {
                    if (!control.matches('a[href]')) continue;
                    const destination = new URL(control.href, page);
                    if (!isHerbAudio(destination) && !isBoard(destination)) continue;
                } else if (!shortcutTargets.has(label[1])) {
                    shortcutTargets.set(label[1], node.parentElement.closest('h2, h3, h4, [role="heading"]') || node.parentElement);
                }
                node.data = node.data.replace(node.data.trim(), label[spanish ? 2 : 1]);
            }
        } else {
            const headings = [...main.querySelectorAll('h2, h3, h4')];
            for (const [match, english, translated] of sectionLabels) {
                const heading = headings.find(candidate => match.test(normalize(candidate.textContent)));
                if (heading) {
                    const label = heading.querySelector('a') || heading;
                    label.textContent = spanish ? translated : english;
                    shortcutTargets.set(english, heading);
                }
            }
        }
        const herbResources = {
            comparison: `/study-guide/comparisons/index${spanish ? '-es' : ''}.html`,
            summary: `/study-guide/guidelines/chinese-herbal-medicine${spanish ? '-es' : ''}.html`,
        };
        for (const [id, en] of sections.slice(0, readingSections.size)) {
            const hash = readingHash(id);
            const heading = shortcutTargets.get(en);
            if (!heading && isLibrary(page)) {
                if (id === 'guide') {
                    const chapters = main.querySelector('#study-guide-chapters');
                    if (chapters) {
                        const tab = sectionLinks.get('guide');
                        tab.href = `#${chapters.id}`;
                        sectionTargets.set(tab.hash, tab);
                        if (page.hash === hash) requestAnimationFrame(() => chapters.scrollIntoView());
                    }
                } else {
                    const tab = sectionTargets.get(hash);
                    tab.href = subdirectory + herbResources[id];
                    sectionTargets.delete(hash);
                    if (page.hash === hash) {
                        location.replace(tab.href);
                        return;
                    }
                }
                continue;
            }
            if (!heading || studyModule) continue;
            const target = heading.closest('.foundations-library__group') || heading;
            if (!target.id) target.id = hash.slice(1);
            if (target.id !== hash.slice(1)) {
                const tab = sectionTargets.get(hash);
                if (!foundations) tab.href = `#${target.id}`;
                sectionTargets.set(`#${target.id}`, tab);
            }
            if (page.hash !== hash) continue;
            if (!heading.hasAttribute('tabindex')) heading.tabIndex = -1;
            requestAnimationFrame(() => {
                heading.focus({preventScroll: true});
                heading.scrollIntoView();
            });
        }
    }
    const chapterHeader = foundationArticle.test(page.pathname) ? document.querySelector('.guide-topbar') : null;
    const chapterGuideLink = chapterHeader?.querySelector('a.guide-brand[href]');
    const chapterGuide = chapterGuideLink ? new URL(chapterGuideLink.href, page) : null;
    if (isFoundationGuide(chapterGuide) && chapterGuide.searchParams.get('view') === 'secondary') {
        const section = chapterGuide.searchParams.get('section');
        if (section) {
            chapterGuide.searchParams.delete('section');
            chapterGuide.hash = section;
        }
    }
    const legacyNavSelector = '.foundations-library__nav, .foundations-quiz__actions, .foundations-mock__nav, '
        + '.foundations-exams__nav, .foundations-audio__nav, .module-library__nav, .subject-study-guide__top-actions, '
        + '.misc-practice__actions, .single-herbs-guide__actions';
    const legacyNavs = [...main.querySelectorAll(legacyNavSelector)];
    if (currentSection) {
        const targetLanguage = spanish ? 'en' : 'es';
        const languageLabel = spanish ? 'English' : 'Español';
        const nativeLanguage = isPointChapter ? document.querySelector('#language-toggle')
            : [...main.querySelectorAll('a[href]'),
                ...document.querySelectorAll('.guide-topbar a[href], .comparison-topbar a[href], .guideline-topbar a[href]')].find(link => {
            if (toolbar.contains(link) || !languageControl(link)) return false;
            const target = new URL(link.href, page);
            if (target.origin !== page.origin) return false;
            if (target.pathname === page.pathname && target.searchParams.get('area') === page.searchParams.get('area')) {
                return target.searchParams.get('lang') === targetLanguage
                    || normalize(link.textContent) === normalize(languageLabel);
            }
            return (staticActivity.test(page.pathname) || foundationArticle.test(page.pathname) || isHerbReference(page))
                && target.pathname.replace(/-es\.html$/, '.html') === page.pathname.replace(/-es\.html$/, '.html');
        });
        const staticReference = isHerbReference(page) && !isHerbMoodleResource(page);
        const alternatePage = staticReference ? script.dataset.herbologyAlternate : null;
        const unavailable = staticReference && !nativeLanguage && !alternatePage;
        const guideLanguage = nativeLanguage || document.createElement(unavailable ? 'span' : 'a');
        if (!nativeLanguage) {
            guideLanguage.textContent = languageLabel;
            if (unavailable) {
                guideLanguage.setAttribute('aria-disabled', 'true');
            } else {
                const target = new URL(alternatePage || source, page);
                target.search = source.search;
                target.hash = source.hash;
                target.searchParams.set(isHerbMoodleResource(page) && source.searchParams.has('ui') ? 'ui' : 'lang', targetLanguage);
                guideLanguage.href = target.href;
            }
        }
        guideLanguage.lang = targetLanguage;
        if (isPointChapter) guideLanguage.classList.remove('language-toggle');
        guideLanguage.classList.add('board-navigation-language');
        if ((classicIndex || clinicalQuiz) && guideLanguage.matches('a[href]')) {
            const launcher = parseOrigin(source.searchParams.get(key));
            if (launcher) {
                const alternate = new URL(guideLanguage.href);
                alternate.searchParams.set(key, localPath(launcher));
                guideLanguage.href = alternate.href;
            }
        }
        if ((studyIndex || comparisonIndex || classicIndex || clinicalQuiz) && guideLanguage.matches('a[href]')) {
            const syncLanguageSection = () => { guideLanguage.hash = location.hash; };
            syncLanguageSection();
            window.addEventListener('hashchange', syncLanguageSection);
        }
        nav.append(guideLanguage);
        if (guideHome) {
            const highlight = () => {
                const tab = sectionTargets.get(location.hash);
                const active = tab || moduleDashboard;
                if (studyModule && tab?.matches('a[href]') && tab.hash !== location.hash) {
                    history.replaceState(history.state, '', tab.hash);
                    document.getElementById(tab.hash.slice(1))?.scrollIntoView();
                }
                const launcher = new URL(source);
                launcher.hash = location.hash;
                for (const [activity, section] of activityLinks) {
                    const origin = new URL(launcher);
                    if (section) origin.searchParams.set('boardsection', section);
                    const target = new URL(activity.href);
                    target.searchParams.set(key, localPath(origin));
                    activity.href = target.href;
                }
                nav.querySelector('[aria-current="location"]')?.removeAttribute('aria-current');
                active.setAttribute('aria-current', 'location');
                availabilityMessage?.remove();
                if (active.matches('[aria-disabled="true"]')) {
                    availabilityMessage = document.createElement('p');
                    availabilityMessage.setAttribute('role', 'status');
                    availabilityMessage.textContent = spanish
                        ? `No hay actividades de ${active.textContent} disponibles para este módulo.`
                        : `No ${active.textContent} activities are available for this module.`;
                    toolbar.after(availabilityMessage);
                }
                if (guideLanguage.matches('a')) {
                    const alternate = new URL(guideLanguage.href);
                    alternate.hash = location.hash;
                    guideLanguage.href = alternate.href;
                }
            };
            highlight();
            window.addEventListener('hashchange', highlight);
        }
    }
    const label = guideHome ? (spanish ? '← Panel principal' : '← Main Dash Board')
        : (spanish ? '← Volver a la página anterior' : '← Back to previous page');
    const previousPage = isHerbReference(page) && isHerbAudio(direct) && isHerbAudio(activityBackTarget)
        ? new URL(activityBackTarget.hash, direct)
        : foundations
        ? (isFoundationPlayer(referrer) ? fromRedirect : direct || fromRedirect)
        : (formulaPractice || isLibrary(referrer) || isHerbReference(page) ? direct || fromRedirect : fromRedirect || direct);
    const moduleFallback = moduleArea && new URL(subdirectory + guide, page.origin);
    if (moduleFallback) {
        moduleFallback.search = new URLSearchParams({area: moduleArea, view: 'library', lang: spanish ? 'es' : 'en'});
        moduleFallback.hash = readingSections.has(currentSection) ? readingHash(currentSection) : `module-library-${currentSection}`;
    }
    const dashboard = new URL(subdirectory + '/my/?level=board', page.origin);
    dashboard.hash = `board-level-${guideUrl.searchParams.get('area')}`;
    const origin = guideHome ? (isDashboard(explicit) ? explicit : dashboard)
        : explicit || (launchedMoodle && allowedOrigin(localPath(activityLauncher)))
            || previousPage || remembered(topic) || moduleFallback
            || (isFoundationGuide(chapterGuide) ? chapterGuide : null) || (isHerbologyQuiz ? fallback : null);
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
    const backDestination = new URL(origin);
    backDestination.searchParams.delete('boardarea');
    backDestination.searchParams.delete('boardsection');
    primary.href = backDestination.href;
    primary.textContent = label;
    primary.dataset.herbologyQuizOrigin = '';
    if (currentSection) toolbar.prepend(primary);
    else main.prepend(primary);
    if (isPointChapter) {
        toolbar.classList.add('board-navigation-sticky');
        window.addEventListener('hashchange', () => {
            const activeSection = sectionFor(new URL(location.href));
            const activeLink = sectionLinks.get(activeSection);
            nav.querySelector('[aria-current="location"]')?.removeAttribute('aria-current');
            activeLink?.setAttribute('aria-current', 'location');
        });
        const updateChapterLanguage = es => {
            nav.setAttribute('aria-label', es ? 'Navegación de Acupuntura' : 'Acupuncture navigation');
            moduleDashboardUrl.searchParams.set('lang', es ? 'es' : 'en');
            moduleDashboard.href = moduleDashboardUrl.href;
            sections.forEach(([id, en, translated]) => {
                const link = sectionLinks.get(id);
                link.textContent = es ? translated : en;
                if (!link.matches('a[href]')) return;
                const target = new URL(link.href);
                target.searchParams.set('lang', es ? 'es' : 'en');
                link.href = target.href;
            });
            primary.textContent = es ? '← Volver a la página anterior' : '← Back to previous page';
            nav.querySelector('#language-toggle')?.setAttribute('lang', es ? 'en' : 'es');
        };
        document.addEventListener('chapterlanguagechange', event => updateChapterLanguage(event.detail.language === 'es'));
    }
    if (currentSection) {
        if (isFoundationGuide(chapterGuide)) {
            chapterGuideLink.remove();
        }
        const navigationTarget = href => {
            const target = new URL(href, page);
            target.searchParams.delete(key);
            target.searchParams.delete('lang');
            if (target.pathname.endsWith(guide) && target.searchParams.get('view') === 'library') {
                target.searchParams.delete('view');
            }
            target.searchParams.sort();
            return target.href;
        };
        const toolbarTargets = new Set([...toolbar.querySelectorAll('a[href]')].map(link => navigationTarget(link.href)));
        if (isFoundationPlayer(page)) {
            legacyNavs.push(...main.querySelectorAll('nav.d-flex.justify-content-between'));
        }
        const oldLinks = [...legacyNavs.flatMap(container => [...container.querySelectorAll('a[href]')]),
            ...document.querySelectorAll('.comparison-topbar a[href]:not(.comparison-brand), .guideline-topbar a[href]'),
            ...(referenceHeader?.querySelectorAll('a[href]') || [])];
        if (audioReturn) oldLinks.push(audioReturn);
        if (isHerbMoodleResource(page)) {
            for (const link of resourceLinks) {
                const target = new URL(link.href, page);
                if (isLibrary(target) && /^(?:main study guide|guia principal de estudio|guia de estudio principal|chinese herbology|herbologia china)$/
                        .test(normalize(link.textContent))) oldLinks.push(link);
            }
        }
        for (const link of main.querySelectorAll('a[href]')) {
            const destination = new URL(link.href, page);
            if ((isFoundationGuide(destination) || isLibrary(destination) || moduleGuide(destination))
                    && (backLabel.test(normalize(link.textContent)) || link.matches('.hero-back, .back-button'))) {
                oldLinks.push(link);
            }
        }
        for (const link of oldLinks) {
            if (toolbar.contains(link)) continue;
            const target = new URL(link.href, page);
            if (toolbarTargets.has(navigationTarget(target.href)) || isDashboard(target) || link === activityBackLink) link.remove();
        }
        if (audioReturn?.isConnected) toolbar.append(audioReturn);
        if (listLink?.isConnected) toolbar.append(listLink);
        if (referenceHeader && !referenceHeader.textContent.trim() && !referenceHeader.querySelector('a, button')) {
            referenceHeader.remove();
        }
        for (const container of legacyNavs) {
            if (!container.children.length) container.remove();
        }
        if (chapterHeader && !chapterHeader.textContent.trim() && !chapterHeader.querySelector('a, button')) {
            chapterHeader.remove();
        }
    }

    const existing = [...main.querySelectorAll('a[href], button, [role="button"]')].filter(control =>
        !toolbar.contains(control) && control !== primary && !foundations && topic && (backLabel.test(normalize(control.textContent))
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
            location.assign(backDestination);
        }, {capture: true});
    }
    function attachStyles() {
        const stylesheet = document.createElement('link');
        stylesheet.rel = 'stylesheet';
        stylesheet.href = new URL('herbology-quiz-origin.css?v=6', assets).href;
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
        const inToolbar = link.classList.contains('board-navigation-language');
        const preserveReturn = () => {
            const destination = inToolbar && link.getAttribute('href') !== '#'
                ? new URL(link.href, page) : destinationFromLink(link);
            if (!destination) return;
            if (inToolbar && isHerbMoodleResource(page) && destination.pathname === page.pathname) {
                for (const parameter of ['focus', 'chapter', 'section', 'category', 'herb', 'from', 'q']) {
                    if (source.searchParams.has(parameter) && !destination.searchParams.has(parameter)) {
                        destination.searchParams.set(parameter, source.searchParams.get(parameter));
                    }
                }
            }
            if (modificationsPractice) {
                destination.searchParams.set('scope', 'modifications');
            }
            destination.searchParams.set(key, localPath(origin));
            if (link.href !== destination.href) link.href = destination.href;
        };
        preserveReturn();
        if (inToolbar && isHerbReference(page)) {
            new MutationObserver(preserveReturn).observe(link, {attributes: true, attributeFilter: ['href']});
        }
    }
})(document.currentScript);
