function initializeFoundationsQuiz(root, formats) {
    const data = root.querySelector('#foundations-quiz-data');
    if (!data) return;
    const {bank, copy, matching, multipleResponse} = JSON.parse(data.textContent);
    const fullBank = bank.filter(group => !group.practice).flatMap(group => group.questions);
    const setup = root.querySelector('[data-quiz-setup]');
    const session = root.querySelector('[data-quiz-session]');
    const results = root.querySelector('[data-quiz-results]');
    const groupField = root.querySelector('[data-quiz-group-field]');
    const groups = root.querySelector('[data-quiz-group]');
    const topics = [...root.querySelectorAll('[data-quiz-focus]')];
    const sizes = [...root.querySelectorAll('[data-quiz-size]')];
    const fixedSizes = sizes.filter(button => button.dataset.quizSize !== 'max').map(button => Number(button.dataset.quizSize));
    const feedbackModes = [...root.querySelectorAll('[data-quiz-feedback-mode]')];
    const start = root.querySelector('[data-quiz-start]');
    const finish = root.querySelector('[data-quiz-finish]');
    const finishLabel = finish.textContent;
    const questionList = root.querySelector('[data-quiz-questions]');
    const template = root.querySelector('[data-quiz-card]');
    const progress = root.querySelector('[data-quiz-progress]');
    let focus = 'all';
    let size = matching ? '5' : '25';
    let feedbackMode = 'end';
    let active = [];

    function selectedBank() {
        const selected = focus === 'all' ? 'all' : groups.value;
        return selected === 'all' ? fullBank : bank[Number(selected)]?.questions || [];
    }

    function sessionSize(available) {
        const limit = Math.min(available, fixedSizes.at(-1));
        const requested = size === 'max' ? limit : Math.min(limit, Number(size));
        if (matching && limit >= fixedSizes[0]) {
            return fixedSizes.filter(quantity => quantity <= requested).at(-1);
        }
        return requested;
    }

    function updateFilters() {
        const available = selectedBank().length;
        const limit = Math.min(available, fixedSizes.at(-1));
        const selected = sessionSize(available);
        groupField.hidden = focus === 'all';
        topics.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.quizFocus === focus)));
        for (const button of sizes) {
            const dynamic = button.dataset.quizSize === 'max';
            const value = dynamic ? limit : Number(button.dataset.quizSize);
            if (dynamic) {
                button.hidden = matching ? limit >= fixedSizes[0] : fixedSizes.includes(limit);
                button.textContent = limit;
            }
            button.disabled = value > limit || button.hidden;
            button.setAttribute('aria-pressed', String(!button.disabled && value === selected));
        }
        start.disabled = !selected;
        root.querySelector('[data-quiz-available]').textContent = available === 1
            ? copy.availableOne : copy.available.replace('{count}', available);
    }

    function isAnswered(card) {
        return matching ? [...card.querySelectorAll('select')].every(select => select.value !== '')
            : card.querySelector('input:checked') !== null;
    }

    function updateProgress() {
        const answered = [...questionList.children].filter(isAnswered).length;
        progress.textContent = copy.progress.replace('{answered}', answered).replace('{total}', active.length);
    }

    function showAnswerFeedback(card, matches, correction) {
        const feedback = card.querySelector('p.foundations-quiz__feedback');
        feedback.textContent = matches ? copy.correct : correction;
        feedback.dataset.result = matches ? 'correct' : 'incorrect';
        feedback.hidden = false;
        return feedback;
    }

    function gradeExercise(card, [, options, key, , , explanation]) {
        const answered = isAnswered(card);
        card.querySelector('fieldset').disabled = true;
        card.querySelector('[data-quiz-check]').hidden = true;

        if (!matching) {
            const choices = [...card.querySelectorAll('input:checked')].map(input => Number(input.value));
            const keys = multipleResponse ? key : [key];
            const correct = choices.length === keys.length && choices.every(choice => keys.includes(choice));
            const correction = multipleResponse ? copy.incorrectMultiple + '\n' + keys.map(i => '• ' + options[i]).join('\n')
                : copy.incorrect.replace('{answer}', options[key]);
            if (explanation) {
                const detail = card.querySelector('.foundations-quiz__explanation');
                detail.textContent = explanation;
                detail.hidden = false;
            }
            return {answered, correct, feedback: showAnswerFeedback(card, correct, correction)};
        }

        let pairsCorrect = 0;
        const picks = card.querySelectorAll('select');
        const rows = card.querySelectorAll('.foundations-quiz__pair .foundations-quiz__feedback');
        for (const [position, [, answer]] of options.entries()) {
            const matches = picks[position].value === answer;
            pairsCorrect += Number(matches);
            rows[position].textContent = matches ? copy.correct : copy.incorrect.replace('{answer}', answer);
            rows[position].dataset.result = matches ? 'correct' : 'incorrect';
            rows[position].hidden = false;
        }

        const feedback = card.querySelector('p.foundations-quiz__feedback');
        const summary = copy.matches.replace('{correct}', pairsCorrect).replace('{total}', options.length);
        feedback.textContent = key ? summary + '\n' + key : summary;
        feedback.hidden = false;
        return {answered, correct: pairsCorrect === options.length, feedback};
    }

    function shuffled(items) {
        const result = [...items];
        for (let i = result.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [result[i], result[j]] = [result[j], result[i]];
        }
        return result;
    }

    function renderPairs(container, pairs) {
        const choices = shuffled(new Set(pairs.map(([, answer]) => answer)));
        for (const [prompt] of pairs) {
            const row = document.createElement('label');
            const text = document.createElement('span');
            const select = document.createElement('select');
            const feedback = document.createElement('span');
            row.className = 'foundations-quiz__pair';
            text.className = 'foundations-quiz__pair-text';
            text.textContent = prompt;
            select.append(new Option(copy.choose, ''));
            for (const answer of choices) {
                select.append(new Option(answer, answer));
            }
            feedback.className = 'foundations-quiz__feedback';
            feedback.hidden = true;
            row.append(text, select, feedback);
            container.append(row);
        }
    }

    function startQuiz() {
        const selected = selectedBank();
        active = shuffled(selected).slice(0, sessionSize(selected.length));
        if (!active.length) return;

        formats.hidden = true;
        questionList.replaceChildren();
        for (const [index, [prompt, options, , topic, details, explanation, questionLanguage]] of active.entries()) {
            const card = template.content.cloneNode(true);
            const heading = card.querySelector('h3');
            const optionsGroup = card.querySelector('fieldset');
            heading.id = 'foundations-quiz-question-' + index;
            const topicLabel = card.querySelector('[data-question-topic]');
            const caseDetails = card.querySelector('[data-question-case]');
            const section = card.querySelector('section');
            section.setAttribute('aria-labelledby', heading.id);
            if (questionLanguage) {
                section.lang = questionLanguage;
            }
            section.dataset.quizIndex = index;
            heading.textContent = topic ? prompt : (index + 1) + '. ' + prompt;
            if (topic) {
                topicLabel.textContent = (index + 1) + '. ' + topic;
                topicLabel.hidden = false;
            }
            if (details) {
                caseDetails.id = heading.id + '-details';
                caseDetails.textContent = details;
                caseDetails.hidden = false;
                optionsGroup.setAttribute('aria-describedby', caseDetails.id);
            }
            if (multipleResponse) {
                const instruction = card.querySelector('[data-question-instruction]');
                instruction.id = heading.id + '-instruction';
                optionsGroup.setAttribute('aria-describedby', details ? caseDetails.id + ' ' + instruction.id : instruction.id);
            }
            optionsGroup.setAttribute('aria-labelledby', heading.id);
            section.querySelector('[data-quiz-check]').hidden = feedbackMode !== 'immediate';
            if (matching) {
                renderPairs(optionsGroup, options);
            } else {
                for (const [position, option] of options.entries()) {
                    const label = document.createElement('label');
                    label.className = 'foundations-quiz__option';
                    const input = document.createElement('input');
                    input.type = multipleResponse ? 'checkbox' : 'radio';
                    input.name = heading.id;
                    input.value = position;
                    label.append(input, explanation ? 'ABCD'[position] + '. ' + option : option);
                    optionsGroup.append(label);
                }
            }
            questionList.append(card);
        }

        setup.hidden = true;
        results.hidden = true;
        session.hidden = false;
        finish.hidden = false;
        finish.textContent = matching && feedbackMode === 'immediate' ? finish.dataset.finishMatching : finishLabel;
        updateProgress();
        questionList.querySelector('section').focus();
    }

    topics.forEach(button => button.addEventListener('click', () => {
        focus = button.dataset.quizFocus;
        updateFilters();
    }));
    sizes.forEach(button => button.addEventListener('click', () => {
        size = button.dataset.quizSize;
        updateFilters();
    }));
    feedbackModes.forEach(button => button.addEventListener('click', () => {
        feedbackMode = button.dataset.quizFeedbackMode;
        for (const choice of feedbackModes) {
            choice.setAttribute('aria-pressed', String(choice === button));
        }
    }));
    groups.addEventListener('change', updateFilters);
    start.addEventListener('click', startQuiz);
    root.querySelector('[data-quiz-repeat]').addEventListener('click', startQuiz);
    root.querySelector('[data-quiz-change]').addEventListener('click', () => {
        session.hidden = true;
        results.hidden = true;
        setup.hidden = false;
        formats.hidden = false;
        start.focus();
    });
    questionList.addEventListener('change', event => {
        updateProgress();
        if (feedbackMode === 'immediate') {
            const card = event.target.closest('[data-quiz-index]');
            card.querySelector('[data-quiz-check]').disabled = !isAnswered(card);
        }
    });
    questionList.addEventListener('click', event => {
        const check = event.target.closest('[data-quiz-check]');
        if (!check) {
            return;
        }
        const card = check.closest('[data-quiz-index]');
        gradeExercise(card, active[Number(card.dataset.quizIndex)]).feedback.focus();
    });

    session.addEventListener('submit', event => {
        event.preventDefault();
        if (finish.hidden) {
            return;
        }
        let score = 0;
        let unanswered = 0;
        for (const [index, card] of [...questionList.children].entries()) {
            const {answered, correct} = gradeExercise(card, active[index]);
            score += Number(correct);
            unanswered += Number(!answered);
        }
        root.querySelector('[data-quiz-score]').textContent = copy.result.replace('{correct}', score)
            .replace('{total}', active.length).replace('{percent}', Math.round(score / active.length * 100));
        root.querySelector('[data-quiz-unanswered]').textContent = copy.unanswered.replace('{count}', unanswered);
        finish.hidden = true;
        results.hidden = false;
        formats.hidden = false;
        root.querySelector('#foundations-quiz-results-title').focus();
    });

    updateFilters();
}

