(() => {
    const root = document.getElementById('single-herb-quiz');
    const resources = new URL('.', document.currentScript.src);
    const params = new URLSearchParams(location.search);
    const language = params.get('lang');
    const es = language === 'es' || (language !== 'en' && document.documentElement.lang.toLowerCase().startsWith('es'));
    const text = es ? {
        title: 'Cuestionario de hierbas individuales', back: '← Volver al menú del cuestionario', chapter: 'Categoría',
        configure: 'Configurar sesión', choose: 'Elige cómo practicar', focus: 'Enfoque de práctica',
        modes: {all: 'Banco completo', herb: 'Por hierba', category: 'Por categoría'},
        help: {all: 'Practica con preguntas de todo el banco.', herb: 'Practica preguntas que mencionan una hierba específica.',
            category: 'Practica preguntas de una categoría.'},
        selectHerb: 'Selecciona una hierba', selectCategory: 'Selecciona una categoría', size: 'Número de preguntas',
        allQuestions: count => `Todas (${count})`, start: count => `Comenzar práctica (${count}) →`,
        limit: count => `Máximo disponible para esta selección: ${count} preguntas.`,
        available: count => `${count} preguntas disponibles para este enfoque`, next: 'Siguiente', finish: 'Ver resultado',
        retry: 'Iniciar otro cuestionario', correct: 'Correcta', incorrect: 'Incorrecta', page: 'Fuente · pág. ',
        explanation: 'Explicación', progress: (n, total) => `Pregunta ${n} de ${total}`,
        score: (n, total) => `${n} respuestas correctas de ${total}`,
        error: 'No se pudo cargar el banco de preguntas. Recarga la página.',
    } : {
        title: 'Single Herbs Quiz', back: '← Back to Single Herbs Quiz', chapter: 'Category',
        configure: 'Configure session', choose: 'Choose one way to practice', focus: 'Practice focus',
        modes: {all: 'Full bank', herb: 'By herb', category: 'By category'},
        help: {all: 'Practice questions from the full bank.', herb: 'Practice questions that mention one specific herb.',
            category: 'Practice questions from herbs in one category.'},
        selectHerb: 'Select an herb', selectCategory: 'Select a category', size: 'Number of questions',
        allQuestions: count => `All (${count})`, start: count => `Start practice (${count}) →`,
        limit: count => `Maximum available for this selection: ${count} questions.`,
        available: count => `${count} questions available for this focus`, next: 'Next', finish: 'See results',
        retry: 'Start another quiz', correct: 'Correct', incorrect: 'Incorrect', page: 'Source · p. ',
        explanation: 'Explanation', progress: (n, total) => `Question ${n} of ${total}`,
        score: (n, total) => `${n} correct answers out of ${total}`,
        error: 'The question bank could not load. Reload the page to try again.',
    };
    const element = (tag, label, className) => {
        const node = document.createElement(tag);
        if (label) node.textContent = label;
        if (className) node.className = className;
        return node;
    };
    const button = (label, action) => {
        const control = element('button', label);
        control.type = 'button';
        control.addEventListener('click', action);
        return control;
    };
    const shuffle = items => {
        const copy = [...items];
        for (let i = copy.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [copy[i], copy[j]] = [copy[j], copy[i]];
        }
        return copy;
    };

    async function load() {
        const read = async file => {
            const response = await fetch(new URL(file, resources));
            if (!response.ok) throw new Error(file);
            return response.json();
        };
        const bank = await read('herb-comparison-bank-data.json');
        const translations = es ? await read('herb-comparison-bank-translations-es.json') : {questions: []};
        const byId = new Map(translations.questions.map(question => [question.id, question]));
        const questions = bank.questions.map(question => ({...question, ...byId.get(question.id)}))
            .filter(question => question.question?.trim() && question.memoryCue?.trim() && question.answer?.trim());
        const normalize = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z]+/g, ' ').trim();
        const originalPrompts = new Map(bank.questions.map(question => [question.id, normalize(question.question)]));
        const herbs = new Map();
        for (const chart of bank.charts) {
            for (const {herb} of chart.bars) {
                if (herb.includes('/')) continue;
                const key = normalize(herb);
                if (key.includes(' ') && !herbs.has(key)) herbs.set(key, herb);
            }
        }
        const herbOptions = [...herbs].map(([key, name]) => ({
            key, name, items: questions.filter(question =>
                ` ${originalPrompts.get(question.id)} `.includes(` ${key} `)),
        })).filter(herb => herb.items.length).sort((a, b) => a.name.localeCompare(b.name));
        const chapters = bank.chapters.map(chapter => ({
            key: String(chapter.number),
            name: es ? chapter.titleEs : chapter.title,
            items: questions.filter(question => question.chapter === chapter.number),
        })).filter(chapter => chapter.items.length);
        let category = chapters.find(chapter => chapter.key === params.get('chapter'));
        let mode = category ? 'category' : 'all';
        category ??= chapters[0];
        let herb = herbOptions[0];
        let size = 25;
        let deck = [];
        let index = 0;
        let score = 0;

        function setup(focus = false) {
            const panel = element('div', '', 'quiz-setup');
            const title = element('h2', text.choose);
            const help = element('p', '', 'quiz-setup-hint');
            const picker = element('div', '', 'quiz-setup-picker');
            const select = element('select');
            select.id = 'quiz-focus-selection';
            const label = element('label');
            label.htmlFor = select.id;
            picker.append(label, select);
            const focusGroup = element('fieldset', '', 'quiz-setup-group');
            const modes = element('div', '', 'quiz-setup-chips');
            focusGroup.append(element('legend', text.focus), modes, help);
            const sizeGroup = element('fieldset', '', 'quiz-setup-group');
            const sizes = element('div', '', 'quiz-setup-chips');
            const limit = element('p', '', 'quiz-setup-hint');
            sizeGroup.append(element('legend', text.size), sizes, limit);
            const footer = element('div', '', 'quiz-setup-footer');
            const available = element('p');
            available.setAttribute('role', 'status');

            const pool = () => mode === 'herb' ? herb.items : mode === 'category' ? category.items : questions;
            const start = button('', () => {
                deck = shuffle(pool()).slice(0, size === 'all' ? undefined : size);
                index = 0;
                score = 0;
                showQuestion();
            });
            start.className = 'quiz-start';
            footer.append(available, start);
            const presets = [10, 25, 50, 100];
            const modeButtons = new Map(Object.entries(text.modes).map(([key, name]) => {
                const control = button(name, () => {
                    mode = key;
                    updateFocus();
                });
                control.disabled = key === 'herb' && herbOptions.length === 0;
                return [key, control];
            }));
            modes.append(...modeButtons.values());
            const sizeButtons = new Map([...presets, 'all'].map(value => {
                const control = button(value === 'all' ? '' : String(value), () => {
                    size = value;
                    updateCounts();
                });
                return [value, control];
            }));
            sizes.append(...sizeButtons.values());
            function updateCounts() {
                const count = pool().length;
                if (mode === 'all' && size === 'all') size = 25;
                if (size !== 'all' && size > count) size = 'all';
                for (const [value, control] of sizeButtons) {
                    control.hidden = value === 'all' && mode === 'all' && count >= 10;
                    control.disabled = value !== 'all' && value > count;
                    control.setAttribute('aria-pressed', String(size === value));
                }
                sizeButtons.get('all').textContent = text.allQuestions(count);
                limit.textContent = text.limit(count);
                available.textContent = text.available(count);
                start.textContent = text.start(size === 'all' ? count : size);
                start.disabled = count === 0;
            }
            function updateFocus() {
                for (const [key, control] of modeButtons) {
                    control.setAttribute('aria-pressed', String(mode === key));
                }
                help.textContent = text.help[mode];
                picker.hidden = mode === 'all';
                if (mode !== 'all') {
                    const items = mode === 'herb' ? herbOptions : chapters;
                    label.textContent = mode === 'herb' ? text.selectHerb : text.selectCategory;
                    select.replaceChildren(...items.map(item => new Option(`${item.name} (${item.items.length})`, item.key)));
                    select.value = (mode === 'herb' ? herb : category).key;
                }
                updateCounts();
            }
            select.addEventListener('change', () => {
                if (mode === 'herb') herb = herbOptions.find(item => item.key === select.value);
                if (mode === 'category') category = chapters.find(item => item.key === select.value);
                updateCounts();
            });
            panel.append(element('p', text.configure, 'quiz-setup-eyebrow'), title, focusGroup, picker, sizeGroup, footer);
            root.replaceChildren(panel);
            updateFocus();
            if (focus) modeButtons.get(mode).focus();
        }

        function backToSelector() {
            const back = element('a', text.back, 'quiz-back');
            back.href = root.dataset.returnUrl;
            return back;
        }

        function showQuestion() {
            if (index >= deck.length) {
                const result = element('h2', text.score(score, deck.length));
                result.tabIndex = -1;
                root.replaceChildren(result, button(text.retry, () => setup(true)));
                if (root.dataset.returnUrl && !document.querySelector('[data-herbology-quiz-origin]')) root.prepend(backToSelector());
                result.focus();
                return;
            }
            const question = deck[index];
            const choices = new Set([question.memoryCue]);
            for (const other of shuffle(questions.filter(item => item.chapter !== question.chapter))) {
                choices.add(other.memoryCue);
                if (choices.size === 4) break;
            }
            const progress = element('p', text.progress(index + 1, deck.length), 'quiz-progress');
            const heading = element('h2', question.question);
            heading.tabIndex = -1;
            const options = element('div', '', 'quiz-options');
            const result = element('div');
            for (const choice of shuffle(choices)) {
                options.append(button(choice, () => {
                    const correct = choice === question.memoryCue;
                    if (correct) score++;
                    for (const answer of options.children) {
                        answer.disabled = true;
                        if (answer.textContent === question.memoryCue) answer.dataset.result = 'correct';
                        else if (answer.textContent === choice) answer.dataset.result = 'incorrect';
                    }
                    const verdict = element('h3', correct ? text.correct : text.incorrect);
                    verdict.tabIndex = -1;
                    result.replaceChildren(verdict, element('h4', text.explanation),
                        element('p', question.answer, 'quiz-explanation'), element('p', text.page + question.pdfPage),
                        button(index + 1 === deck.length ? text.finish : text.next, () => {
                            index++;
                            showQuestion();
                        }));
                    verdict.focus();
                }));
            }
            root.replaceChildren(progress, heading, options, result);
            if (root.dataset.returnUrl && !document.querySelector('[data-herbology-quiz-origin]')) root.prepend(backToSelector());
            heading.focus();
        }
        setup();
    }
    if (!root.dataset.returnUrl) {
        document.documentElement.lang = es ? 'es' : 'en';
        document.title = text.title;
        document.querySelector('h1').textContent = text.title;
        const back = document.querySelector('.quiz-back');
        back.textContent = text.back;
        const returnUrl = new URL(back.href);
        if (es) returnUrl.searchParams.set('lang', 'es');
        else returnUrl.searchParams.delete('lang');
        back.href = returnUrl.href;
    }
    load().catch(() => root.replaceChildren(element('p', text.error)));
})();
