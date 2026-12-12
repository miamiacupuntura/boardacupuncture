<?php
// This file is part of Moodle - http://moodle.org/.

require_once(__DIR__ . '/../../config.php');

require_login();

$route = '/blocks/myprogress/point-location-reference.php';
$requestedlang = optional_param('lang', current_language(), PARAM_ALPHANUMEXT);
$spanish = preg_match('/^es(?:[_-]|$)/i', $requestedlang) === 1;
$language = $spanish ? 'es' : 'en';
$suffix = $spanish ? '-es' : '';
$title = $spanish ? 'Puntos por patrón' : 'Points by Pattern';
$catalogurl = new moodle_url('/blocks/myprogress/study-guide.php', ['area' => 'pointlocation']);
$alternateurl = new moodle_url($route, ['lang' => $spanish ? 'en' : 'es']);
$chapters = [
    32 => [$spanish ? 'Corazón' : 'Heart', 'heart-patterns'],
    33 => [$spanish ? 'Pericardio' : 'Pericardium', 'pericardium-patterns'],
    34 => [$spanish ? 'Hígado' : 'Liver', 'liver-patterns'],
    35 => [$spanish ? 'Pulmón' : 'Lungs', 'lung-patterns'],
    36 => [$spanish ? 'Bazo' : 'Spleen', 'spleen-patterns'],
    37 => [$spanish ? 'Riñón' : 'Kidneys', 'kidney-patterns'],
    38 => [$spanish ? 'Estómago' : 'Stomach', 'stomach-patterns'],
    39 => [$spanish ? 'Intestino Delgado' : 'Small Intestine', 'small-intestine-patterns'],
    40 => [$spanish ? 'Intestino Grueso' : 'Large Intestine', 'large-intestine-patterns'],
    41 => [$spanish ? 'Vesícula Biliar' : 'Gall Bladder', 'gallbladder-patterns'],
    42 => [$spanish ? 'Vejiga' : 'Bladder', 'bladder-patterns'],
    43 => [$spanish ? 'Factores patógenos' : 'Pathogenic factors', 'pathogenic-factors-patterns'],
    44 => [$spanish ? 'Seis Etapas' : 'Six Stages', 'six-stages-patterns'],
    45 => [$spanish ? 'Cuatro Niveles' : 'Four Levels', 'four-levels-patterns'],
    46 => [$spanish ? 'Tres Jiao' : 'Three Burners', 'three-burners-patterns'],
];
$data = require(__DIR__ . '/point-location-reference-data.php');
$points = $data['points'];
uksort($points, 'strnatcmp');
$references = [];
foreach ($data['patterns'] as $pattern) {
    $codes = $pattern['points'];
    foreach ($pattern['variants'] ?? [] as $variant) {
        $codes = array_merge($codes, $variant['points']);
    }
    foreach (array_unique($codes) as $code) {
        $references[$code][] = $pattern;
    }
}
$chapterreferences = [];
$chaptermentions = [];
foreach ($data['chapterreferences'] ?? [] as $slug => $reference) {
    if (!empty($reference['flashcards'])) {
        $url = new moodle_url('/blocks/myprogress/study-guide.php', [
            'area' => 'foundations', 'view' => 'flashcards', 'chapter' => $slug, 'lang' => $language,
        ]);
    } else {
        $url = new moodle_url('/study-guide/foundations/' . $slug . $suffix . '.html');
        $url->set_anchor($reference['anchor']);
    }
    $chapterreferences[] = [$reference[$language], $url, $reference['points']];
    foreach ($reference['points'] as $code) {
        $chaptermentions[$code][] = [$reference[$language], $url];
    }
}
$combinedurl = new moodle_url('/study-guide/foundations/heart-patterns' . $suffix . '.html');
$combinedurl->set_anchor('stasis');
$pointlinks = static function(array $codes) use ($points): string {
    natsort($codes);
    $links = '<ul class="point-reference__point-list" role="list">';
    foreach ($codes as $code) {
        $name = $points[$code]['name'];
        $label = s($code === $name ? $name : $code . ' · ' . $name);
        $links .= '<li><a class="point-reference__point-link" href="#point-' . s(strtolower($code)) . '"'
            . ' aria-label="' . $label . '" title="' . $label . '">' . s($code) . '</a></li>';
    }
    return $links . '</ul>';
};

