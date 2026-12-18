(() => {
    const root = document.getElementById('single-herb-quiz');
    const params = new URLSearchParams(location.search);
    const language = params.get('lang');
    const es = language === 'es' || (language !== 'en' && document.documentElement.lang === 'es');
    const text = es ? {
        title: 'Cuestionario de hierbas individuales', back: '← Volver al menú del cuestionario', chapter: 'Categoría',
        all: 'Todas las categorías', size: 'Preguntas', start: 'Empezar', next: 'Siguiente', finish: 'Ver resultado',
        retry: 'Iniciar otro cuestionario', correct: 'Correcta', incorrect: 'Incorrecta', page: 'Fuente · pág. ',
        explanation: 'Explicación', progress: (n, total) => `Pregunta ${n} de ${total}`,
        score: (n, total) => `${n} respuestas correctas de ${total}`,
        error: 'No se pudo cargar el banco de preguntas. Recarga la página.',
    } : {
        title: 'Single Herbs Quiz', back: '← Back to Single Herbs Quiz', chapter: 'Category',
        all: 'All categories', size: 'Questions', start: 'Start', next: 'Next', finish: 'See results',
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
            const response = await fetch(file);
            if (!response.ok) throw new Error(file);
            return response.json();
        };
        const bank = await read('herb-comparison-bank-data.json');
        const translations = es ? await read('herb-comparison-bank-translations-es.json') : {questions: []};
        const byId = new Map(translations.questions.map(question => [question.id, question]));
        const questions = bank.questions.map(question => ({...question, ...byId.get(question.id)}))
            .filter(question => question.question?.trim() && question.memoryCue?.trim() && question.answer?.trim());
        const chapters = bank.chapters.filter(chapter => questions.some(question => question.chapter === chapter.number));
        let category = Number(params.get('chapter'));
        if (!chapters.some(chapter => chapter.number === category)) category = 0;
        let deck = [];
        let index = 0;
        let score = 0;

        function setup(focus = false) {
            const categorySelect = element('select');
            categorySelect.id = 'quiz-category';
            const sizeSelect = element('select');
            sizeSelect.id = 'quiz-size';
            const categoryLabel = element('label', text.chapter);
            categoryLabel.htmlFor = categorySelect.id;
            const sizeLabel = element('label', text.size);
            sizeLabel.htmlFor = sizeSelect.id;
            function option(value, label) {
                return new Option(label, value);
            }
            categorySelect.replaceChildren(option(0, text.all),
                ...chapters.map(chapter => option(chapter.number, es ? chapter.titleEs : chapter.title)));
            categorySelect.value = category;
            const currentPool = () => questions.filter(question => !category || question.chapter === category);
            const setSizes = () => {
                const total = currentPool().length;
                const sizes = [10, 25, 50, 100].filter(size => size <= total);
                if (!sizes.length || (category && total < 100 && !sizes.includes(total))) sizes.push(total);
                sizeSelect.replaceChildren(...sizes.map(size => option(size, size)));
            };
            categorySelect.addEventListener('change', () => {
                category = Number(categorySelect.value);
                setSizes();
            });
            setSizes();
            const controls = element('div', '', 'quiz-actions');
            controls.append(categoryLabel, categorySelect, sizeLabel, sizeSelect, button(text.start, () => {
                deck = shuffle(currentPool()).slice(0, Number(sizeSelect.value));
                index = 0;
                score = 0;
                showQuestion();
            }));
            root.replaceChildren(controls);
            if (focus) categorySelect.focus();
        }

        function showQuestion() {
            if (index >= deck.length) {
                const result = element('h2', text.score(score, deck.length));
                result.tabIndex = -1;
                root.replaceChildren(result, button(text.retry, () => setup(true)));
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
            heading.focus();
        }
        setup();
    }
    document.documentElement.lang = es ? 'es' : 'en';
    document.title = text.title;
    document.querySelector('h1').textContent = text.title;
    const back = document.querySelector('.quiz-back');
    back.textContent = text.back;
    const returnUrl = new URL(back.href);
    if (es) returnUrl.searchParams.set('lang', 'es');
    else returnUrl.searchParams.delete('lang');
    back.href = returnUrl.href;
    load().catch(() => root.replaceChildren(element('p', text.error)));
})();
