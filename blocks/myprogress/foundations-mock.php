<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/foundations-question-drafts.php');

// NCBAHM Foundations of Oriental Medicine Content Outline, effective September 1, 2026.
$domains = [
    [
        'title' => $spanish ? 'Métodos de evaluación del paciente' : 'Patient Assessment Methods',
        'weight' => 28,
        'categories' => [
            [
                'id' => 'observation',
                'title' => $spanish ? 'Observación (Wang)' : 'Observation (Wang)',
                'weight' => 6,
                'scope' => $spanish ? 'Shen, aspecto, lengua, movimiento y excreciones.'
                    : 'Shen, appearance, tongue, movement and excretions.',
            ],
            [
                'id' => 'listening-and-smelling',
                'title' => $spanish ? 'Auscultación y olfacción (Wen)' : 'Auscultation and Olfaction (Wen)',
                'weight' => 3,
                'scope' => $spanish ? 'Respiración, voz, habla y olores.' : 'Breathing sounds, voice, speech and odors.',
            ],
            [
                'id' => 'inquiry',
                'title' => $spanish ? 'Interrogatorio (Wen)' : 'Inquiry (Wen)',
                'weight' => 10,
                'scope' => $spanish ? 'Motivo de consulta, Diez Preguntas, etiología y antecedentes.'
                    : 'Chief complaint, Ten Questions, etiology and health history.',
            ],
            [
                'id' => 'palpation',
                'title' => $spanish ? 'Palpación (Qie)' : 'Palpation (Qie)',
                'weight' => 9,
                'scope' => $spanish ? 'Pulso radial y palpación del cuerpo y los canales.'
                    : 'Radial pulse and palpation of the body and channels.',
            ],
        ],
    ],
    [
        'title' => $spanish ? 'Mecanismos patológicos y diferenciación de patrones'
            : 'Pathomechanisms and Pattern Differentiation',
        'weight' => 38,
        'categories' => [[
            'id' => 'pattern-differentiation',
            'title' => $spanish ? 'Interpretación de hallazgos y diferenciación' : 'Interpretation and Pattern Differentiation',
            'scope' => $spanish ? 'Yin y Yang, Cinco Elementos, Ocho Principios, Qi, Sangre y Líquidos Orgánicos, '
                . 'canales, Zang Fu, Seis Etapas, Cuatro Niveles, San Jiao, etiología y reloj de los órganos.'
                : 'Yin and Yang, Five Elements, Eight Principles, Qi, Blood and Body Fluids, channels, Zang Fu, '
                . 'Six Stages, Four Levels, Triple Burner, etiology and the Chinese organ clock.',
        ]],
    ],
    [
        'title' => $spanish ? 'Planificación del tratamiento' : 'Treatment Planning',
        'weight' => 34,
        'categories' => [[
            'id' => 'treatment-planning',
            'title' => $spanish ? 'Principios, prioridades y seguimiento' : 'Principles, Priorities and Follow-up',
            'scope' => $spanish ? 'Principios de tratamiento, raíz y manifestación, ajustes del plan, '
                . 'comunicación con el paciente, autocuidado y alimentación.'
                : 'Treatment principles, root and branch, plan adjustments, patient communication, self-care and diet.',
        ]],
    ],
];