$PAGE->set_url(new moodle_url($route, ['lang' => $language]));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title($title . ' | Point Location');
$PAGE->set_heading($title);

echo $OUTPUT->header();
?>
<style>
.point-reference { max-width: 1080px; margin: 28px auto 56px; padding: 0 16px; color: #203a47; }
.point-reference [hidden] { display: none !important; }
.point-reference__nav { display: flex; flex-wrap: wrap; gap: .7rem 1.3rem; margin-bottom: 1.1rem; }
.point-reference__intro { padding: clamp(18px, 3vw, 30px); background: #edf7f5; border: 1px solid #c8e2dc;
    border-top: 4px solid #0b766b; border-radius: 12px; }
.point-reference__intro h2 { margin: 0 0 .5rem; color: #193a43; font-size: clamp(1.6rem, 4vw, 2.2rem); }
.point-reference__intro p { margin: 0; max-width: 65ch; }
.point-reference__comparison, .point-reference__disclosure { margin-top: 1.4rem; }
.point-reference__disclosure > summary { padding: .75rem 1rem; border: 1px solid #c7d9de; border-radius: .5rem;
    background: #e6f4f0; color: #104f46; font-weight: 650; cursor: pointer; }
.point-reference__disclosure[open] > summary { margin-bottom: 1rem; }
.point-reference__control { display: grid; gap: .32rem; max-width: 25rem; margin: 0 0 .75rem; }
.point-reference__control label { margin: 0; font-weight: 650; }
.point-reference__control input, .point-reference__control select { min-height: 44px; width: 100%; padding: .5rem;
    border: 1px solid #849da5; border-radius: .4rem; background: #fff; color: #193a43; }
.point-reference__table { width: 100%; table-layout: fixed; border: 1px solid #c7d9de; border-collapse: collapse;
    background: #fff; }
.point-reference__table th, .point-reference__table td { padding: .7rem .8rem; text-align: start;
    vertical-align: middle; border-bottom: 1px solid #dce8eb; overflow-wrap: anywhere; }
.point-reference__table th:first-child { width: 35%; }
.point-reference__table thead { background: #e6f4f0; color: #104f46; }
.point-reference__table th[scope="row"] { font-weight: 650; }
.point-reference__point-list { display: flex; flex-wrap: wrap; gap: .3rem; margin: 0; padding: 0; list-style: none; }
.point-reference__point-note { margin: .35rem 0 0; font-size: .85rem; color: #4f6873; }
.point-reference__variant { margin-top: .55rem; }
.point-reference__variant p { margin: 0 0 .25rem; font-weight: 650; }
.point-reference__point-link { display: inline-flex; align-items: center; justify-content: center; min-height: 26px;
    padding: .08rem .35rem; border: 1px solid #c7ded9; border-radius: .3rem; background: #f3faf8;
    color: #104f46; font-size: .87rem; font-weight: 650; }
.point-reference__point-link:hover { background: #d8efea; color: #104f46; }
.point-reference__status { margin: .5rem 0 1rem; color: #4f6873; }
.point-reference__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .9rem; }
.point-reference__card { align-self: start; min-width: 0; padding: 1rem; border: 1px solid #c7d9de;
    border-radius: .7rem; background: #fff; scroll-margin-top: 5rem; }
.point-reference__card:target { border-color: #0b766b; box-shadow: 0 0 0 2px #a8dbcf; }
.point-reference__card h3 { margin: 0 0 .35rem; font-size: 1.17rem; line-height: 1.35; }
.point-reference__code { display: inline-block; margin-right: .35rem; color: #0a675d; }
.point-reference__alias { margin: 0 0 .45rem; font-size: .87rem; color: #4f6873; }
.point-reference__card dl { margin: .55rem 0 .8rem; }
.point-reference__card dd { margin: .2rem 0 0; }
.point-reference__card summary { padding: .5rem .65rem; border-radius: .35rem; background: #e6f4f0;
    color: #104f46; font-weight: 650; cursor: pointer; }
.point-reference__card ul { margin: .65rem 0 .15rem; padding-inline-start: 1.4rem; }
.point-reference__card li + li { margin-top: .35rem; }
.point-reference :focus-visible { outline: 2px solid #185e98; outline-offset: 3px; }
.point-reference__sources { margin: 1rem 0; font-size: .92rem; color: #4f6873; }
@media (max-width: 680px) {
    .point-reference__grid { grid-template-columns: minmax(0, 1fr); }
    .point-reference__table th:first-child { width: 43%; }
    .point-reference__table th, .point-reference__table td { padding: .5rem; }
}
</style>
<main class="point-reference" lang="<?php echo $language; ?>">
    <nav class="point-reference__nav" aria-label="Point Location">
        <a href="<?php echo $catalogurl->out(); ?>">← Point Location</a>
        <a id="point-reference-language" href="<?php echo $alternateurl->out(); ?>" lang="<?php echo $spanish ? 'en' : 'es'; ?>"><?php
            echo $spanish ? 'English' : 'Español';
        ?></a>
    </nav>

    <header class="point-reference__intro">
        <h2><?php echo s($title); ?></h2>
        <p><?php echo $spanish
            ? 'Compara los puntos de cada patrón. Selecciona un código para ver su localización anatómica.'
            : 'Compare the points for each pattern. Select a code to see its anatomical location.'; ?></p>
    </header>

    <section class="point-reference__comparison">
        <div class="point-reference__control" id="point-reference-organ-filter" hidden>
            <label for="point-reference-organ"><?php echo $spanish ? 'Órgano o tema' : 'Organ or topic'; ?></label>
            <select id="point-reference-organ" aria-controls="point-reference-comparison">
                <?php foreach ($chapters as $number => [$name, $slug]): ?>
                    <option value="<?php echo $number; ?>"><?php echo s($name); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <table class="point-reference__table" id="point-reference-comparison"
               aria-label="<?php echo $spanish ? 'Comparación de patrones y puntos' : 'Pattern and point comparison'; ?>">
            <thead>
                <tr>
                    <th scope="col"><?php echo $spanish ? 'Patrón' : 'Pattern'; ?></th>
                    <th scope="col"><?php echo $spanish ? 'Puntos asociados' : 'Associated points'; ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data['patterns'] as $patternid => $pattern): ?>
                    <tr data-organ="<?php echo $pattern['chapter']; ?>" data-pattern="<?php echo $patternid; ?>">
                        <th scope="row"><?php echo s($pattern[$language]); ?></th>
                        <td>
                            <?php echo $pointlinks($pattern['points']); ?>
                            <?php foreach ($pattern['variants'] ?? [] as $variant): ?>
                                <div class="point-reference__variant">
                                    <p><?php echo s($variant[$language]); ?></p>
                                    <?php echo $pointlinks($variant['points']); ?>
                                </div>
                            <?php endforeach; ?>
                            <?php if (isset($pattern['note'])): ?>
                                <p class="point-reference__point-note"><?php echo s($pattern['note'][$language]); ?></p>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="point-reference__status" id="point-reference-combined">
            <a href="<?php echo $combinedurl->out(); ?>"><?php echo $spanish ? 'Patrones combinados de Corazón' : 'Combined Heart patterns'; ?></a>
            <?php echo $spanish ? '· El capítulo remite a otros capítulos para su tratamiento.'
                : '· The chapter refers to other chapters for treatment.'; ?>
        </p>
    </section>

    <?php if ($chapterreferences): ?>
        <details class="point-reference__disclosure" id="point-reference-other-chapters">
            <summary><?php echo $spanish ? 'Puntos citados en otros capítulos de Foundations' : 'Points cited in other Foundations chapters'; ?></summary>
            <table class="point-reference__table">
                <thead>
                    <tr>
                        <th scope="col"><?php echo $spanish ? 'Capítulo' : 'Chapter'; ?></th>
                        <th scope="col"><?php echo $spanish ? 'Puntos citados' : 'Points cited'; ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($chapterreferences as [$label, $url, $codes]): ?>
                        <tr>
                            <th scope="row"><a href="<?php echo $url->out(); ?>"><?php echo s($label); ?></a></th>
                            <td><?php echo $pointlinks($codes); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </details>
    <?php endif; ?>

    <details class="point-reference__disclosure" id="point-reference-lookup">
        <summary><?php echo $spanish ? 'Fichas anatómicas' : 'Anatomical point reference'; ?></summary>
        <div class="point-reference__control" id="point-reference-filters" hidden>
            <label for="point-reference-query"><?php echo $spanish ? 'Buscar punto o patrón' : 'Find a point or pattern'; ?></label>
            <input id="point-reference-query" type="search" placeholder="PC6, Neiguan" autocomplete="off">
        </div>
        <p class="point-reference__status" id="point-reference-count" role="status"
           data-one="<?php echo $spanish ? 'punto' : 'point'; ?>" data-many="<?php echo $spanish ? 'puntos' : 'points'; ?>">
            <?php echo count($points) . ($spanish ? ' puntos' : ' points'); ?>
        </p>
        <p id="point-reference-empty" hidden><?php echo $spanish ? 'No hay puntos con esos criterios.' : 'No points match those filters.'; ?></p>

        <div class="point-reference__grid">
            <?php foreach ($points as $code => $point): ?>
                <?php
                $pointpatterns = $references[$code] ?? [];
                $pointchapters = $chaptermentions[$code] ?? [];
                $searchtext = $code . ' ' . ($point['alias'] ?? '') . ' ' . $point['name'] . ' ' . $point[$language] . ' '
                    . implode(' ', array_column($pointpatterns, $language)) . ' ' . implode(' ', array_column($pointchapters, 0));
                ?>
                <article class="point-reference__card" id="point-<?php echo s(strtolower($code)); ?>" tabindex="-1"
                         data-codes="<?php echo s(trim($code . ' ' . ($point['alias'] ?? ''))); ?>"
                         data-search="<?php echo s($searchtext); ?>">
                    <h3><span class="point-reference__code"><?php echo s($code); ?></span><?php
                        echo $code !== $point['name'] ? s($point['name']) : ''; ?></h3>
                    <?php if (isset($point['alias'])): ?>
                        <p class="point-reference__alias"><?php echo s($point['alias']); ?></p>
                    <?php endif; ?>
                    <dl>
                        <dt><?php echo $spanish ? 'Localización anatómica' : 'Anatomical location'; ?></dt>
                        <dd><?php echo s($point[$language]); ?></dd>
                    </dl>
                    <?php if ($pointpatterns): ?>
                        <details>
                            <summary><?php echo $spanish ? 'Patrones que lo mencionan' : 'Patterns that cite this point'; ?></summary>
                            <ul>
                                <?php foreach ($pointpatterns as $pattern): ?>
                                    <?php
                                    $chapter = $pattern['chapter'];
                                    $patternurl = new moodle_url('/study-guide/foundations/' . $chapters[$chapter][1] . $suffix . '.html');
                                    $patternurl->set_anchor($pattern['anchor']);
                                    ?>
                                    <li>
                                        <a href="<?php echo $patternurl->out(); ?>"><?php echo s($chapter . ' · ' . $pattern[$language]); ?></a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
                    <?php endif; ?>
                    <?php if ($pointchapters): ?>
                        <details>
                            <summary><?php echo $spanish ? 'Capítulos que lo citan' : 'Chapters that cite this point'; ?></summary>
                            <ul>
                                <?php foreach ($pointchapters as [$label, $url]): ?>
                                    <li><a href="<?php echo $url->out(); ?>"><?php echo s($label); ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </details>

    <p class="point-reference__sources"><?php echo $spanish
        ? 'Los cun son medidas proporcionales del cuerpo. Los puntos por patrón proceden de los capítulos de Corazón, Pericardio, Hígado, Pulmón, Bazo, Riñón, Estómago, Intestino Delgado, Intestino Grueso, Vesícula Biliar, Vejiga, Factores patógenos, Seis Etapas, Cuatro Niveles y Tres Jiao de Giovanni Maciocia, The Foundations of Chinese Medicine.'
        : 'Cun are proportional body measurements. Point lists come from the Heart, Pericardium, Liver, Lung, Spleen, Kidney, Stomach, Small Intestine, Large Intestine, Gall Bladder, Bladder, Pathogenic Factors, Six Stages, Four Levels and Three Burners chapters of Giovanni Maciocia’s The Foundations of Chinese Medicine.'; ?></p>
</main>
<script>
(() => {
    const filters = document.getElementById('point-reference-filters');
    const lookup = document.getElementById('point-reference-lookup');
    const query = document.getElementById('point-reference-query');
    const organ = document.getElementById('point-reference-organ');
    const comparison = document.getElementById('point-reference-comparison');
    const rows = Array.from(comparison.querySelectorAll('tr[data-organ]'));
    const combined = document.getElementById('point-reference-combined');
    const languageLink = document.getElementById('point-reference-language');
    const count = document.getElementById('point-reference-count');
    const empty = document.getElementById('point-reference-empty');
    const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .toLowerCase().replace(/[.\-–‑]/g, '').replace(/([a-z])\s+(\d)/g, '$1');
    const cards = Array.from(document.querySelectorAll('.point-reference__card'), element => ({
        element,
        text: normalize(element.dataset.search),
        codes: normalize(element.dataset.codes).split(' '),
    }));
    const incomingFilters = new URLSearchParams(window.location.search);
    const previousPattern = rows.find(row => row.dataset.pattern === incomingFilters.get('pattern'));
    organ.value = incomingFilters.get('organ') || previousPattern?.dataset.organ || organ.value;
    if (organ.selectedIndex === -1) {
        organ.selectedIndex = 0;
    }
    query.value = incomingFilters.get('q') || '';

    function updateLanguageLink() {
        const alternate = new URL(languageLink.href);
        alternate.searchParams.set('organ', organ.value);
        if (query.value) {
            alternate.searchParams.set('q', query.value);
        } else {
            alternate.searchParams.delete('q');
        }
        languageLink.href = alternate.href;
    }

    function filterComparison() {
        for (const row of rows) {
            row.hidden = row.dataset.organ !== organ.value;
        }
        combined.hidden = organ.value !== '32';
        updateLanguageLink();
    }

    function filterCards() {
        const words = normalize(query.value).split(/[\s,]+/).filter(Boolean);
        let visible = 0;
        for (const card of cards) {
            const matches = words.every(word => /^[a-z]+\d+$/.test(word) ? card.codes.includes(word) : card.text.includes(word));
            card.element.hidden = !matches;
            visible += Number(matches);
        }
        empty.hidden = visible > 0;
        count.textContent = visible + ' ' + (visible === 1 ? count.dataset.one : count.dataset.many);
        updateLanguageLink();
    }
    function revealCard(hash) {
        const card = document.getElementById(hash.slice(1));
        if (!card?.classList.contains('point-reference__card')) {
            return null;
        }
        lookup.open = true;
        if (card.hidden) {
            query.value = '';
            filterCards();
        }
        return card;
    }
    lookup.closest('main').addEventListener('click', event => {
        const link = event.target.closest('.point-reference__point-link');
        if (link) {
            revealCard(link.hash);
        }
    });
    organ.addEventListener('change', filterComparison);
    query.addEventListener('input', filterCards);
    document.getElementById('point-reference-organ-filter').hidden = false;
    filters.hidden = false;
    filterComparison();
    filterCards();
    const linkedCard = revealCard(window.location.hash);
    if (linkedCard) {
        requestAnimationFrame(() => linkedCard.scrollIntoView());
    }
})();
</script>
<?php
echo $OUTPUT->footer();
