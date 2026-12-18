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
    if (!main) {
        return;
    }
    if (isSelector(page)) {
        const normalize = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9]+/g, ' ').trim();
        const chapters = [
            [1, "The theory and concepts of Chinese herbal medicine", "Teoría y conceptos de la medicina herbal china"],
            [2, "Herbs that release the Exterior", "Hierbas que liberan el Exterior"],
            [3, "Herbs that clear Heat", "Hierbas que eliminan el Calor"],
            [4, "Herbs that drain downwards", "Hierbas que drenan hacia abajo"],
            [5, "Herbs that expel Wind-Dampness", "Hierbas que expulsan Viento-Humedad"],
            [6, "Herbs that transform Dampness", "Hierbas que transforman la Humedad"],
            [7, "Aromatic substances for transforming Dampness, external application, and opening the orifices", "Sustancias aromáticas que transforman Humedad, uso externo y apertura de orificios"],
            [8, "Herbs that transform Phlegm", "Hierbas que transforman la Flema"],
            [9, "Herbs that relieve food stagnation, expel parasites, and induce vomiting", "Hierbas que alivian estancamiento de alimentos, expulsan parásitos e inducen vómito"],
            [10, "Herbs that regulate the Qi", "Hierbas que regulan el Qi"],
            [11, "Herbs that regulate the Blood", "Hierbas que regulan la Sangre"],
            [12, "Herbs that stop bleeding", "Hierbas que detienen el sangrado"],
            [13, "Herbs that warm the Interior and expel Cold", "Hierbas que calientan el Interior y expulsan Frío"],
            [14, "Herbs that tonify", "Hierbas que tonifican"],
            [15, "Herbs that stabilize and bind", "Hierbas que estabilizan y contienen"],
            [16, "Substances that calm the Mind", "Sustancias que calman la Mente"],
            [17, "Herbs that subdue Liver-Yang and extinguish Liver-Wind", "Hierbas que someten Yang de Hígado y extinguen Viento de Hígado"],
        ];
        const category = new Map(chapters.flatMap(([id, en, es]) => [[normalize(en), id], [normalize(es), id]]));
        const spanish = (page.searchParams.get('lang') || document.documentElement.lang).toLowerCase().startsWith('es');
        const prefix = page.pathname.slice(0, -board.length);
        const resources = new URL(prefix + '/study-guide/comparisons/', page.origin);
        const controls = main.querySelectorAll('a, button, [role="button"]');
        let launch;
        for (const control of controls) {
            const title = normalize(control.textContent);
            const chapter = category.get(title);
            const general = /^(single herbs quiz|cuestionario de hierbas individuales)( |$)/.test(title);
            if (!chapter && !general) {
                continue;
            }
            if (general) {
                launch ??= control;
                continue;
            }
            const suffix = spanish ? '-es' : '';
            const activity = new URL(prefix + '/study-guide/comparisons/single-herb-practice' + suffix + '.html', page.origin);
            activity.searchParams.set('chapter', chapter);
            if (control.matches('a')) {
                control.href = activity.href;
            }
            control.addEventListener('click', event => {
                if (control.matches('a') && (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey)) {
                    return;
                }
                event.preventDefault();
                event.stopImmediatePropagation();
                location.assign(activity);
            }, true);
        }
        if (launch && !main.querySelector('#single-herb-quiz')) {
            const wrapper = document.createElement('div');
            wrapper.className = 'single-herb-quiz single-herb-quiz--embedded';
            const quiz = document.createElement('section');
            quiz.id = 'single-herb-quiz';
            quiz.setAttribute('aria-live', 'polite');
            const selector = new URL(page.pathname, page.origin);
            selector.searchParams.set('track', 'quiz');
            selector.searchParams.set('quizsection', 'herbs');
            if (spanish) selector.searchParams.set('lang', 'es');
            quiz.dataset.returnUrl = selector.href;
            wrapper.append(quiz);
            launch.replaceWith(wrapper);

            const styles = document.createElement('link');
            styles.rel = 'stylesheet';
            styles.href = new URL('single-herb-quiz.css?v=2', resources).href;
            document.head.append(styles);
            const script = document.createElement('script');
            script.src = new URL('single-herb-quiz.js?v=2', resources).href;
            document.head.append(script);
        }
        return;
    }
    if (!isSelector(referrer) || main.querySelector('[data-single-herbs-quiz-return]')) {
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