$title = $spanish ? 'Exámenes de práctica' : 'Mock Exam';
$route = '/blocks/myprogress/study-guide.php';
$params = ['area' => 'foundations', 'view' => 'mock', 'lang' => $language];
$mockurl = new moodle_url($route, $params);
$libraryurl = new moodle_url($route, array_replace($params, ['view' => 'library']));
$libraryurl->set_anchor('foundations-mock');
$languageurl = new moodle_url($route, array_replace($params, ['lang' => $spanish ? 'en' : 'es']));
$guidelineurl = new moodle_url("/study-guide/guidelines/foundations{$suffix}.html");
$sizes = [5, 10, 15, 25, 50, 75, 100];
$pool = block_myprogress_foundations_mock_pool($CFG->dataroot . '/foundations-question-drafts');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    $category = required_param('category', PARAM_ALPHANUMEXT);
    $size = required_param('size', PARAM_INT);
    if (!isset($pool[$category]) || $size < 1 || $size > 100 || $size > count($pool[$category])) {
        redirect($mockurl, $spanish ? 'La cantidad seleccionada ya no está disponible.' : 'The selected size is no longer available.',
            null, \core\output\notification::NOTIFY_INFO);
    }
    $questions = $pool[$category];
    shuffle($questions);
    $mockid = bin2hex(random_bytes(12));
    $SESSION->foundations_mock_runs = array_slice($SESSION->foundations_mock_runs ?? [], -2, null, true);
    $SESSION->foundations_mock_runs[$mockid] = ['questions' => array_slice($questions, 0, $size)];
    redirect(new moodle_url('/blocks/myprogress/foundations-exam-one.php', ['lang' => $language, 'mock' => $mockid]));
}

