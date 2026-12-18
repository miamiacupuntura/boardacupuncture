(async function () {
    const container = document.querySelector('[data-foundations-four-seas]');
    if (!container) return;

    const fallback = container.querySelector('[data-four-seas-fallback]');
    const source = new URL(fallback.querySelector('a').href);
    const illustrationUrl = new URL('four-seas-illustrations.png', source);
    source.search = '';
    source.hash = '';
    container.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch(source, {mode: 'same-origin'});
        if (!response.ok) return;

        const documentSource = new DOMParser().parseFromString(await response.text(), 'text/html');
        const cards = documentSource.querySelectorAll('main .sea-card');
        if (!cards.length) return;

        const list = document.createElement('div');
        list.className = 'foundations-deck__questions';
        const positions = {qi: '0 0', blood: '100% 0', food: '0 100%', marrow: '100% 100%'};
        for (const original of cards) {
            const card = document.createElement('details');
            card.className = 'foundations-library__group';
            const prompt = document.createElement('summary');
            prompt.className = 'foundations-theory__toggle';
            prompt.textContent = original.querySelector('.sea-topic').textContent;

            const answer = document.createElement('div');
            answer.className = 'foundations-deck__answer';
            const illustration = original.querySelector('.sea-illustration');
            if (illustration && Object.hasOwn(positions, original.dataset.sea)) {
                illustration.className = 'foundations-four-seas__illustration';
                illustration.style.backgroundImage = `url("${illustrationUrl.href}")`;
                illustration.style.backgroundPosition = positions[original.dataset.sea];
                answer.append(illustration);
            }
            const details = original.querySelector('.sea-answer-grid');
            details.className = 'foundations-four-seas__answer';
            answer.append(details);
            card.append(prompt, answer);
            list.append(card);
        }
        fallback.replaceWith(list);
    } catch {
        // The original Four Seas flash cards remain available from the link.
    } finally {
        container.removeAttribute('aria-busy');
    }
})();