(() => {
    const quiz = document.querySelector('.foundations-quiz');
    const formats = quiz?.querySelector('[data-quiz-formats]');
    let content = quiz?.querySelector('[data-quiz-format-content]');
    if (!formats || !content) return;

    let pending;
    const links = Array.from(formats.querySelectorAll('a[data-quiz-format]'));
    const returnPath = new URL(location.href).searchParams.get('quizreturn');
    if (returnPath) {
        for (const link of links) {
            const target = new URL(link.href);
            target.searchParams.set('quizreturn', returnPath);
            link.href = target.href;
        }
    }
    initializeFoundationsQuiz(content, formats);

    formats.addEventListener('click', async event => {
        const link = event.target.closest('a[data-quiz-format]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();

        pending?.abort();
        if (link.dataset.quizFormat === content.dataset.quizFormatContent) {
            content.inert = false;
            formats.removeAttribute('aria-busy');
            return;
        }

        const controller = new AbortController();
        pending = controller;
        const target = new URL(link.href);
        content.inert = true;
        formats.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(target, {mode: 'same-origin', signal: controller.signal});
            const documentSource = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = documentSource.querySelector('[data-quiz-format-content]');
            if (controller.signal.aborted) return;
            if (!response.ok || next?.dataset.quizFormatContent !== link.dataset.quizFormat) {
                location.assign(target);
                return;
            }

            content.replaceWith(next);
            content = next;
            initializeFoundationsQuiz(content, formats);
            formats.querySelector('[aria-current]')?.removeAttribute('aria-current');
            link.setAttribute('aria-current', 'true');
            history.replaceState(history.state, '', target);

            const language = document.querySelector('.herbology-navigation a.board-navigation-language')
                || quiz.querySelector('.foundations-quiz__actions a[lang]');
            if (language) {
                const alternate = new URL(language.href);
                alternate.searchParams.set('view', 'quiz');
                alternate.searchParams.delete('format');
                if (target.searchParams.has('format')) alternate.searchParams.set('format', link.dataset.quizFormat);
                language.href = alternate.href;
            }
        } catch {
            if (!controller.signal.aborted) location.assign(target);
        } finally {
            if (pending === controller) {
                content.inert = false;
                formats.removeAttribute('aria-busy');
                pending = null;
            }
        }
    });
})();
