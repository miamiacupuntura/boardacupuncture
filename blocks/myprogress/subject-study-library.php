<?php
// Study Guide library for the three modules that share the Herbology panel layout.

defined('MOODLE_INTERNAL') || die();

$spanish = optional_param('lang', 'en', PARAM_ALPHA) === 'es';
$language = $spanish ? 'es' : 'en';
$suffix = $spanish ? '-es' : '';
$label = static fn(string $english, string $translated): string => $spanish ? $translated : $english;
$route = '/blocks/myprogress/study-guide.php';
$pageurl = new moodle_url($route, ['area' => $areaid, 'view' => 'library', 'lang' => $language]);
$languageurl = clone $pageurl;
$languageurl->param('lang', $spanish ? 'en' : 'es');
$courseurl = static fn(int $id): moodle_url => new moodle_url('/course/view.php', ['id' => $id]);

$modules = [
    'pointlocation' => [
        'title' => $label('Acupuncture & Point Location', 'Acupuntura y localización de puntos'),
        'exam' => 34,
        'simulation' => 40,
        'notes' => $courseurl(94),
    ],
    'biomedicine' => [
        'title' => $label('Biomedicine', 'Biomedicina'),
        'exam' => 36,
        'simulation' => 42,
        'notes' => $courseurl(91),
        'games' => 84,
        'notescourse' => 91,
    ],
    'cleanneedle' => [
        'title' => $label('Clean Needle Techniques', 'Técnicas de aguja limpia'),
        'exam' => 113,
        'simulation' => 118,
        'notes' => new moodle_url('/blocks/menu/clean-needle-exam-key.php'),
        'games' => 119,
        'notescourse' => 120,
    ],
];
$module = $modules[$areaid];

$main = [];
foreach ($area['chapters'] as $chapter) {
    $url = new moodle_url($chapter['path']);
    if ($chapter['anchor'] !== '') {
        $url->set_anchor($chapter['anchor']);
    }
    $main[] = [$chapter['title'], $chapter['description'], $url];
}
$comparison = [];
$secondary = [[
    $label('Exam Key', 'Material de referencia del examen'),
    '',
    $module['notes'],
]];
$practice = [];
$quiz = [];
$mock = [];

if ($areaid === 'pointlocation') {
    $pathways = '/study-guide/channel-pathways/index.html';
    $safety = '/study-guide/point-contraindications/index.html';
    $comparison[] = [
        $label('Regional risk comparison', 'Comparación de riesgos por región'),
        '',
        new moodle_url($safety . '#objective-11'),
    ];
    $secondary[] = [
        $label('Points by Pattern', 'Puntos por patrón'),
        '',
        new moodle_url('/blocks/myprogress/point-location-reference.php', ['lang' => $language]),
    ];
    $secondary[] = [
        $label('Acupuncture & Point Location Board Guideline', 'Guía del Board de acupuntura y localización de puntos'),
        '',
        new moodle_url("/study-guide/guidelines/acupuncture-point-location{$suffix}.html", ['return' => $pageurl->out(false)]),
    ];
    $practice = [
        [$label('Channel Pathway Flashcards', 'Tarjetas de recorridos de canales'), '',
            new moodle_url($pathways . '#pathway-flashcards')],
        [$label('Point Contraindications Flashcards', 'Tarjetas de contraindicaciones de puntos'), '',
            new moodle_url($safety . '#flashcards')],
    ];
    $quiz[] = [
        $label('Point Contraindications Quick Check', 'Evaluación breve de contraindicaciones de puntos'),
        $label('12 review questions', '12 preguntas de repaso'),
        new moodle_url($safety . '#quick-check'),
    ];
    $mock[] = [
        $label('Channel Pathways Board Mock Exams', 'Simulacros de recorridos de canales'),
        '',
        new moodle_url($pathways . '#board-level-exam'),
    ];
} elseif ($areaid === 'biomedicine') {
    $main[] = [
        $label('Biomedicine Board Guideline', 'Guía del Board de Biomedicina'),
        $label('Core scope, study method and exam preparation', 'Temario, método de estudio y preparación para el examen'),
        new moodle_url("/study-guide/guidelines/biomedicine{$suffix}.html", ['return' => $pageurl->out(false)]),
    ];
} else {
    $main[] = [
        $label('Clean Needle Techniques Board resources', 'Recursos del Board de Técnicas de aguja limpia'),
        '',
        new moodle_url('/blocks/menu/board.php', ['board' => $areaid]),
    ];
}

