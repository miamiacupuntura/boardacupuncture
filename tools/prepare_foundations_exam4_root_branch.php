<?php
// This file is part of Moodle - http://moodle.org/.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);

$moodledir = $argv[1] ?? '/var/www/html/moodle';
require($moodledir . '/config.php');
require_once($moodledir . '/blocks/myprogress/foundations-question-drafts.php');
require_once($moodledir . '/blocks/myprogress/foundations-quiz-review.php');

$examnumber = 4;
$directory = $CFG->dataroot . '/foundations-question-drafts';
$batch = [
    'FQ-f33ffd75b9714d9c3c85572d' => [
        'topic' => 'Bi Yuan: prioritize the acute branch and reassess the root',
        'correctLabel' => 'A',
        'en' => [
            'prompt' => 'In a Foundations case on recurrent Bi Yuan, today’s findings are sudden nasal congestion, watery discharge, '
                . 'sneezing, and aversion to cold. Which treatment priority best reflects the root–branch distinction?',
            'options' => [
                'A' => 'Address the acute Wind-Cold presentation first, then reassess the factors behind the recurring episodes.',
                'B' => 'Tonify Lung Qi first and defer addressing the acute presentation until the underlying weakness improves.',
                'C' => 'Treat Gallbladder deficiency as the immediate priority because the episodes recur.',
                'D' => 'Clear Wind-Heat first because every acute flare of Bi Yuan has a Heat presentation.',
            ],
            'inference' => 'The abrupt onset, watery discharge, sneezing, and aversion to cold support a Wind-Cold presentation during this episode.',
            'inference2' => 'Those recent findings define the branch and guide the immediate priority. The history of recurrence calls '
                . 'for a separate evaluation of the root after the flare settles.',
            'reasons' => [
                'A' => 'This plan follows the current branch findings and keeps investigation of the recurrent problem in the follow-up plan.',
                'B' => 'A Lung Qi problem might contribute to recurrence, but this option delays attention to the active exterior presentation.',
                'C' => 'Recurrence alone does not establish Gallbladder deficiency or make it the immediate priority.',
                'D' => 'Bi Yuan can have different acute presentations. Watery discharge and aversion to cold support Wind-Cold in this case.',
            ],
        ],
        'es' => [
            'prompt' => 'En un caso de Foundations sobre Bi Yuan recurrente, hoy aparecen de forma súbita congestión nasal, secreción '
                . 'acuosa, estornudos y aversión al frío. ¿Qué prioridad de tratamiento refleja mejor la distinción entre raíz y manifestación?',
            'options' => [
                'A' => 'Atender primero la presentación aguda de Viento-Frío y luego reevaluar los factores que explican las recurrencias.',
                'B' => 'Tonificar primero el Qi de Pulmón y diferir la atención del episodio agudo hasta que mejore la debilidad de base.',
                'C' => 'Dar prioridad inmediata a la deficiencia de Vesícula Biliar porque los episodios se repiten.',
                'D' => 'Dispersar primero Viento-Calor porque toda exacerbación aguda de Bi Yuan presenta Calor.',
            ],
            'inference' => 'El inicio súbito, la secreción acuosa, los estornudos y la aversión al frío apoyan una presentación de Viento-Frío en este episodio.',
            'inference2' => 'Estos hallazgos recientes definen la manifestación y orientan la prioridad inmediata. Las recurrencias '
                . 'justifican evaluar la raíz por separado una vez que ceda el episodio agudo.',
            'reasons' => [
                'A' => 'Se ajusta a la manifestación actual e incorpora al seguimiento la evaluación del problema recurrente.',
                'B' => 'Una alteración del Qi de Pulmón podría contribuir a las recurrencias, pero esta opción aplaza la atención del cuadro exterior activo.',
                'C' => 'La recurrencia por sí sola no demuestra deficiencia de Vesícula Biliar ni la convierte en la prioridad inmediata.',
                'D' => 'Bi Yuan puede tener distintas presentaciones agudas. La secreción acuosa y la aversión al frío apoyan Viento-Frío en este caso.',
            ],
        ],
    ],
    'FQ-ca15c8006bdcd59e33cbaf44' => [
        'topic' => 'Shoulder trauma: a root and branch addressed together',
        'correctLabel' => 'A',
        'en' => [
            'prompt' => 'At follow-up after a minor direct blow to the shoulder, a patient reports that localized pain and restricted motion '
                . 'began together at the time of impact. They had no earlier shoulder symptoms, and the evaluation found no separate contributing pattern. '
                . 'How should the findings guide treatment planning under Ben Biao?',
            'options' => [
                'A' => 'Address the local consequences of the injury together, since the root and branch coincide in this case.',
                'B' => 'Prioritize a separate chronic root pattern and defer care for the local shoulder findings.',
                'C' => 'Create separate plans for the pain and restricted motion because each finding indicates a different root.',
                'D' => 'Address the pain alone and reassess the effect of the injury only if a second region becomes symptomatic.',
            ],
            'inference' => 'The pain and limited motion began together after the same impact and are confined to the injured region.',
            'inference2' => 'The traumatic process and its local manifestation coincide for planning purposes. The clinician can address both '
                . 'local findings together and reassess pain and motion at follow-up.',
            'reasons' => [
                'A' => 'The onset and localization support a single local plan for the traumatic process and its manifestations.',
                'B' => 'The history and evaluation give no separate chronic pattern that should precede the local plan.',
                'C' => 'Pain and restricted motion can reflect the same injury. Their shared onset argues against assigning independent roots.',
                'D' => 'Restricted motion is already a relevant outcome. A second symptomatic region is not required to reassess it.',
            ],
        ],
        'es' => [
            'prompt' => 'En el seguimiento tras un golpe directo leve en el hombro, un paciente refiere dolor localizado y limitación '
                . 'del movimiento desde el momento del impacto. No tenía molestias previas en ese hombro y la evaluación no encontró otro patrón contribuyente. '
                . '¿Cómo deben orientar estos hallazgos el plan de tratamiento según Ben Biao?',
            'options' => [
                'A' => 'Abordar juntas las consecuencias locales de la lesión, porque en este caso coinciden la raíz y la manifestación.',
                'B' => 'Dar prioridad a un patrón crónico independiente y posponer la atención de los hallazgos locales.',
                'C' => 'Diseñar planes separados para el dolor y la limitación del movimiento porque cada hallazgo indica una raíz distinta.',
                'D' => 'Abordar solo el dolor y reevaluar el efecto de la lesión únicamente si aparece una segunda zona sintomática.',
            ],
            'inference' => 'El dolor y la limitación del movimiento empezaron juntos tras el mismo impacto y se limitan a la región lesionada.',
            'inference2' => 'Para formular el plan, el proceso traumático y su manifestación local coinciden. Se pueden abordar juntos '
                . 'los hallazgos locales y reevaluar tanto el dolor como el movimiento en el seguimiento.',
            'reasons' => [
                'A' => 'El inicio y la localización apoyan un plan local común para el proceso traumático y sus manifestaciones.',
                'B' => 'La historia y la evaluación no aportan un patrón crónico independiente que deba atenderse primero.',
                'C' => 'El dolor y la limitación pueden deberse a la misma lesión. Su inicio simultáneo apunta a una raíz común.',
                'D' => 'La limitación del movimiento ya es un resultado pertinente. Su reevaluación no depende de que aparezcan síntomas en otra zona.',
            ],
        ],
    ],
];

