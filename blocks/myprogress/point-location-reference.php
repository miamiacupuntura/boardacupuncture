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
];
$data = require(__DIR__ . '/point-location-reference-data.php');
$points = $data['points'];
uksort($points, 'strnatcmp');
$references = [];
$patternsbychapter = [];
foreach ($data['patterns'] as $patternid => $pattern) {
    $patternsbychapter[$pattern['chapter']][$patternid] = $pattern[$language];
    foreach ($pattern['points'] as $code) {
        $references[$code][$patternid] = $pattern;
    }
}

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
.point-reference__filters { display: grid; grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr) minmax(0, 1.7fr);
    gap: .8rem; margin: 1.15rem 0 .5rem; }
.point-reference__filters > div { display: grid; gap: .32rem; }
.point-reference__filters label { margin: 0; font-weight: 650; }
.point-reference__filters input, .point-reference__filters select { min-height: 44px; width: 100%; padding: .5rem;
    border: 1px solid #849da5; border-radius: .4rem; background: #fff; color: #193a43; }
.point-reference__status { margin: .5rem 0 1rem; color: #4f6873; }
.point-reference__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .9rem; }
.point-reference__card { align-self: start; min-width: 0; padding: 1rem; border: 1px solid #c7d9de;
    border-radius: .7rem; background: #fff; }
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
    .point-reference__grid, .point-reference__filters { grid-template-columns: minmax(0, 1fr); }
}
</style>
<main class="point-reference" lang="<?php echo $language; ?>">
    <nav class="point-reference__nav" aria-label="Point Location">
        <a href="<?php echo $catalogurl->out(); ?>">← Point Location</a>
        <a href="<?php echo $alternateurl->out(); ?>" lang="<?php echo $spanish ? 'en' : 'es'; ?>"><?php
            echo $spanish ? 'English' : 'Español';
        ?></a>
    </nav>

    <header class="point-reference__intro">
        <h2><?php echo s($title); ?></h2>
        <p><?php echo $spanish
            ? 'Consulta la localización anatómica de los puntos y los patrones de Corazón y Pericardio en los que se mencionan.'
            : 'Look up point locations and the Heart and Pericardium patterns that cite them.'; ?></p>
    </header>

    <div class="point-reference__filters" id="point-reference-filters" hidden>
        <div>
            <label for="point-reference-query"><?php echo $spanish ? 'Buscar punto o patrón' : 'Find a point or pattern'; ?></label>
            <input id="point-reference-query" type="search" placeholder="PC6, Neiguan" autocomplete="off">
        </div>
        <div>
            <label for="point-reference-chapter"><?php echo $spanish ? 'Capítulo' : 'Chapter'; ?></label>
            <select id="point-reference-chapter">
                <option value=""><?php echo $spanish ? 'Todos' : 'All chapters'; ?></option>
                <?php foreach ($chapters as $number => [$name, $slug]): ?>
                    <option value="<?php echo $number; ?>"><?php echo s($number . ' · ' . $name); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="point-reference-pattern"><?php echo $spanish ? 'Patrón' : 'Pattern'; ?></label>
            <select id="point-reference-pattern">
                <option value=""><?php echo $spanish ? 'Todos los patrones' : 'All patterns'; ?></option>
                <?php foreach ($patternsbychapter as $number => $patterns): ?>
                    <optgroup label="<?php echo s($number . ' · ' . $chapters[$number][0]); ?>" data-chapter="<?php echo $number; ?>">
                        <?php foreach ($patterns as $patternid => $name): ?>
                            <option value="<?php echo $patternid; ?>"><?php echo s($name); ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <p class="point-reference__status" id="point-reference-count" role="status"
       data-one="<?php echo $spanish ? 'punto' : 'point'; ?>" data-many="<?php echo $spanish ? 'puntos' : 'points'; ?>">
        <?php echo count($points) . ($spanish ? ' puntos' : ' points'); ?>
    </p>
    <p id="point-reference-empty" hidden><?php echo $spanish ? 'No hay puntos con esos criterios.' : 'No points match those filters.'; ?></p>

    <div class="point-reference__grid">
        <?php foreach ($points as $code => $point): ?>
            <?php
            $pointpatterns = $references[$code];
            $searchtext = $code . ' ' . ($point['alias'] ?? '') . ' ' . $point['name'] . ' ' . $point[$language] . ' '
                . implode(' ', array_column($pointpatterns, $language));
            ?>
            <article class="point-reference__card" id="point-<?php echo s(strtolower($code)); ?>"
                     data-codes="<?php echo s(trim($code . ' ' . ($point['alias'] ?? ''))); ?>"
                     data-search="<?php echo s($searchtext); ?>">
                <h3><span class="point-reference__code"><?php echo s($code); ?></span><?php echo s($point['name']); ?></h3>
                <?php if (isset($point['alias'])): ?>
                    <p class="point-reference__alias"><?php echo s($point['alias']); ?></p>
                <?php endif; ?>
                <dl>
                    <dt><?php echo $spanish ? 'Localización anatómica' : 'Anatomical location'; ?></dt>
                    <dd><?php echo s($point[$language]); ?></dd>
                </dl>
                <details>
                    <summary><?php echo $spanish ? 'Patrones que lo mencionan' : 'Patterns that cite this point'; ?></summary>
                    <ul>
                        <?php foreach ($pointpatterns as $patternid => $pattern): ?>
                            <?php
                            $chapter = $pattern['chapter'];
                            $patternurl = new moodle_url('/study-guide/foundations/' . $chapters[$chapter][1] . $suffix . '.html');
                            $patternurl->set_anchor($pattern['anchor']);
                            ?>
                            <li data-chapter="<?php echo $chapter; ?>" data-pattern="<?php echo $patternid; ?>">
                                <a href="<?php echo $patternurl->out(); ?>"><?php echo s($chapter . ' · ' . $pattern[$language]); ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            </article>
        <?php endforeach; ?>
    </div>

    <p class="point-reference__sources"><?php echo $spanish
        ? 'Los cun son medidas proporcionales del cuerpo. Las asociaciones se basan en las listas de puntos de los capítulos 32 y 33 de Giovanni Maciocia, The Foundations of Chinese Medicine.'
        : 'Cun are proportional body measurements. Associations are drawn from the point lists in chapters 32 and 33 of Giovanni Maciocia’s The Foundations of Chinese Medicine.'; ?></p>
</main>
<script>
(() => {
    const filters = document.getElementById('point-reference-filters');
    const query = document.getElementById('point-reference-query');
    const chapter = document.getElementById('point-reference-chapter');
    const pattern = document.getElementById('point-reference-pattern');
    const allPatterns = pattern.options[0];
    const patternGroups = Array.from(pattern.querySelectorAll('optgroup'));
    const count = document.getElementById('point-reference-count');
    const empty = document.getElementById('point-reference-empty');
    const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .toLowerCase().replace(/[.\-–‑]/g, '').replace(/([a-z])\s+(\d)/g, '$1');
    const cards = Array.from(document.querySelectorAll('.point-reference__card'), element => ({
        element,
        text: normalize(element.dataset.search),
        codes: normalize(element.dataset.codes).split(' '),
        links: Array.from(element.querySelectorAll('li[data-pattern]')),
    }));
    function updatePatternOptions() {
        const selected = pattern.value;
        const groups = patternGroups.filter(group => !chapter.value || group.dataset.chapter === chapter.value);
        pattern.replaceChildren(allPatterns, ...groups);
        pattern.value = Array.from(pattern.options).some(option => option.value === selected) ? selected : '';
    }
    function filter() {
        const words = normalize(query.value).trim().split(/\s+/).filter(Boolean);
        let visible = 0;
        for (const card of cards) {
            let hasPattern = false;
            for (const link of card.links) {
                const matchesPattern = (!chapter.value || link.dataset.chapter === chapter.value)
                    && (!pattern.value || link.dataset.pattern === pattern.value);
                link.hidden = !matchesPattern;
                hasPattern ||= matchesPattern;
            }
            const matches = hasPattern
                && words.every(word => /^[a-z]+\d+$/.test(word) ? card.codes.includes(word) : card.text.includes(word));
            card.element.hidden = !matches;
            visible += Number(matches);
        }
        empty.hidden = visible > 0;
        count.textContent = visible + ' ' + (visible === 1 ? count.dataset.one : count.dataset.many);
    }
    query.addEventListener('input', filter);
    chapter.addEventListener('change', () => {
        updatePatternOptions();
        filter();
    });
    pattern.addEventListener('change', filter);
    updatePatternOptions();
    filters.hidden = false;
    filter();
})();
</script>
<?php
echo $OUTPUT->footer();
