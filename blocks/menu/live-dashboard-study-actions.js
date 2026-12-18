(() => {
    const marker = document.querySelector('[data-live-dashboard-study-actions]');
    if (!marker) {
        return;
    }
    const root = marker.parentElement;
    const configurations = JSON.parse(marker.dataset.liveDashboardStudyActions);
    const normalize = value => value.trim().replace(/\s+/g, ' ').toLowerCase();
    const labels = {
        'study guide': 'guide',
        'guía de estudio': 'guide',
        quiz: 'quiz',
        cuestionarios: 'quiz',
        exams: 'exams',
        exámenes: 'exams',
        'mock exam': 'mock',
        simulacros: 'mock',
        simulation: 'simulation',
        simulación: 'simulation',
        'exam history': 'history',
        'audio review': 'audio',
        'my study score': 'score',
        'smart study tools': 'tools',
    };
    const identify = node => {
        const text = normalize(node.textContent);
        if (text.endsWith(' practice') || text.endsWith(' flash card') || text === 'tarjetas de herbología') {
            return 'practice';
        }
        return labels[text.replace(/^[^a-z]+/, '')];
    };
    const controls = container => Array.from(container.querySelectorAll('a, button, span')).filter(node => {
        const parent = node.parentElement.closest('a, button');
        return identify(node) && !container.contains(parent) && !node.querySelector('a, button');
    });
    const guides = Array.from(root.querySelectorAll('a[href]')).filter(node => identify(node) === 'guide');
    const guideArea = link => {
        const url = new URL(link.href);
        return url.pathname.endsWith('/study-guide.php') ? url.searchParams.get('area') : null;
    };
    const findStack = (guide, keys) => {
        for (let container = guide.parentElement; container !== root; container = container.parentElement) {
            if (guides.some(other => other !== guide && container.contains(other))) {
                return null;
            }
            const buttons = Object.fromEntries(controls(container).map(node => [identify(node), node]));
            if (keys.every(key => buttons[key])) {
                return {container, buttons};
            }
        }
        return null;
    };
    for (const guide of guides) {
        const practice = findStack(guide, ['guide', 'practice'])?.buttons.practice;
        const config = configurations[guideArea(guide)]?.practice;
        if (practice && config) {
            practice.textContent = config.label;
            if (config.url && practice.matches('a[href]:not([aria-disabled="true"])')) {
                practice.href = config.url;
            }
        }
    }

    const herbology = guides.find(guide => guideArea(guide) === 'herbology');
    const keys = ['guide', 'practice', 'quiz', 'exams', 'mock', 'simulation', 'history', 'audio', 'score', 'tools'];
    const template = herbology && findStack(herbology, keys);
    for (const guide of template ? guides : []) {
        const area = guideArea(guide);
        if (area === 'herbology' || !Object.hasOwn(configurations, area)) {
            continue;
        }
        const stack = findStack(guide, ['guide', 'practice', 'simulation']);
        if (!stack || stack.container.dataset.studyActionsExpanded) {
            continue;
        }
        const remaining = stack.container.cloneNode(true);
        controls(remaining).forEach(node => node.remove());
        if (remaining.textContent.trim() || remaining.querySelector('a, button, input, select')) {
            continue;
        }
        const inactive = Object.values(stack.buttons).find(node => node.matches('span, button:disabled'));
        const actions = document.createDocumentFragment();
        for (const key of keys) {
            const original = stack.buttons[key];
            if (original?.matches('a[href]:not([href="#"]):not([aria-disabled="true"])')) {
                actions.append(original);
                continue;
            }
            const {label, url} = configurations[area][key];
            const style = url ? template.buttons[key] : (original || inactive || template.buttons[key]);
            const button = document.createElement(url ? 'a' : 'span');
            button.className = style.className;
            button.style.cssText = style.style.cssText;
            if (url) {
                button.href = url;
            } else {
                button.setAttribute('aria-disabled', 'true');
            }
            button.textContent = original?.textContent.trim() || label;
            actions.append(button);
        }
        Array.from(actions.children).forEach((button, index) => {
            // The published theme assigns different positions to active and pending actions.
            const position = String(index + 1);
            button.style.setProperty('order', position, 'important');
            button.style.setProperty('grid-row-start', position, 'important');
        });
        stack.container.replaceChildren(actions);
        stack.container.dataset.studyActionsExpanded = area;
    }

    const navigation = [
        ['guide', 'Study Guide', 'Guía de estudio'],
        ['practice', configurations.herbology?.practice?.label || 'Herbology Flash Card', 'Tarjetas de Herbología'],
        ['quiz', 'Quiz', 'Cuestionarios'],
        ['mock', 'Mock Exam', 'Simulacros'],
        ['exams', 'Exams', 'Exámenes'],
        ['simulation', 'Simulation', 'Simulación'],
    ];
    const review = herbology && findStack(herbology, navigation.map(([key]) => key));
    if (!review || review.container.dataset.reviewNavigation) return;

    const current = new URL(location.href);
    const spanish = (current.searchParams.get('lang') || document.documentElement.lang).toLowerCase().startsWith('es');
    const card = review.container.closest('article') || review.container.parentElement;
    if (!card.id) card.id = 'chinese-herbology-review';
    const cardUrl = new URL(current);
    cardUrl.searchParams.set('level', 'board');
    cardUrl.searchParams.delete('sesskey');
    cardUrl.hash = card.id;
    const toolbar = document.createElement('div');
    toolbar.className = 'herbology-navigation';
    const dashboard = document.createElement('a');
    const dashboardUrl = new URL(cardUrl);
    dashboardUrl.hash = document.getElementById('region-main') ? '#region-main' : '';
    dashboard.href = dashboardUrl.href;
    dashboard.className = 'herbology-quiz-back';
    dashboard.textContent = spanish ? '← Panel principal' : '← Dashboard';
    toolbar.append(dashboard);

    const nav = document.createElement('nav');
    nav.className = 'herbology-navigation__links';
    nav.setAttribute('aria-label', spanish ? 'Navegación de Herbología' : 'Herbology navigation');
    const reviewControls = controls(review.container);
    const availableLink = control => control.matches('a[href]:not([href="#"]):not([aria-disabled="true"])');
    for (const [key, english, translated] of navigation) {
        const matches = reviewControls.filter(control => identify(control) === key);
        const original = matches.find(availableLink) || review.buttons[key];
        const available = availableLink(original);
        const control = available ? original : document.createElement('span');
        for (const duplicate of matches) {
            if (!availableLink(duplicate) || (duplicate !== original && duplicate.href === original.href)) {
                duplicate.remove();
            }
        }
        control.removeAttribute('style');
        control.className = '';
        control.textContent = spanish ? translated : english;
        if (available) {
            const target = new URL(control.href);
            if (target.origin === current.origin) {
                target.searchParams.set('quizreturn', cardUrl.pathname + cardUrl.search + cardUrl.hash);
                if (spanish) target.searchParams.set('lang', 'es');
                control.href = target.href;
            }
        } else {
            control.setAttribute('aria-disabled', 'true');
        }
        nav.append(control);
    }

    const language = document.createElement('a');
    const languageUrl = new URL(cardUrl);
    languageUrl.searchParams.set('lang', spanish ? 'en' : 'es');
    language.href = languageUrl.href;
    language.lang = spanish ? 'en' : 'es';
    language.textContent = spanish ? 'English' : 'Español';
    nav.append(language);
    toolbar.append(nav);
    review.container.before(toolbar);
    review.container.dataset.reviewNavigation = 'herbology';
})();