$PAGE->set_url($mockurl);
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title($title);
$PAGE->set_heading($title);
echo $OUTPUT->header();
?>
<style>
.foundations-mock{max-width:900px;margin:0 auto;padding:24px 0;color:#132e46}
.foundations-mock__nav{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.foundations-mock__nav a{padding:6px 12px;border:1px solid #b9ccdd;border-radius:7px;background:#fff;font-weight:600}
.foundations-mock__nav a[hreflang]{border-radius:999px;border-color:#f47f2a;color:#93410b}
.foundations-mock__panel{padding:18px;border:1px solid #c5d6e6;border-radius:12px;background:#fff;box-shadow:0 3px 14px #132e460d}
.foundations-mock__panel h2{font-size:1.35rem;margin:0 0 12px}
.foundations-mock__panel details{margin-bottom:18px}
.foundations-mock__panel summary{cursor:pointer;width:fit-content}
.foundations-mock__panel details p{margin:6px 0 0}
.foundations-mock__domains{display:grid;gap:18px}
.foundations-mock__group{display:flex;flex-direction:column}
.foundations-mock__group .foundations-mock__grid{flex:1}
.foundations-mock__group h3{font-size:1rem;margin:0 0 8px}
.foundations-mock__weight{display:inline-block;background:#ede7fb;color:#4d308c;border-radius:999px;padding:2px 8px;font-size:.82rem;font-weight:700;white-space:nowrap}
.foundations-mock__grid{display:grid;gap:10px}
.foundations-mock__card{min-width:0;display:flex;flex-direction:column;padding:12px 14px;border:1px solid #d9cef1;border-top:3px solid #7147cf;border-radius:8px;background:#f9f7fc}
.foundations-mock__card h4{font-size:.98rem;margin:0 0 4px}
.foundations-mock__scope{margin:0 0 8px}
.foundations-mock__count{font-size:.83rem;color:#516078;margin:auto 0 0}
.foundations-mock__sizes{display:flex;flex-wrap:wrap;gap:5px;margin-top:8px;padding-top:8px;border-top:1px solid #ddd4ed}
.foundations-mock__sizes button{min-width:29px;min-height:29px;padding:2px 5px;color:#615776;background:#f1edf8;border:1px solid #d5cae7;border-radius:5px;font-size:.82rem}
.foundations-mock__sizes button:not(:disabled){color:#fff;background:#6940bc;border-color:#6940bc;cursor:pointer}
.foundations-mock a:focus-visible,.foundations-mock summary:focus-visible{outline:2px solid #7147cf;outline-offset:3px}
@media(min-width:700px){
    .foundations-mock__domains,.foundations-mock__grid--two-columns{grid-template-columns:repeat(2,minmax(0,1fr))}
    .foundations-mock__group:first-child{grid-column:1/-1}
    .foundations-mock__group:not(:first-child){
        display:grid;
        grid-row:span 2;
        grid-template-rows:subgrid;
        row-gap:0;
    }
}
</style>
<section class="foundations-mock" lang="<?php echo s($language); ?>" aria-labelledby="foundations-mock-title">
    <nav class="foundations-mock__nav" aria-label="<?php echo $spanish ? 'Navegación' : 'Navigation'; ?>">
        <a href="<?php echo $libraryurl->out(); ?>"><?php echo $spanish ? '← Guía de estudio' : '← Study Guide'; ?></a>
        <a href="<?php echo $languageurl->out(); ?>" hreflang="<?php echo $spanish ? 'en' : 'es'; ?>"
           lang="<?php echo $spanish ? 'en' : 'es'; ?>"><?php echo $spanish ? 'English' : 'Español'; ?></a>
    </nav>
    <div class="foundations-mock__panel">
        <h2 id="foundations-mock-title"><?php echo $spanish ? 'Elige una categoría' : 'Choose a category'; ?></h2>
        <details>
            <summary><?php echo $spanish ? 'Detalles del banco de preguntas' : 'Question bank details'; ?></summary>
            <p><?php echo $spanish
                ? 'Los porcentajes indican el peso de cada tema en el examen oficial. Las cantidades se habilitarán '
                    . 'cuando haya suficientes preguntas publicadas en cada categoría.'
                : 'Percentages show each topic’s weight on the official exam. Exam sizes become available '
                    . 'when each category has enough published questions.'; ?></p>
            <p><a href="<?php echo $guidelineurl->out(); ?>"><?php
                echo $spanish ? 'Consultar el temario de Foundations (NCBAHM)' : 'View the Foundations exam outline (NCBAHM)'; ?></a></p>
        </details>
        <div class="foundations-mock__domains">
            <?php foreach ($domains as $index => $domain): ?>
                <?php $number = ['I', 'II', 'III'][$index]; ?>
                <section class="foundations-mock__group" aria-labelledby="foundations-domain-<?php echo $number; ?>">
                    <h3 id="foundations-domain-<?php echo $number; ?>">
                        <?php echo s(($spanish ? 'Dominio ' : 'Domain ') . $number . ' · ' . $domain['title']); ?>
                        <span class="foundations-mock__weight"><?php echo $domain['weight']; ?>%</span>
                    </h3>
                    <div class="foundations-mock__grid<?php echo $index === 0 ? ' foundations-mock__grid--two-columns' : ''; ?>">
                        <?php foreach ($domain['categories'] as $category): ?>
                            <?php
                            $categoryid = 'foundations-mock-' . $category['id'];
                            $available = count($pool[$category['id']]);
                            $categorysizes = $sizes;
                            if ($available > 0 && $available < max($sizes) && !in_array($available, $sizes, true)) {
                                $categorysizes[] = $available;
                                sort($categorysizes, SORT_NUMERIC);
                            }
                            ?>
                            <article class="foundations-mock__card" aria-labelledby="<?php echo s($categoryid); ?>">
                                <h4 id="<?php echo s($categoryid); ?>">
                                    <?php echo s($category['title']); ?>
                                    <?php if (isset($category['weight'])): ?>
                                        <span class="foundations-mock__weight"><?php echo $category['weight']; ?>%</span>
                                    <?php endif; ?>
                                </h4>
                                <p class="foundations-mock__scope"><?php echo s($category['scope']); ?></p>
                                <p class="foundations-mock__count"><?php
                                    echo s($available === 1 ? ($spanish ? '1 pregunta publicada' : '1 published question')
                                        : ($spanish ? "$available preguntas publicadas" : "$available published questions")); ?></p>
                                <form class="foundations-mock__sizes" method="post" action="<?php echo $mockurl->out(); ?>" aria-label="<?php
                                    echo $spanish ? 'Cantidad de preguntas' : 'Number of questions'; ?>">
                                    <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                                    <input type="hidden" name="category" value="<?php echo s($category['id']); ?>">
                                    <?php foreach ($categorysizes as $size): ?>
                                        <button type="submit" name="size" value="<?php echo $size; ?>"<?php
                                            echo $size > $available ? ' disabled' : ''; ?>><?php echo $size; ?></button>
                                    <?php endforeach; ?>
                                </form>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php
echo $OUTPUT->footer();
