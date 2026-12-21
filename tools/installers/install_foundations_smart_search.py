"""Install bilingual topic search and related study material for Foundations."""

import argparse
import json
import os
from pathlib import Path
import re
import shutil
import subprocess
import tempfile

from html.parser import HTMLParser


class ArticleParser(HTMLParser):
    """Collect searchable passages and section anchors from an existing guide article."""

    blocked = {'script', 'style', 'nav', 'header', 'footer'}
    headings = {'h1', 'h2', 'h3', 'h4'}
    paragraphs = {'p', 'li', 'td', 'dd', 'caption', 'summary'}

    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.in_main = False
        self.ignored = None
        self.active = None
        self.title = ''
        self.heading = ''
        self.anchor = ''
        self.passages = []

    def handle_starttag(self, tag, attrs):
        if tag == 'main':
            self.in_main = True
        if not self.in_main or self.ignored:
            return
        if tag in self.blocked:
            self.ignored = tag
            return
        if tag not in self.headings | self.paragraphs:
            return
        if self.active:
            self.finish_block()
        self.active = tag
        attrs = dict(attrs)
        self.block_anchor = attrs.get('id') or ''
        self.parts = []

    def handle_data(self, data):
        if self.in_main and not self.ignored and self.active:
            self.parts.append(data)

    def handle_endtag(self, tag):
        if tag == self.ignored:
            self.ignored = None
        elif tag == self.active:
            self.finish_block()
        elif tag == 'main':
            self.in_main = False

    def finish_block(self):
        value = ' '.join(''.join(self.parts).split())
        if self.active == 'h1':
            self.title = self.title or value
        elif self.active in self.headings:
            self.heading = value
            self.anchor = self.block_anchor or self.anchor
        elif len(value) >= 18:
            previous = self.passages[-1] if self.passages else None
            if previous and previous['heading'] == self.heading and previous['anchor'] == self.anchor and len(previous['text']) + len(value) <= 470:
                previous['text'] += ' ' + value
            else:
                self.passages.append({'heading': self.heading, 'anchor': self.anchor, 'text': value[:850]})
        self.active = None


def build_index(sources):
    articles = {}
    for folder in sources:
        for file in sorted(folder.glob('*.html')):
            if not re.fullmatch(r'[a-z0-9-]+\.html', file.name):
                continue
            lang = 'es' if file.stem.endswith('-es') else 'en'
            article = file.stem[:-3] if lang == 'es' else file.stem
            if lang in articles.get(article, {}):
                continue
            html = ArticleParser()
            try:
                html.feed(file.read_text(encoding='utf-8-sig'))
            except UnicodeError:
                continue
            if html.title and html.passages:
                articles.setdefault(article, {})[lang] = {
                    'title': html.title, 'file': file.name, 'passages': html.passages,
                }
    if not articles:
        raise SystemExit('No se encontraron las lecciones HTML de Foundations para construir el buscador.')
    encoded = json.dumps(articles, ensure_ascii=False, separators=(',', ':'))
    return (
        '<?php\ndefined("MOODLE_INTERNAL") || die();\n'
        "return json_decode(<<<'FOUNDATIONS_SEARCH_JSON'\n" + encoded +
        '\nFOUNDATIONS_SEARCH_JSON\n, true, 512, JSON_THROW_ON_ERROR);\n'
    )