try {
    if (!in_array($examnumber, block_myprogress_foundations_exam_numbers($directory), true)
            || is_file("$directory/exam-$examnumber.json")) {
        throw new DomainException('Exam unavailable');
    }
    $candidates = array_column(json_decode(require($moodledir . '/blocks/myprogress/foundations-exam-candidates.php'),
        true, 32, JSON_THROW_ON_ERROR), null, 'questionId');
    $prepared = [];
    foreach ($batch as $sourceid => $content) {
        $item = block_myprogress_foundations_quiz_find($CFG->dataroot, $sourceid);
        if ($item['type'] !== 'single_choice' || $item['sourceTopic'] !== 'Patterns according to the root and manifestation'
                || $item['formattedEnglish']['correctOptionIndices'] !== [0]) {
            throw new DomainException('Unexpected source');
        }
        $draft = block_myprogress_foundations_validate_draft($content) + [
            'domain' => 'planning',
            'category' => 'rootbranch',
            'outlineArea' => 'priorities',
            'chapter' => 'ch69',
            'topic' => $content['topic'],
        ];
        block_myprogress_foundations_require_mock_feedback($draft);
        $prepared[] = [$item, $draft];
    }
    foreach ($prepared as [$item, $draft]) {
        $result = block_myprogress_foundations_quiz_save_review($directory, $item, $draft, $candidates, $examnumber, (int)$USER->id);
        $id = $result['question']['questionId'];
        echo $result['created'] ? "Borrador $id guardado para el Exam 4.\n" : "Ya existe $id para esa fuente. Se conservó.\n";
        echo $CFG->wwwroot . '/blocks/myprogress/admin-foundations-question-bank.php?lang=en&exam=4&draft=' . rawurlencode($id) . PHP_EOL;
    }
} catch (DomainException | RuntimeException | InvalidArgumentException | JsonException $failure) {
    fwrite(STDERR, "No se pudo completar el lote de Ben Biao. Comprueba que Exam 4 siga en preparación.\n");
    exit(1);
}