if (isset($module['games'])) {
    $activities = ['practice' => [], 'quiz' => [], 'mock' => []];
    $activitytypes = ['quiz', 'scorm', 'h5pactivity', 'hvp', 'lesson', 'game', 'flashcard', 'hotpot', 'jclic'];
    $matchactivity = static function(string $name): ?string {
        $patterns = [
            'mock' => '/\b(?:mocks?|practice[\s-]+exams?|simulacros?)\b/iu',
            'quiz' => '/\b(?:quiz(?:zes)?|cuestionarios?|quick[\s-]+checks?|self[\s-]+checks?)\b/iu',
            'practice' => '/\b(?:practice|prácticas?|practicas?|flash[\s-]*cards?|tarjetas?|repaso|games?|juegos?)\b/iu',
        ];
        foreach ($patterns as $group => $pattern) {
            if (preg_match($pattern, $name)) {
                return $group;
            }
        }
        return null;
    };
    $plaintext = static fn(string $name): string => trim(html_entity_decode(strip_tags($name), ENT_QUOTES, 'UTF-8'));

    $courseids = [$module['exam'], $module['simulation'], $module['games'], $module['notescourse']];
    foreach ($DB->get_records_list('course', 'id', $courseids) as $course) {
        if (!$course->visible || !can_access_course($course, null, '', true)) {
            continue;
        }
        $modinfo = get_fast_modinfo($course);
        foreach ($modinfo->get_cms() as $cm) {
            if (!$cm->visible || !$cm->uservisible || !$cm->is_visible_on_course_page() || !$cm->url) {
                continue;
            }
            $interactive = in_array($cm->modname, $activitytypes, true);
            if (!$interactive && !in_array($cm->modname, ['page', 'url'], true)) {
                continue;
            }
            $name = $plaintext($cm->get_formatted_name());
            $group = $matchactivity($name);
            if ($group === null && $interactive) {
                $section = $cm->get_section_info();
                $group = $matchactivity($plaintext($section->name ?? ''));
                if ($group === null && ((int)$course->id === $module['games'] ||
                        in_array($cm->modname, ['game', 'flashcard'], true))) {
                    $group = 'practice';
                }
            }
            if ($group !== null) {
                $activities[$group][] = [$name, '', $cm->url];
            }
        }
    }
    $practice = $activities['practice'];
    $quiz = $activities['quiz'];
    $mock = $activities['mock'];
}

$groups = [
    'main' => [$label('Main Study Guide', 'Guía principal'), $main],
    'comparison' => [$label('Comparison', 'Comparaciones'), $comparison],
    'secondary' => [$label('Secondary Study Guide', 'Guía de estudio complementaria'), $secondary],
    'practice' => [$areaid === 'pointlocation'
        ? $label('Practice by Flash Card', 'Práctica con tarjetas')
        : $label('Practice', 'Práctica'), $practice],
    'quiz' => [$label('Quiz', 'Cuestionarios'), $quiz],
    'mock' => [$label('Mock Exam', 'Simulacros de examen'), $mock],
    'exams' => [$label('Exams', 'Exámenes'), [
        [$label('Open Board Exams', 'Abrir exámenes del Board'), '', $courseurl($module['exam'])],
    ]],
    'simulation' => [$label('Simulation', 'Simulación'), [
        [$label('Open Board Simulation', 'Abrir simulación del Board'), '', $courseurl($module['simulation'])],
    ]],
];