FILES = {
    'foundations-smart-search-lib.php': r'''<?php
// Bilingual keyword and topic search for the Foundations Study Guide.

defined('MOODLE_INTERNAL') || die();

/** Normalize Unicode punctuation and Spanish accents for study-guide search. */
function block_myprogress_foundations_search_normalize(string $value): string {
    $value = strtr(core_text::strtolower($value), [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
    ]);
    return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value));
}

/** Search both languages and explain which matching passage led to each result. */
function block_myprogress_foundations_search(array $articles, string $query, string $language): array {
    $needle = block_myprogress_foundations_search_normalize($query);
    $stopwords = explode(' ', 'a an and are can how i in is of or to the with what which y o el la los las de del en un una al como que para con por');
    $tokens = array_values(array_unique(array_filter(explode(' ', $needle),
        static fn(string $token): bool => $token !== '' && !in_array($token, $stopwords, true))));
    if (!$tokens) {
        return [];
    }
    // Phrase equivalents bridge wording used in English and Spanish lectures.
    $synonyms = [
        ['dry cough', 'tos seca', 'cough without sputum', 'tos sin flema'],
        ['night sweats', 'night sweating', 'sudor nocturno', 'sudoracion nocturna'],
        ['weak pulse', 'pulso debil', 'faint pulse'],
        ['wiry pulse', 'pulso de cuerda', 'pulso tenso'],
        ['pale tongue', 'lengua palida'],
        ['red tongue', 'lengua roja'],
        ['shortness of breath', 'breathlessness', 'dyspnea', 'disnea', 'falta de aire'],
        ['insomnia', 'insomnio', 'difficulty sleeping', 'dificultad para dormir'],
        ['qi stagnation', 'estancamiento de qi', 'qi constraint'],
        ['blood stasis', 'blood stagnation', 'estasis de sangre', 'estancamiento de sangre'],
        ['yin deficiency', 'deficiencia de yin', 'insuficiencia de yin', 'yin xu'],
        ['qi deficiency', 'deficiencia de qi', 'insuficiencia de qi', 'qi xu'],
        ['dampness', 'damp', 'humedad'], ['phlegm', 'flema'], ['dryness', 'sequedad'],
        ['spleen', 'bazo'], ['lung', 'lungs', 'pulmon', 'pulmones'], ['kidney', 'kidneys', 'rinon', 'rinones'],
        ['liver', 'higado'], ['heart', 'corazon'], ['stomach', 'estomago'],
        ['five elements', 'five phases', 'cinco elementos', 'cinco fases'],
    ];
    $expanded = [];
    foreach ($synonyms as $equivalents) {
        foreach ($equivalents as $term) {
            if (strpos(" $needle ", " $term ") !== false) {
                $expanded[] = $equivalents;
                break;
            }
        }
    }
    $other = $language === 'es' ? 'en' : 'es';
    $scorepassage = static function(string $text) use ($needle, $tokens, $expanded): array {
        $text = ' ' . block_myprogress_foundations_search_normalize($text) . ' ';
        $hits = 0;
        foreach ($tokens as $token) {
            $hits += (int)(strpos($text, " $token ") !== false);
        }
        $matches = 0;
        foreach ($expanded as $group) {
            foreach ($group as $equivalent) {
                if (strpos($text, " $equivalent ") !== false) {
                    $matches++;
                    break;
                }
            }
        }
        $phrase = strpos($text, " $needle ") !== false;
        return [$hits * 3 + $matches * 6 + ($phrase ? 13 : 0), $hits, $matches];
    };

    $results = [];
    foreach ($articles as $id => $versions) {
        $entry = $versions[$language] ?? $versions[$other] ?? null;
        if (!$entry) {
            continue;
        }
        $best = null;
        foreach ([$language, $other] as $locale) {
            if (!isset($versions[$locale])) {
                continue;
            }
            $article = $versions[$locale];
            [$titlescore] = $scorepassage($article['title']);
            foreach ($article['passages'] as $index => $passage) {
                [$score, $hits, $matches] = $scorepassage($article['title'] . ' ' . $passage['heading'] . ' ' . $passage['text']);
                if (!$score || (count($tokens) > 2 && $hits < 2 && !$matches)) {
                    continue;
                }
                $rank = $score + $titlescore * 2 + ($locale === $language ? 1 : 0);
                if ($best === null || $rank > $best['rank']) {
                    $translated = $entry['passages'][$index] ?? null;
                    // An anchor used in both versions is a safer section match than translated paragraph order.
                    if ($locale !== $language && $entry['file'] !== $article['file']) {
                        $translated = null;
                        if ($passage['anchor'] !== '') {
                            foreach ($entry['passages'] as $candidate) {
                                if ($candidate['anchor'] === $passage['anchor']) {
                                    $translated = $candidate;
                                    break;
                                }
                            }
                        }
                    }
                    $best = [
                        'rank' => $rank, 'id' => $id, 'title' => $entry['title'], 'file' => $entry['file'],
                        'anchor' => $translated['anchor'] ?? '', 'heading' => $translated['heading'] ?? '',
                        'snippet' => $translated['text'] ?? ($entry['passages'][0]['text'] ?? ''),
                    ];
                }
            }
        }
        if ($best !== null) {
            $results[] = $best;
        }
    }
    usort($results, static fn(array $a, array $b): int => $b['rank'] <=> $a['rank'] ?: strcmp($a['title'], $b['title']));
    return $results;
}

/** Connect lecture contents with their corresponding review tools. */
function block_myprogress_foundations_related_topics(string $id): array {
    $base = preg_replace('/-summary$/D', '', $id);
    $topics = [];
    if (preg_match('/^(.+)-(patterns|functions)$/D', $base, $parts)
            && in_array($parts[1], ['heart', 'pericardium', 'liver', 'lung', 'spleen', 'kidney', 'stomach',
                'small-intestine', 'large-intestine', 'gallbladder', 'bladder'], true)) {
        [$unused, $organ, $kind] = $parts;
        $topics[] = [$organ . ($kind === 'patterns' ? '-functions' : '-patterns'), 'organ'];
        $topics[] = ['patterns-of-qi-blood-and-body-fluids', 'patterns'];
        $topics[] = ['diagnosis-by-observation', 'assessment'];
    } else if (str_starts_with($base, 'diagnosis-') || $base === 'four-examinations') {
        $topics = [['four-examinations', 'assessment'], ['eight-principles', 'patterns'],
            ['diagnosis-by-palpation', 'assessment'], ['diagnosis-by-interrogation', 'assessment']];
    } else if (str_contains($base, 'treatment')) {
        $topics = [['eight-principles', 'patterns'], ['pattern-identification-introduction', 'patterns'],
            ['four-examinations', 'assessment']];
    } else if (str_contains($base, 'qi') || str_contains($base, 'blood')) {
        $topics = [['qi-blood-body-fluids', 'foundation'], ['patterns-of-qi-blood-and-body-fluids', 'patterns'],
            ['qi-transformation', 'foundation'], ['pathology-of-the-qi-mechanism', 'patterns']];
    } else if (str_contains($base, 'patterns') || str_starts_with($base, 'pathology')) {
        $topics = [['eight-principles', 'patterns'], ['pathogenic-factors-patterns', 'patterns'],
            ['principles-of-treatment', 'planning'], ['four-examinations', 'assessment']];
    } else {
        $topics = [['vital-substances-summary', 'foundation'], ['eight-principles', 'patterns'],
            ['pattern-identification-introduction', 'patterns']];
    }
    $companion = $id === $base ? $base . '-summary' : $base;
    array_unshift($topics, [$companion, 'companion']);
    return array_values(array_filter($topics, static fn(array $choice): bool => $choice[0] !== $id));
}
''',
    'foundations-smart-study-tools.php': r'''<?php
// Study tools for the Foundations board.

require_once(__DIR__ . '/../../config.php');
require_login();
require_once(__DIR__ . '/foundations-smart-search-lib.php');

$spanish = preg_match('/^es(?:[_-]|$)/i', optional_param('lang', current_language(), PARAM_ALPHANUMEXT)) === 1;
$language = $spanish ? 'es' : 'en';
$t = static fn(string $en, string $es): string => $spanish ? $es : $en;
$route = '/blocks/myprogress/foundations-smart-study-tools.php';
$guide = static fn(string $view, array $params = [], string $anchor = ''): moodle_url =>
    new moodle_url('/blocks/myprogress/study-guide.php', ['area' => 'foundations', 'view' => $view, 'lang' => $language] + $params, $anchor);
$domains = [
    'assessment' => [
        'title' => $t('Patient Assessment Methods', 'Métodos de evaluación del paciente'),
        'steps' => [
            [$t('Review diagnostic methods', 'Repasar los métodos diagnósticos'),
                $t('Review observation, listening, questioning, and palpation.',
                    'Repasa la observación, la auscultación, el interrogatorio y la palpación.'),
                $guide('introduction', ['section' => 'diagnostic-foundations'])],
            [$t('Practice Domain I', 'Practicar el Dominio I'),
                $t('Use the four examination methods to distinguish relevant findings.',
                    'Usa los cuatro métodos de examen para distinguir los hallazgos relevantes.'),
                $guide('mock', [], 'foundations-domain-I')],
        ],
    ],
    'differentiation' => [
        'title' => $t('Pathomechanisms and Pattern Differentiation', 'Patomecanismos y diferenciación de patrones'),
        'steps' => [
            [$t('Review pattern identification', 'Repasar la identificación de patrones'),
                $t('Compare distinguishing findings before choosing a pattern.',
                    'Compara los hallazgos que distinguen los patrones antes de elegir uno.'),
                $guide('secondary', ['section' => 'pattern-identification'])],
            [$t('Practice Domain II', 'Practicar el Dominio II'),
                $t('Connect the findings to a pattern and its underlying mechanism.',
                    'Relaciona los hallazgos con un patrón y su patomecanismo.'),
                $guide('mock', [], 'foundations-domain-II')],
        ],
    ],
    'planning' => [
        'title' => $t('Treatment Planning', 'Planificación del tratamiento'),
        'steps' => [
            [$t('Review treatment principles', 'Repasar los principios de tratamiento'),
                $t('Review how to choose the treatment principle and prioritize the case.',
                    'Repasa cómo elegir el principio de tratamiento y ordenar las prioridades del caso.'),
                $guide('introduction', ['section' => 'treatment-principles'])],
            [$t('Practice Domain III', 'Practicar el Dominio III'),
                $t('Choose a treatment principle and decide how to assess progress.',
                    'Elige un principio de tratamiento y decide cómo evaluar el progreso.'),
                $guide('mock', [], 'foundations-domain-III')],
        ],
    ],
];
$domain = optional_param('domain', 'assessment', PARAM_ALPHA);
$domain = isset($domains[$domain]) ? $domain : 'assessment';
$query = trim(optional_param('q', '', PARAM_TEXT));
$query = core_text::substr($query, 0, 120);
$params = ['lang' => $language, 'domain' => $domain] + ($query !== '' ? ['q' => $query] : []);
$articles = require(__DIR__ . '/foundations-smart-search-index.php');
$results = $query !== '' ? block_myprogress_foundations_search($articles, $query, $language) : [];
$foundationsRoot = '/study-guide/foundations/';
$articleurl = static fn(array $entry): moodle_url =>
    new moodle_url($foundationsRoot . $entry['file'], [], $entry['anchor'] ?? '');
$relationship = [
    'organ' => $t('Function ↔ pattern', 'Función ↔ patrón'),
    'patterns' => $t('Pattern differentiation', 'Diferenciación de patrones'),
    'assessment' => $t('Clinical assessment', 'Evaluación clínica'),
    'planning' => $t('Treatment principles', 'Principios de tratamiento'),
    'foundation' => $t('Foundational concepts', 'Conceptos de Foundations'),
    'companion' => $t('Lecture or summary', 'Lección o resumen'),
];
$examples = $spanish ? ['tos seca', 'pulso débil', 'deficiencia de Yin'] : ['dry cough', 'weak pulse', 'Yin deficiency'];
$title = $t('Smart Study Tools · Foundations', 'Herramientas de estudio · Foundations');
$dashboard = new moodle_url('/my/', ['level' => 'board', 'lang' => $language], 'board-level-foundations');
$alternate = new moodle_url($route, array_replace($params, ['lang' => $spanish ? 'en' : 'es']));
$tools = [
    [
        $t('Zang Fu Pattern Comparison', 'Comparación de patrones Zang Fu'),
        $t('Compare clinical findings, tongue, and pulse by organ.',
            'Compara los hallazgos clínicos, la lengua y el pulso por órgano.'),
        $guide('comparison', [], 'zang-fu-patterns-tips'),
    ],
    [
        $t('Clinical Cases', 'Casos clínicos'),
        $t('Apply what you reviewed to patient scenarios.', 'Aplica lo que repasaste a casos de pacientes.'),
        $guide('quiz', [], 'foundations-clinical-cases'),
    ],
    [
        $t('Audio Review', 'Repaso en audio'),
        $t('Browse the audio catalog by topic.', 'Explora el catálogo de audios por tema.'),
        $guide('audio'),
    ],
    [
        $t('Exam Blueprint', 'Temario del examen'),
        $t('See the three domains and how much each counts on the exam.',
            'Consulta los tres dominios y el peso de cada uno en el examen.'),
        $guide('simulation', ['mode' => 'blueprint']),
    ],
];
if (is_readable(__DIR__ . '/foundations-study-score.php')) {
    $tools[] = [
        $t('My Study Score', 'Mi puntuación de estudio'),
        $t('See your domain results and what to review next.',
            'Consulta tus resultados por dominio y qué repasar después.'),
        new moodle_url('/blocks/myprogress/foundations-study-score.php', ['lang' => $language]),
    ];
}
if (is_readable(__DIR__ . '/../menu/foundations-board-history.php')) {
    $tools[] = [
        $t('Exam History', 'Historial de exámenes'),
        $t('Find your previous results and reopen activities.',
            'Consulta tus resultados anteriores y vuelve a abrir las actividades.'),
        new moodle_url('/blocks/menu/foundations-board-history.php', ['lang' => $language]),
    ];
}

$PAGE->set_url(new moodle_url($route, $params));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title($title);
$PAGE->set_heading($title);
echo $OUTPUT->header();
?>
<style>
.foundations-tools{max-width:1050px;margin:1.5rem auto;color:#12314a}
.foundations-tools__nav,.foundations-tools__choices{display:flex;flex-wrap:wrap;gap:.55rem;margin:0 0 1rem}
.foundations-tools__nav a,.foundations-tools__choices a{border:1px solid #acc9d5;background:#fff;color:#075d54;padding:.5rem .7rem;border-radius:8px;font-weight:650}
.foundations-tools__choices a[aria-current]{background:#0b7165;color:#fff}
.foundations-tools__panel{background:#fff;border:1px solid #c8dedf;border-top:4px solid #087b70;border-radius:12px;padding:clamp(.9rem,3vw,1.4rem);margin-bottom:1rem}
.foundations-tools__panel h2{color:inherit;font-size:clamp(1.3rem,3vw,1.7rem);margin:0 0 .75rem}
.foundations-tools__panel h3{color:inherit;font-size:1.04rem;margin:0 0 .65rem}
.foundations-tools__grid{list-style:none;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.65rem;margin:0;padding:0}
.foundations-tools__grid a{display:flex;align-items:start;justify-content:space-between;gap:.65rem;height:100%;border:1px solid #c8dbe4;border-radius:8px;background:#f4f8fa;color:inherit;padding:.75rem;text-decoration:none}
.foundations-tools__grid a:hover{background:#e8f5f1;border-color:#82b8b0}
.foundations-tools__grid small{display:block;margin-top:.3rem;color:#405d73;line-height:1.45}
.foundations-tools__search label{display:block;font-weight:700;margin-bottom:.45rem}
.foundations-tools__search-row{display:flex;gap:.55rem;flex-wrap:wrap}
.foundations-tools__search-row input{flex:1 1 15rem;min-width:0;max-width:100%;padding:.6rem .7rem;border:1px solid #9dbecc;border-radius:8px}
.foundations-tools__search-row button{background:#0b7165;color:#fff;border:0;border-radius:8px;padding:.55rem .85rem;font-weight:700}
.foundations-tools__examples{display:flex;gap:.65rem;flex-wrap:wrap;margin:.65rem 0 0}
.foundations-tools__results{list-style:none;padding:0;margin:0;display:grid;gap:.7rem}
.foundations-tools__result{padding:.8rem;border:1px solid #c8dbe4;border-radius:8px}
.foundations-tools__result h3{font-size:1.13rem;margin:0 0 .35rem}
.foundations-tools__result p{margin:.35rem 0}
.foundations-tools__related{margin-top:.55rem;display:flex;gap:.45rem .85rem;flex-wrap:wrap}
.foundations-tools__related a{font-size:.9rem}
.foundations-tools__related small{color:#405d73}
.foundations-tools details > summary{font-weight:720;cursor:pointer;font-size:1.13rem}
.foundations-tools details[open] > summary{margin-bottom:.85rem}
.foundations-tools a:focus-visible{outline:2px solid #086e64;outline-offset:2px}
@media(max-width:600px){.foundations-tools__grid{grid-template-columns:minmax(0,1fr)}}
</style>
<section class="foundations-tools" lang="<?php echo s($language); ?>" aria-label="<?php echo s($title); ?>">
    <nav class="foundations-tools__nav" aria-label="<?php echo $t('Navigation', 'Navegación'); ?>">
        <a href="<?php echo $dashboard->out(); ?>">← <?php echo $t('Dashboard', 'Panel principal'); ?></a>
        <a href="<?php echo $alternate->out(); ?>" hreflang="<?php echo $spanish ? 'en' : 'es'; ?>"><?php echo $t('Español', 'English'); ?></a>
    </nav>
    <section class="foundations-tools__panel" aria-labelledby="foundations-search-title">
        <h2 id="foundations-search-title"><?php echo $t('Find a Topic and Its Connections', 'Encuentra un tema y sus conexiones'); ?></h2>
        <form class="foundations-tools__search" action="<?php echo (new moodle_url($route))->out(); ?>" method="get">
            <input type="hidden" name="lang" value="<?php echo s($language); ?>">
            <label for="foundations-topic-query"><?php echo $t('Enter a symptom, finding, pattern, or concept', 'Escribe un síntoma, hallazgo, patrón o concepto'); ?></label>
            <div class="foundations-tools__search-row">
                <input id="foundations-topic-query" type="search" name="q" maxlength="120" value="<?php echo s($query); ?>" required>
                <button type="submit"><?php echo $t('Search Foundations', 'Buscar en Foundations'); ?></button>
            </div>
        </form>
        <div class="foundations-tools__examples">
            <?php foreach ($examples as $example): ?>
                <a href="<?php echo (new moodle_url($route, array_replace($params, ['q' => $example])))->out(); ?>"><?php
                    echo s($example); ?></a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php if ($query !== ''): ?>
        <section class="foundations-tools__panel" aria-labelledby="foundations-search-results">
            <h2 id="foundations-search-results"><?php echo $t('Study Guide Results', 'Resultados de la guía de estudio'); ?></h2>
            <?php if (!$results): ?>
                <p><?php echo $t('No matching passages. Try a shorter term, a symptom, or an organ name.',
                    'No hay pasajes coincidentes. Prueba un término más corto, un síntoma o el nombre de un órgano.'); ?></p>
            <?php else: ?>
                <p><?php echo $t('Showing', 'Mostrando') . ' ' . min(count($results), 12) . ' ' . $t('of', 'de') . ' ' . count($results); ?></p>
                <ul class="foundations-tools__results">
                    <?php foreach (array_slice($results, 0, 12) as $item): ?>
                        <li class="foundations-tools__result">
                            <h3><a href="<?php echo $articleurl($item)->out(); ?>"><?php echo s($item['title']); ?></a></h3>
                            <?php if ($item['heading']): ?><strong><?php echo s($item['heading']); ?></strong><?php endif; ?>
                            <?php $excerpt = core_text::substr($item['snippet'], 0, 245); ?>
                            <?php if ($excerpt !== ''): ?>
                                <p><?php echo s($excerpt . (core_text::strlen($item['snippet']) > 245 ? '…' : '')); ?></p>
                            <?php endif; ?>
                            <div class="foundations-tools__related">
                                <?php $count = 0;
                                foreach (block_myprogress_foundations_related_topics($item['id']) as [$related, $reason]):
                                    $entry = $articles[$related][$language] ?? null;
                                    if (!$entry || $entry['file'] === $item['file'] || $count >= 3) {
                                        continue;
                                    }
                                    $count++;
                                    ?>
                                    <a href="<?php echo $articleurl($entry)->out(); ?>">
                                        <small><?php echo s($relationship[$reason]); ?> · </small><?php echo s($entry['title']); ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <details class="foundations-tools__panel" aria-labelledby="foundations-study-plan-title"<?php if ($query === '' && isset($_GET['domain'])) { echo ' open'; } ?>>
        <summary id="foundations-study-plan-title"><?php echo $t('Study by Domain', 'Estudia por dominio'); ?></summary>
        <nav class="foundations-tools__choices" aria-label="<?php echo $t('Choose a domain', 'Elige un dominio'); ?>">
            <?php foreach ($domains as $key => $item): ?>
                <a href="<?php echo (new moodle_url($route, array_replace($params, ['domain' => $key]), 'study-plan'))->out(); ?>"
                   <?php if ($domain === $key) { echo 'aria-current="page"'; } ?>><?php echo s($item['title']); ?></a>
            <?php endforeach; ?>
        </nav>
        <ul class="foundations-tools__grid">
            <?php foreach ($domains[$domain]['steps'] as [$label, $description, $url]): ?>
                <li><a href="<?php echo $url->out(); ?>">
                    <span><strong><?php echo s($label); ?></strong><small><?php echo s($description); ?></small></span>
                    <span aria-hidden="true">›</span>
                </a></li>
            <?php endforeach; ?>
        </ul>
    </details>
    <details class="foundations-tools__panel" aria-labelledby="foundations-tools-title">
        <summary id="foundations-tools-title"><?php echo $t('Practice and Progress', 'Práctica y progreso'); ?></summary>
        <ul class="foundations-tools__grid">
            <?php foreach ($tools as [$label, $description, $url]): ?>
                <li><a href="<?php echo $url->out(); ?>">
                    <span><strong><?php echo s($label); ?></strong><small><?php echo s($description); ?></small></span>
                    <span aria-hidden="true">›</span>
                </a></li>
            <?php endforeach; ?>
        </ul>
    </details>
</section>
<?php
echo $OUTPUT->footer();
''',
}


