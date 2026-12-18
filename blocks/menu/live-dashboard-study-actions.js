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
        quiz: 'quiz',
        exams: 'exams',
        'mock exam': 'mock',
        simulation: 'simulation',
        'exam history': 'history',
        'audio review': 'audio',
        'my study score': 'score',
        'smart study tools': 'tools',
    };
    const identify = node => {
        const text = normalize(node.textContent);
        if (text.endsWith(' practice') || text.endsWith(' flash card')) {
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
    if (!template) {
        return;
    }

    for (const guide of guides) {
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
})();