$title = $module['title'] . ' · ' . $label('Study Guide', 'Guía de estudio');
$PAGE->set_url($pageurl);
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title($title);
$PAGE->set_heading($title);

echo $OUTPUT->header();
?>
<style>
.module-library{max-width:1120px;margin:20px auto;padding:clamp(12px,2vw,24px);border:1px solid #b6d7d2;border-radius:14px;background:#f4faf9;color:#17364a;font-family:system-ui,sans-serif}
.module-library__header{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:18px}
.module-library__header h2{margin:0;font-size:clamp(1.25rem,2vw,1.6rem)}
.module-library__nav{display:flex;flex-wrap:wrap;gap:8px}
.module-library__nav a{padding:9px 13px;border:1px solid #c5d7e2;border-radius:8px;background:#fff;color:inherit;font-weight:700;text-decoration:none}
.module-library__grid{display:grid;grid-template-columns:minmax(0,1fr);gap:12px}
.module-library__panel{min-width:0;padding:15px;border:1px solid #b9d4e2;border-top:4px solid #087d75;border-radius:12px;background:#fff}
.module-library__panel[data-section="quiz"]{border-top-color:#7652a5}
.module-library__panel[data-section="exams"]{border-top-color:#2563eb}
.module-library__panel[data-section="simulation"]{border-top-color:#d75109}
.module-library__panel h3{margin:0 0 10px;font-size:1.05rem}
.module-library__panel h3:last-child{margin-bottom:0}
.module-library__panel ul{display:grid;gap:7px;margin:0;padding:0;list-style:none}
.module-library__resource{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:0 9px;padding:9px 10px;border:1px solid #c5d7e2;border-radius:8px;background:#f5f8fa;color:#17364a;overflow-wrap:anywhere;text-decoration:none}
.module-library__resource small{grid-column:1;color:#48637a;font-size:.88em}
.module-library__resource > span{grid-column:2;grid-row:1 / span 2;font-weight:700}
.module-library a:hover{border-color:#087d75;background:#eaf6f4;color:#075d56;text-decoration:none}
.module-library a:focus-visible{outline:2px solid #185cca;outline-offset:2px}
@media(min-width:761px){.module-library__grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
</style>
<main class="module-library" lang="<?php echo s($language); ?>" aria-labelledby="module-library-title">
    <header class="module-library__header">
        <h2 id="module-library-title"><?php echo s($title); ?></h2>
        <nav class="module-library__nav" aria-label="<?php echo s($label('Navigation', 'Navegación')); ?>">
            <a href="<?php echo $languageurl->out(); ?>" lang="<?php echo $spanish ? 'en' : 'es'; ?>">
                <?php echo $spanish ? 'English' : 'Español'; ?>
            </a>
            <a href="<?php echo (new moodle_url('/my/'))->out(); ?>"><?php echo s($label('Dashboard', 'Panel principal')); ?></a>
            <a href="<?php echo (new moodle_url('/study-guide/continuing-education.html'))->out(); ?>">
                <?php echo s($label('Continuing Education', 'Educación continua')); ?>
            </a>
        </nav>
    </header>
    <div class="module-library__grid">
        <?php foreach ($groups as $id => [$heading, $links]): ?>
            <?php if (!$links && in_array($id, ['practice', 'quiz', 'mock'], true)) { continue; } ?>
            <section class="module-library__panel" data-section="<?php echo s($id); ?>"
                     aria-labelledby="module-library-<?php echo s($id); ?>">
                <h3 id="module-library-<?php echo s($id); ?>"><?php echo s($heading); ?></h3>
                <?php if ($links): ?>
                    <ul>
                        <?php foreach ($links as [$name, $description, $url]): ?>
                            <li><a class="module-library__resource" href="<?php echo $url->out(); ?>">
                                <strong><?php echo s($name); ?></strong>
                                <?php if ($description !== ''): ?>
                                    <small><?php echo s($description); ?></small>
                                <?php endif; ?>
                                <span aria-hidden="true">›</span>
                            </a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
</main>
<?php
echo $OUTPUT->footer();