def install(moodle, backup_root, roots):
    folder = moodle / 'blocks/myprogress'
    current = folder / 'foundations-smart-study-tools.php'
    if not current.exists() or b'foundations-study-plan-title' not in current.read_bytes():
        raise SystemExit('El panel de Smart Study Tools de Foundations debe estar instalado primero.')
    index = build_index(roots)
    index_path = folder / 'foundations-smart-search-index.php'
    contents = {index_path: index.encode()}
    contents.update({folder / name: body.encode() for name, body in FILES.items()})
    changes = {path: content for path, content in contents.items() if not path.exists() or path.read_bytes() != content}
    if not changes:
        print('El buscador de Foundations ya está actualizado.')
        return
    with tempfile.TemporaryDirectory(dir=folder) as temporary:
        drafts = {}
        backup = Path(tempfile.mkdtemp(prefix='foundations-smart-search-', dir=backup_root))
        for path, content in changes.items():
            draft = Path(temporary) / path.name
            draft.write_bytes(content)
            source = path if path.is_file() else current
            info = source.stat()
            os.chown(draft, info.st_uid, info.st_gid)
            shutil.copymode(source, draft)
            subprocess.run(['php', '-l', str(draft)], check=True)
            if path.is_file():
                shutil.copy2(path, backup / path.name)
            drafts[path] = draft
        completed = []
        try:
            for path, draft in drafts.items():
                os.replace(draft, path)
                completed.append(path)
        except OSError:
            for path in reversed(completed):
                original = backup / path.name
                if original.is_file():
                    shutil.copy2(original, path)
                else:
                    path.unlink()
            raise
    print(f'Buscador de Foundations instalado. Respaldo en {backup}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--moodle', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups'))
    parser.add_argument('--guide', type=Path)
    args = parser.parse_args()
    roots = [args.guide / 'foundations'] if args.guide else [
        Path('/var/www/acupuncturetests-study-guide/current/foundations'),
        args.moodle / 'study-guide/foundations',
    ]
    install(args.moodle.resolve(), args.backups.resolve(), roots)
