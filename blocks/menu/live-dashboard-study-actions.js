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
        'dash board': 'guide',
        'flash card': 'practice',
        quiz: 'quiz',
        cuestionarios: 'quiz',
        exams: 'exams',
        exámenes: 'exams',
        'classic exam': 'exams',
        'examen clásico': 'exams',
        'mock exam': 'mock',
        simulacros: 'mock',
        simulation: 'simulation',
        simulación: 'simulation',
        'simulation exam': 'simulation',
        'examen de simulación': 'simulation',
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
    const current = new URL(location.href);
    const spanish = (current.searchParams.get('lang') || document.documentElement.lang).toLowerCase().startsWith('es');
    const availableLink = button => button?.matches('a[href]:not([href="#"]):not([aria-disabled="true"])');
    const destinationFor = (href, area, section, card) => {
        const target = new URL(href, current);
        if (target.origin !== current.origin) return target.href;
        const launcher = new URL(current);
        launcher.searchParams.set('level', 'board');
        launcher.searchParams.set('boardarea', area);
        launcher.searchParams.set('boardsection', section);
        launcher.searchParams.delete('sesskey');
        launcher.hash = card.id;
        target.searchParams.set('quizreturn', launcher.pathname + launcher.search + launcher.hash);
        if (spanish) target.searchParams.set('lang', 'es');
        return target.href;
    };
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
        const configuration = configurations[guideArea(guide)];
        if (configuration?.guide) guide.textContent = configuration.guide.label;
        const practice = findStack(guide, ['guide', 'practice'])?.buttons.practice;
        const config = configuration?.practice;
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
    const positionActions = actions => Array.from(actions).forEach((button, index) => {
        // The published theme assigns different positions to active and pending actions.
        const position = String(index + 1);
        button.style.setProperty('order', position, 'important');
        button.style.setProperty('grid-row-start', position, 'important');
    });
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
        positionActions(actions.children);
        stack.container.replaceChildren(actions);
        stack.container.dataset.studyActionsExpanded = area;
    }

    for (const guide of guides) {
        const area = guideArea(guide);
        const configuration = configurations[area];
        if (!configuration) continue;
        const card = guide.closest('article, [id^="board-level-"]') || guide.parentElement.parentElement;
        if (!card.id) card.id = `board-level-${area}`;
        guide.href = destinationFor(guide.href, area, 'guide', card);
        for (const key of ['practice', 'quiz', 'exams', 'mock', 'simulation']) {
            const original = findStack(guide, ['guide', key])?.buttons[key];
            const action = configuration[key];
            if (!original || !action) continue;
            let button = original;
            if (!availableLink(original) && action.url) {
                button = document.createElement('a');
                button.className = original.className;
                button.classList.remove('board-hub__action--pending');
                button.style.cssText = original.style.cssText;
                button.href = action.url;
                original.replaceWith(button);
            }
            button.textContent = action.label;
            if (!availableLink(button)) continue;
            const href = area === 'foundations' && ['quiz', 'mock', 'exams'].includes(key) && action.url ? action.url : button.href;
            button.href = destinationFor(href, area, key, card);
        }
        if (area === 'foundations') {
            for (const section of ['lecture', 'comparison', 'summary']) {
                const shortcut = guide.parentElement.querySelector(`a[data-board-section-shortcut="${section}"]`);
                const target = configuration[section]?.url;
                if (shortcut && target) shortcut.href = destinationFor(target, area, section, card);
            }
        }
        if (guide.parentElement.querySelector('[data-board-section-shortcut]')) continue;

        const shortcuts = document.createDocumentFragment();
        for (const section of ['lecture', 'comparison', 'summary']) {
            const action = configuration[section];
            if (!action?.url) continue;
            const link = guide.cloneNode(false);
            link.removeAttribute('id');
            link.removeAttribute('aria-label');
            link.classList.remove('study-guide-dashboard-link');
            link.dataset.boardSectionShortcut = section;
            link.href = destinationFor(action.url, area, section, card);
            link.textContent = action.label;
            shortcuts.append(link);
        }
        if (!shortcuts.children.length) continue;
        guide.after(shortcuts);
        positionActions([...guide.parentElement.children].filter(button => identify(button) || button.dataset.boardSectionShortcut));
    }

    const navigation = [
        ['guide', configurations.herbology?.guide?.label || 'Dash Board'],
        ['practice', configurations.herbology?.practice?.label || 'Flash Card'],
        ['quiz', 'Quiz', 'Cuestionarios'],
        ['exams', configurations.herbology?.exams?.label || 'Classic Exam'],
        ['mock', 'Mock Exam', 'Simulacros'],
        ['simulation', configurations.herbology?.simulation?.label || 'Simulation Exam'],
    ];
    const review = herbology && findStack(herbology, navigation.map(([key]) => key));
    if (!review || review.container.dataset.reviewNavigation) return;

    const card = review.container.closest('article, [id^="board-level-"]') || review.container.parentElement;
    if (!card.id) card.id = 'board-level-herbology';
    const cardUrl = new URL(current);
    cardUrl.searchParams.set('level', 'board');
    cardUrl.searchParams.delete('sesskey');
    cardUrl.hash = card.id;
    const reviewControls = controls(review.container);
    let classicExam;
    for (const [key, english, translated] of navigation) {
        const matches = reviewControls.filter(control => identify(control) === key);
        const original = matches.find(availableLink) || review.buttons[key];
        const available = availableLink(original);
        for (const duplicate of matches) {
            if (duplicate !== original && (!availableLink(duplicate) || duplicate.href === original.href)) {
                duplicate.remove();
            }
        }
        original.textContent = spanish && translated ? translated : english;
        if (key === 'exams') classicExam = original;
        if (key === 'mock' && classicExam?.parentElement === original.parentElement) {
            original.before(classicExam);
            positionActions([...original.parentElement.children].filter(button => identify(button) || button.dataset.boardSectionShortcut));
        }
        if (available && key !== 'guide') {
            original.href = destinationFor(original.href, 'herbology', key, card);
        }
    }

    const language = document.createElement('a');
    const languageUrl = new URL(cardUrl);
    languageUrl.searchParams.set('lang', spanish ? 'en' : 'es');
    language.href = languageUrl.href;
    language.lang = spanish ? 'en' : 'es';
    language.textContent = spanish ? 'English' : 'Español';
    language.dataset.herbologyReviewLanguage = '';
    const description = card.querySelector('p');
    if (description && !review.container.contains(description)) {
        description.append(' ', language);
    } else {
        review.container.after(language);
    }
    review.container.dataset.reviewNavigation = 'herbology';
})();
