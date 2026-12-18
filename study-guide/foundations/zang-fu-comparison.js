(function () {
    function enablePatternSearch(container) {
        const search = container.querySelector('#comparison-search');
        const noResults = container.querySelector('#no-results');
        const groups = container.querySelectorAll('.source-group');
        if (!search || !noResults || !groups.length) return;
        const normalize = text => text.toLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, '');

        search.addEventListener('input', () => {
            const term = normalize(search.value.trim());
            let matches = 0;
            for (const group of groups) {
                let groupMatches = 0;
                for (const pattern of group.querySelectorAll('.source-pattern')) {
                    pattern.hidden = !normalize(pattern.textContent).includes(term);
                    if (!pattern.hidden) groupMatches++;
                }
                group.hidden = groupMatches === 0;
                matches += groupMatches;
            }
            noResults.hidden = matches > 0;
        });
    }

    async function loadCamComparison(container) {
        const fallback = container.querySelector('[data-cam-fallback]');
        const source = new URL(fallback.querySelector('a').href);
        source.search = '';
        source.hash = '';
        container.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(source, {mode: 'same-origin'});
            if (!response.ok) return;

            const documentSource = new DOMParser().parseFromString(await response.text(), 'text/html');
            const main = documentSource.querySelector('main');
            const groups = main?.querySelectorAll(':scope > .source-group');
            const intro = main?.querySelector('.guide-section--annex');
            if (!intro || !groups?.length) return;

            const content = document.createDocumentFragment();
            content.append(...intro.querySelectorAll(':scope > p, :scope > .source-search, :scope > .source-jump'));
            for (const group of groups) {
                const heading = group.querySelector('h2');
                if (heading) {
                    const subheading = document.createElement('h4');
                    subheading.id = heading.id;
                    subheading.textContent = heading.textContent;
                    heading.replaceWith(subheading);
                }
                content.append(group);
            }
            content.append(...main.querySelectorAll(':scope > p'));
            fallback.replaceWith(content);
            enablePatternSearch(container);
            const hash = location.hash.slice(1);
            if (hash) {
                const target = document.getElementById(hash);
                if (target && container.contains(target)) target.scrollIntoView();
            }
        } catch {
            // The standalone comparison remains available if the content cannot be loaded.
        } finally {
            container.removeAttribute('aria-busy');
        }
    }

    const combined = document.querySelector('[data-foundations-cam]');
    if (combined) loadCamComparison(combined);
    else enablePatternSearch(document);
})();
