<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

$requestedlang = optional_param('lang', current_language(), PARAM_ALPHANUMEXT);
$spanish = preg_match('/^es(?:[_-]|$)/i', $requestedlang) === 1;
$language = $spanish ? 'es' : 'en';
$suffix = $spanish ? '-es' : '';
$view = optional_param('view', 'library', PARAM_ALPHA);
if ($view === 'patterns' || $view === 'pathology') {
    $view = 'matching';
}
if (in_array($view, ['quiz', 'matching', 'response'], true)) {
    require(__DIR__ . '/foundations-quiz.php');
    return;
}
if ($view === 'mock') {
    require(__DIR__ . '/foundations-mock.php');
    return;
}
$chapter = $view === 'flashcards' ? optional_param('chapter', '', PARAM_ALPHANUMEXT) : '';
$introduction = $view === 'introduction';
$practice = $view === 'practice';
$flashcards = $view === 'flashcards';
$summaries = $view === 'summaries';
$comparison = $view === 'comparison';
$zangfutips = $view === 'zangfutips';
$landing = !$introduction && !$practice && !$flashcards && !$summaries && !$zangfutips && !$comparison;
$practicetitle = $spanish ? 'Tarjetas de estudio' : 'Flash Cards';
$summariestitle = $spanish ? 'Resúmenes de introducción' : 'Introduction Summaries';
$zangfutipstitle = $spanish ? 'Claves de los patrones Zang Fu' : 'Zang Fu Patterns Tips';
$title = match (true) {
    $introduction => $spanish ? 'Teoría general' : 'General Theory',
    $practice => $practicetitle,
    $flashcards => 'Flashcards',
    $summaries => $summariestitle,
    $zangfutips => $zangfutipstitle,
    $comparison => $spanish ? 'Comparaciones de Foundations' : 'Foundations Comparison',
    default => $spanish ? 'Guía de estudio de Foundations' : 'Foundations Study Guide',
};
$route = '/blocks/myprogress/study-guide.php';
$params = ['area' => 'foundations', 'view' => $landing ? 'library' : $view, 'lang' => $language];
$libraryurl = new moodle_url($route, ['area' => 'foundations', 'view' => 'library', 'lang' => $language]);
$lectureurl = new moodle_url($route, array_replace($params, ['view' => 'introduction']));
$comparisonparams = array_replace($params, ['view' => 'comparison']);
$comparisonurl = new moodle_url($route, $comparisonparams);
$summaryparams = array_replace($params, ['view' => 'secondary']);
$summaryurl = new moodle_url($route, $summaryparams);
$quizparams = array_replace($params, ['view' => 'quiz']);
$quizurl = new moodle_url($route, $quizparams);
$classicexamurl = new moodle_url($route, array_replace($params, ['view' => 'exams']));
$camurl = new moodle_url("/study-guide/foundations/zang-fu-cam-fcm-comparison{$suffix}.html");
$introductionurl = clone $lectureurl;
$introductionurl->param('section', 'general-theory');
$zangfutheoryurl = clone $introductionurl;
$zangfutheoryurl->param('section', 'internal-organ-functions');
$practiceurl = new moodle_url($route, array_replace($params, ['view' => 'practice']));
$etiologyurl = clone $introductionurl;
$etiologyurl->param('section', 'causes-of-disease');
$diagnosticurl = clone $introductionurl;
$diagnosticurl->param('section', 'diagnostic-foundations');
$pathologyurl = clone $introductionurl;
$pathologyurl->param('section', 'pathology');
$patternidentificationurl = clone $introductionurl;
$patternidentificationurl->param('section', 'pattern-identification');
if ($flashcards) {
    $params['chapter'] = $chapter;
}

$groups = [
    [
        'title' => $spanish ? 'Guía principal' : 'Main Study Guide',
        'links' => [
            [
                $spanish ? 'Teoría general' : 'General Theory',
                $spanish ? 'Conceptos de base para estudiar los dominios' : 'Core concepts for studying the exam domains',
                $introductionurl,
            ],
            [
                $spanish ? 'Teoría Zang Fu' : 'Zang Fu Theory',
                $spanish ? 'Funciones de los órganos internos' : 'Functions of the Internal Organs',
                $zangfutheoryurl,
            ],
            [
                $spanish ? 'Etiología' : 'Ethiology',
                $spanish ? 'Causas de la enfermedad' : 'Causes of Disease',
                $etiologyurl,
            ],
            [
                $spanish ? 'Métodos de diagnóstico' : 'Diagnostic Methods',
                $spanish ? 'Fundamentos del diagnóstico' : 'Diagnostic Foundations',
                $diagnosticurl,
            ],
            [
                $spanish ? 'Patología' : 'Pathology',
                '',
                $pathologyurl,
            ],
            [
                $spanish ? 'Identificación de patrones' : 'Pattern Identification',
                '',
                $patternidentificationurl,
            ],
            [
                $spanish ? 'Principios de tratamiento' : 'Principles of Treatment',
                $spanish ? 'Raíz y manifestación, y criterios para priorizar' : 'Root, manifestation, and treatment priorities',
                new moodle_url($route, [
                    'area' => 'foundations', 'view' => 'introduction', 'lang' => $language,
                    'section' => 'treatment-principles',
                ]),
            ],
        ],
    ],
    [
        'title' => $spanish ? 'Práctica con tarjetas' : 'Flash Card',
        'links' => [
            [
                $practicetitle,
                '',
                $practiceurl,
            ],
            [
                $spanish ? 'Casos clínicos por capítulo' : 'Case Histories by Chapter',
                $spanish ? 'Lee la historia y despliega el diagnóstico y la estrategia de tratamiento'
                    : 'Read each history and reveal the pattern diagnosis and treatment strategy',
                new moodle_url("/study-guide/foundations/case-histories{$suffix}.html"),
            ],
        ],
    ],
    [
        'title' => $spanish ? 'Comparaciones' : 'Comparison',
        'id' => 'comparison',
        'links' => [[
            $zangfutipstitle,
            '',
            new moodle_url($route, $comparisonparams, 'zang-fu-patterns-tips'),
        ]],
    ],
    [
        'title' => $spanish ? 'Guía de estudio complementaria' : 'Secondary Study Guide',
        'id' => 'secondary-study-guide',
        'showemptystatus' => false,
        'links' => [],
    ],
    [
        'title' => $spanish ? 'Cuestionarios' : 'Quiz',
        'id' => 'foundations-quiz',
        'links' => [
            [
                $spanish ? 'Opción múltiple' : 'Multiple Choice',
                '',
                new moodle_url($route, array_replace($params, ['view' => 'quiz'])),
            ],
            [
                $spanish ? 'Emparejamiento' : 'Matching',
                '',
                new moodle_url($route, $quizparams + ['format' => 'matching']),
            ],
            [
                $spanish ? 'Respuesta múltiple' : 'Multiple Response',
                '',
                new moodle_url($route, $quizparams + ['format' => 'response']),
            ],
        ],
    ],
    [
        'title' => $spanish ? 'Exámenes de práctica' : 'Mock Exam',
        'id' => 'foundations-mock',
        'links' => [[
            $spanish ? 'Exámenes de práctica por dominio' : 'Mock Exams by Domain',
            '',
            new moodle_url($route, array_replace($params, ['view' => 'mock'])),
        ]],
    ],
    [
        'title' => $spanish ? 'Examen clásico' : 'Classic Exam',
        'id' => 'foundations-exams',
        'links' => [
            [
                $spanish ? 'Examen lineal' : 'Linear exam',
                $spanish ? 'Secuencia fija · feedback inmediato' : 'Fixed sequence · immediate feedback',
                new moodle_url($route, array_replace($params, ['view' => 'exams', 'mode' => 'linear'])),
            ],
            [
                $spanish ? 'Examen adaptativo' : 'Adaptive exam',
                $spanish ? 'Secuencia adaptativa · feedback inmediato' : 'Adaptive sequence · immediate feedback',
                new moodle_url($route, array_replace($params, ['view' => 'exams', 'mode' => 'adaptive'])),
            ],
            [
                $spanish ? 'Examen de casos clínicos' : 'Clinical Cases exam',
                $spanish ? 'Historia clínica y preguntas del caso' : 'Case history and related questions',
                new moodle_url($classicexamurl, [], 'classic-clinical-cases'),
            ],
            [
                $spanish ? 'Abrir todos los exámenes' : 'Open all Exams',
                '',
                $classicexamurl,
            ],
        ],
    ],
    [
        'title' => $spanish ? 'Simulaciones' : 'Simulation',
        'id' => 'foundations-simulation',
        'links' => [
            [
                $spanish ? 'Simulación lineal' : 'Linear simulation',
                $spanish ? 'Secuencia fija · feedback al finalizar' : 'Fixed sequence · feedback at the end',
                new moodle_url($route, array_replace($params, ['view' => 'simulation', 'mode' => 'linear'])),
            ],
            [
                $spanish ? 'Simulación adaptativa' : 'Adaptive simulation',
                $spanish ? 'Secuencia según las respuestas · feedback al finalizar' : 'Sequence based on responses · feedback at the end',
                new moodle_url($route, array_replace($params, ['view' => 'simulation', 'mode' => 'adaptive'])),
            ],
            [
                $spanish ? 'Temario NCBAHM 2026' : 'NCBAHM 2026 blueprint',
                $spanish ? 'Tres dominios · 28 %, 38 % y 34 %' : 'Three domains · 28%, 38%, and 34%',
                new moodle_url($route, array_replace($params, ['view' => 'simulation', 'mode' => 'blueprint'])),
            ],
            [
                $spanish ? 'Abrir todas las simulaciones' : 'Open all Simulations',
                '',
                new moodle_url($route, array_replace($params, ['view' => 'simulation'])),
            ],
        ],
    ],
    [
        'title' => $spanish ? 'Repaso en audio' : 'Audio Review',
        'id' => 'foundations-audio',
        'links' => array_map(
            static fn(string $section, string $label): array => [
                $label,
                '',
                new moodle_url($route, array_replace($params, ['view' => 'audio', 'section' => $section])),
            ],
            ['main', 'comparison', 'secondary', 'practice', 'quiz', 'mock', 'exams', 'simulation'],
            [
                $spanish ? 'Guía principal' : 'Main Study Guide',
                $spanish ? 'Comparaciones' : 'Comparison',
                $spanish ? 'Guía de estudio complementaria' : 'Secondary Study Guide',
                $spanish ? 'Práctica con tarjetas' : 'Flash Card',
                $spanish ? 'Cuestionarios' : 'Quiz',
                $spanish ? 'Exámenes de práctica' : 'Mock Exam',
                $spanish ? 'Exámenes' : 'Exams',
                $spanish ? 'Simulaciones' : 'Simulation',
            ]
        ),
    ],
];

if ($view === 'exams') {
    $examgroup = array_column($groups, null, 'id')['foundations-exams'];
    require(__DIR__ . '/foundations-exams.php');
    return;
}

if ($view === 'simulation') {
    $examgroup = array_column($groups, null, 'id')['foundations-simulation'];
    require(__DIR__ . '/foundations-assessment-formats.php');
    return;
}

if ($view === 'audio') {
    $audiogroup = array_column($groups, null, 'id')['foundations-audio'];
    require(__DIR__ . '/foundations-audio.php');
    return;
}

$theorylinks = $groups[0]['links'];
$practiceextras = array_filter($groups[1]['links'], static fn(array $link): bool => $link[2] !== $practiceurl);
$readingurl = null;
$deckbacktitle = $practicetitle;
if ($summaries || $zangfutips || $comparison) {
    $groups = [];
} else if (!$landing) {
    $groups = [[
        'title' => $spanish ? 'Teoría general' : 'General Theory',
        'id' => 'general-theory',
        'links' => [
            [
                $spanish ? 'Yin y Yang' : 'Yin and Yang',
                $spanish ? 'Relaciones de Yin y Yang y comparación de patrones' : 'Yin–Yang relationships and pattern comparison',
                'yin-yang',
            ],
            [
                $spanish ? 'Los Cinco Elementos' : 'Five Elements',
                $spanish ? 'Correspondencias y ciclos de generación y control' : 'Correspondences and the generating and controlling cycles',
                'five-elements',
            ],
            [
                $spanish ? 'Las Sustancias Vitales' : 'The Vital Substances',
                $spanish ? 'Esencia, Qi, Sangre, Líquidos Orgánicos y Mente'
                    : 'Essence, Qi, Blood, Body Fluids and Mind',
                'qi-blood-body-fluids',
            ],
            [
                $spanish ? 'La transformación del Qi' : 'Qi Transformation',
                $spanish ? 'Qi Original, Ming Men, dirección del Qi y San Jiao'
                    : 'Original Qi, Ming Men, Qi movement and the San Jiao',
                'qi-transformation',
            ],
        ],
    ], [
        'id' => 'internal-organ-functions',
        'title' => $spanish ? 'Funciones de los órganos internos' : 'Functions of the Internal Organs',
        'links' => [
            [
                $spanish ? 'Órganos Zang Fu' : 'Zang Fu Organs',
                $spanish ? 'Funciones, parejas de canales y diferencias entre patrones digestivos'
                    : 'Functions, channel pairs and distinctions between digestive patterns',
                'zang-fu',
            ],
            [
                $spanish ? 'Las funciones del Corazón' : 'Functions of the Heart',
                $spanish ? 'Sangre, vasos, Mente (Shen), lengua y sudoración'
                    : 'Blood, vessels, Mind (Shen), tongue and sweating',
                'heart-functions',
            ],
            [
                $spanish ? 'Las funciones del Hígado' : 'Functions of the Liver',
                $spanish ? 'Almacenamiento de Sangre, libre circulación del Qi y Hun'
                    : 'Storage of Blood, free flow of Qi and the Hun',
                'liver-functions',
            ],
            [
                $spanish ? 'Las funciones de los Pulmones' : 'Functions of the Lungs',
                $spanish ? 'Qi y respiración, dispersión, descenso y Vías del Agua'
                    : 'Qi and respiration, dispersing, descending and Water Passages',
                'lung-functions',
            ],
            [
                $spanish ? 'Las funciones del Bazo' : 'Functions of the Spleen',
                $spanish ? 'Transformación, transporte, ascenso del Qi y contención de la Sangre'
                    : 'Transformation, transport, ascent of Qi and holding Blood',
                'spleen-functions',
            ],
            [
                $spanish ? 'Las funciones de los Riñones' : 'Functions of the Kidneys',
                $spanish ? 'Esencia, Médula, Agua, recepción del Qi y Ming Men'
                    : 'Essence, Marrow, Water, reception of Qi and Ming Men',
                'kidney-functions',
            ],
            [
                $spanish ? 'Las funciones del Pericardio' : 'Functions of the Pericardium',
                $spanish ? 'Órgano, canal, Shen y Fuego Ministerial'
                    : 'Organ, channel, Shen and Minister Fire',
                'pericardium-functions',
            ],
            [
                $spanish ? 'Las relaciones entre los órganos Yin' : 'Relationships Between the Yin Organs',
                $spanish ? 'Diez pares y su relación con el Qi, la Sangre, la Esencia y los líquidos'
                    : 'Ten pairs and their relationships with Qi, Blood, Essence and fluids',
                'yin-organ-relationships',
            ],
            [
                $spanish ? 'Introducción a los órganos Yang (Fu)' : 'Introduction to the Yang Organs (Fu)',
                $spanish ? 'Funciones generales, parejas de canales y orden de estudio'
                    : 'General functions, channel pairs and study order',
                'yang-organs-introduction',
            ],
            [
                $spanish ? 'Las funciones del Estómago' : 'Functions of the Stomach',
                $spanish ? 'Recepción, descenso del Qi, líquidos y relación con el Bazo'
                    : 'Receiving, descending Qi, fluids and the relationship with the Spleen',
                'stomach-functions',
            ],
            [
                $spanish ? 'Las funciones del Intestino Delgado' : 'Functions of the Small Intestine',
                $spanish ? 'Separación de lo claro y lo turbio, líquidos y discernimiento'
                    : 'Separating clear and turbid portions, fluids and discernment',
                'small-intestine-functions',
            ],
            [
                $spanish ? 'Las funciones del Intestino Grueso' : 'Functions of the Large Intestine',
                $spanish ? 'Tránsito, reabsorción de líquidos y relación con los Pulmones'
                    : 'Transit, fluid reabsorption and the relationship with the Lungs',
                'large-intestine-functions',
            ],
            [
                $spanish ? 'Las funciones de la Vesícula Biliar' : 'Functions of the Gallbladder',
                $spanish ? 'Bilis, toma de decisiones, tendones y relación con el Hígado'
                    : 'Bile, decision-making, sinews and the relationship with the Liver',
                'gallbladder-functions',
            ],
            [
                $spanish ? 'Las funciones de la Vejiga' : 'Functions of the Bladder',
                $spanish ? 'Transformación del Qi, Yang de Riñón y micción'
                    : 'Qi transformation, Kidney Yang and urination',
                'bladder-functions',
            ],
            [
                $spanish ? 'Las funciones del San Jiao' : 'Functions of the San Jiao',
                $spanish ? 'Yuan Qi, mecanismo del Qi, vías del Agua y los tres Jiaos'
                    : 'Yuan Qi, the Qi mechanism, water passages and the three Jiaos',
                'san-jiao-functions',
            ],
            [
                $spanish ? 'Los seis órganos Yang extraordinarios y los Cuatro Mares'
                    : 'The Six Extraordinary Yang Organs and the Four Seas',
                $spanish ? 'Útero, Cerebro, Médula, Huesos, Vasos Sanguíneos y Vesícula Biliar'
                    : 'Uterus, Brain, Marrow, Bones, Blood Vessels and Gallbladder',
                'extraordinary-yang-organs',
            ],
        ],
    ], [
        'title' => $spanish ? 'Causas de la enfermedad' : 'Causes of Disease',
        'id' => 'causes-of-disease',
        'links' => [
            [
                $spanish ? 'Introducción a las causas de la enfermedad' : 'Introduction to the Causes of Disease',
                $spanish ? 'Del patrón a la causa y las etapas de la vida' : 'From the presenting pattern to the cause and stages of life',
                'causes-of-disease-introduction',
            ],
            [
                $spanish ? 'Causas internas de la enfermedad' : 'Internal Causes of Disease',
                $spanish ? 'Emociones, órganos internos y efectos sobre el Qi' : 'Emotions, internal organs, and effects on Qi',
                'internal-causes-of-disease',
            ],
            [
                $spanish ? 'Causas externas de la enfermedad' : 'External Causes of Disease',
                $spanish ? 'Factores climáticos, patrones exteriores y escuelas clásicas'
                    : 'Climatic factors, exterior patterns, and classical schools',
                'external-causes-of-disease',
            ],
            [
                $spanish ? 'Otras causas de la enfermedad' : 'Miscellaneous Causes of Disease',
                $spanish ? 'Constitución, actividad, dieta, traumatismos y tratamientos'
                    : 'Constitution, activity, diet, trauma, and treatment',
                'miscellaneous-causes-of-disease',
            ],
        ],
    ], [
        'title' => $spanish ? 'Fundamentos del diagnóstico' : 'Diagnostic Foundations',
        'id' => 'diagnostic-foundations',
        'links' => [
            [
                $spanish ? 'Ocho Principios' : 'Eight Principles',
                $spanish ? 'Exterior e Interior, Frío y Calor, Deficiencia y Exceso, Yin y Yang'
                    : 'Exterior and Interior, Cold and Heat, Deficiency and Excess, Yin and Yang',
                'eight-principles',
            ],
            [
                $spanish ? 'Cuatro métodos de evaluación' : 'Four Methods of Assessment',
                $spanish ? 'Observación, escucha y olfacción, interrogatorio y palpación'
                    : 'Observation, listening and smelling, inquiry, and palpation',
                'four-examinations',
            ],
            [
                $spanish ? 'Diagnóstico por observación' : 'Diagnosis by Observation',
                $spanish ? 'Rasgos constitucionales, Shen, rostro, lengua y canales'
                    : 'Constitutional traits, Shen, face, tongue, and channels',
                'diagnosis-by-observation',
            ],
            [
                $spanish ? 'Diagnóstico por interrogatorio' : 'Diagnosis by Interrogation',
                $spanish ? 'Entrevista clínica, 16 áreas de preguntas y autoevaluación'
                    : 'Clinical interviewing, 16 areas of inquiry, and self-assessment',
                'diagnosis-by-interrogation',
            ],
            [
                $spanish ? 'Diagnóstico por palpación' : 'Diagnosis by Palpation',
                $spanish ? 'Pulso radial, 28 cualidades y palpación regional y de puntos'
                    : 'Radial pulse, 28 qualities, and regional and point palpation',
                'diagnosis-by-palpation',
            ],
            [
                $spanish ? 'Diagnóstico por escucha y olfacción' : 'Diagnosis by Hearing and Smelling',
                $spanish ? 'Sonidos clínicos, olores y correspondencias de los Cinco Elementos'
                    : 'Clinical sounds, odours, and Five-Element correspondences',
                'diagnosis-by-hearing-and-smelling',
            ],
        ],
    ], [
        'title' => $spanish ? 'Patología' : 'Pathology',
        'id' => 'pathology',
        'links' => [
            [
                $spanish ? 'Introducción a la patología' : 'Introduction to Pathology',
                $spanish ? 'Tres ejes para estudiar la evolución de los patrones'
                    : 'Three themes for studying how patterns evolve',
                'pathology-introduction',
            ],
            [
                $spanish ? 'Patología de la Plenitud y la Insuficiencia'
                    : 'The Pathology of Full and Empty Conditions',
                $spanish ? 'Factores patógenos, Qi Correcto y seis combinaciones de fuerza relativa'
                    : 'Pathogenic factors, Upright Qi, and six combinations of relative strength',
                'pathology-of-full-and-empty-conditions',
            ],
            [
                $spanish ? 'Patología del desequilibrio de Yin y Yang'
                    : 'The Pathology of Yin–Yang Imbalance',
                $spanish ? 'Cuatro desequilibrios, Frío y Calor, y principios de tratamiento'
                    : 'Four imbalances, Cold and Heat, and treatment principles',
                'pathology-of-yin-yang-imbalance',
            ],
            [
                $spanish ? 'Patología del mecanismo del Qi' : 'Pathology of the Qi Mechanism',
                $spanish ? 'Ascenso, descenso, entrada y salida en órganos, canales y tejidos'
                    : 'Ascent, descent, entering, and exiting in organs, channels, and tissues',
                'pathology-of-the-qi-mechanism',
            ],
        ],
    ], [
        'title' => $spanish ? 'Identificación de patrones' : 'Pattern Identification',
        'id' => 'pattern-identification',
        'links' => [
            [
                $spanish ? 'Introducción a la identificación de patrones' : 'Introduction to Pattern Identification',
                $spanish ? 'Bian zheng, categorías clínicas y diez métodos'
                    : 'Bian zheng, clinical categories, and ten methods',
                'pattern-identification-introduction',
            ],
            [
                $spanish ? 'Patrones de Qi, Sangre y Líquidos Corporales' : 'Patterns of Qi, Blood, and Body Fluids',
                $spanish ? 'Insuficiencia, estancamiento, estasis, edema y Flema'
                    : 'Deficiency, stagnation, stasis, oedema, and Phlegm',
                'patterns-of-qi-blood-and-body-fluids',
            ],
            [
                $spanish ? 'Introducción a los patrones de Órganos Internos' : 'Introduction to Internal Organ Patterns',
                $spanish ? 'Localización funcional, patrones coexistentes, lengua y pulso'
                    : 'Functional location, coexisting patterns, tongue, and pulse',
                'internal-organ-patterns-introduction',
            ],
            [
                $spanish ? 'Patrones de Corazón' : 'Heart Patterns',
                $spanish ? 'Insuficiencia, Plenitud y estasis de Sangre de Corazón'
                    : 'Deficiency, Excess, and Heart-Blood stasis',
                'heart-patterns',
            ],
            [
                $spanish ? 'Patrones de Pericardio' : 'Pericardium Patterns',
                $spanish ? 'Calor febril, Shen y patrones de Qi y Sangre en el tórax'
                    : 'Febrile Heat, Shen, and chest patterns of Qi and Blood',
                'pericardium-patterns',
            ],
            [
                $spanish ? 'Patrones de Hígado' : 'Liver Patterns',
                $spanish ? 'Estancamiento, Calor, insuficiencia, ascenso de Yang y Viento interno'
                    : 'Stagnation, Heat, deficiency, rising Yang and internal Wind',
                'liver-patterns',
            ],
            [
                $spanish ? 'Patrones de Pulmón' : 'Lung Patterns',
                $spanish ? 'Insuficiencia, invasiones externas, Calor interno y las cinco variantes de Flema'
                    : 'Deficiency, exterior invasions, interior Heat and five Phlegm patterns',
                'lung-patterns',
            ],
            [
                $spanish ? 'Patrones de Bazo' : 'Spleen Patterns',
                $spanish ? 'Insuficiencia, hundimiento de Qi, Humedad y patrones combinados'
                    : 'Deficiency, sinking Qi, Dampness and combined patterns',
                'spleen-patterns',
            ],
            [
                $spanish ? 'Patrones de Riñón' : 'Kidney Patterns',
                $spanish ? 'Insuficiencia de Yin, Yang, Qi y Esencia, desbordamiento de Agua y patrones combinados'
                    : 'Yin, Yang, Qi and Essence deficiency, Water overflowing and combined patterns',
                'kidney-patterns',
            ],
            [
                $spanish ? 'Patrones de Estómago' : 'Stomach Patterns',
                $spanish ? 'Insuficiencia, exceso, ascenso rebelde del Qi y patrones combinados'
                    : 'Deficiency, excess, rebellious Qi and combined patterns',
                'stomach-patterns',
            ],
            [
                $spanish ? 'Patrones de Intestino Delgado' : 'Small Intestine Patterns',
                $spanish ? 'Calor de exceso, estancamiento y bloqueo de Qi, parasitosis e insuficiencia con Frío'
                    : 'Full-Heat, Qi pain and obstruction, worm infestation and Deficiency-Cold',
                'small-intestine-patterns',
            ],
            [
                $spanish ? 'Patrones de Intestino Grueso' : 'Large Intestine Patterns',
                $spanish ? 'Humedad-Calor, obstrucción por Calor, Frío, Sequedad y hundimiento de Qi'
                    : 'Damp-Heat, obstructing Heat, Cold, Dryness and sinking Qi',
                'large-intestine-patterns',
            ],
            [
                $spanish ? 'Patrones de Vesícula Biliar' : 'Gall Bladder Patterns',
                $spanish ? 'Humedad, Humedad-Calor, insuficiencia y patrón combinado con Hígado'
                    : 'Dampness, Damp-Heat, deficiency and the combined Liver pattern',
                'gallbladder-patterns',
            ],
            [
                $spanish ? 'Patrones de Vejiga' : 'Bladder Patterns',
                $spanish ? 'Humedad-Calor, Humedad-Frío, insuficiencia con Frío y cistitis intersticial'
                    : 'Damp-Heat, Damp-Cold, Deficiency-Cold and interstitial cystitis',
                'bladder-patterns',
            ],
            [
                $spanish ? 'Patrones según los factores patógenos' : 'Patterns by Pathogenic Factors',
                $spanish ? 'Viento, Frío, Calor de Verano, Humedad, Sequedad y Fuego'
                    : 'Wind, Cold, Summer-Heat, Dampness, Dryness and Fire',
                'pathogenic-factors-patterns',
            ],
            [
                $spanish ? 'Patrones según las Seis Etapas' : 'Patterns by the Six Stages',
                $spanish ? 'Tai Yang, Yang Ming, Shao Yang, Tai Yin, Shao Yin y Jue Yin'
                    : 'Tai Yang, Yang Ming, Shao Yang, Tai Yin, Shao Yin and Jue Yin',
                'six-stages-patterns',
            ],
            [
                $spanish ? 'Patrones según los Cuatro Niveles' : 'Patterns by the Four Levels',
                $spanish ? 'Wei, Qi, Ying, Xue y Calor latente'
                    : 'Wei, Qi, Ying, Xue and Latent Heat',
                'four-levels-patterns',
            ],
            [
                $spanish ? 'Patrones según los Tres Jiao' : 'Patterns by the Three Burners',
                $spanish ? 'Patrones de Jiao Superior, Medio e Inferior'
                    : 'Upper, Middle and Lower Burner patterns',
                'three-burners-patterns',
            ],
            [
                $spanish ? 'Patrones según los 12 canales' : 'Patterns by the 12 Channels',
                $spanish ? 'Recorridos, canal principal, comunicante y muscular, plenitud y vacío'
                    : 'Routes, main, connecting and muscle channels, fullness and emptiness',
                'twelve-channels-patterns',
            ],
            [
                $spanish ? 'Patrones según los ocho vasos extraordinarios' : 'Patterns by the Eight Extraordinary Vessels',
                $spanish ? 'Recorridos, pares de apertura y patrones combinados de Ren Mai y Chong Mai'
                    : 'Routes, opening-point pairs and combined Ren Mai and Chong Mai patterns',
                'eight-extraordinary-vessels-patterns',
            ],
            [
                $spanish ? 'Patrones según los Cinco Elementos' : 'Patterns by the Five Elements',
                $spanish ? 'Generación insuficiente, dominación excesiva y contradominación'
                    : 'Failed generation, overacting and insulting sequences',
                'five-elements-patterns',
            ],
        ],
    ], [
        'title' => $spanish ? 'Principios de tratamiento' : 'Principles of Treatment',
        'id' => 'treatment-principles',
        'links' => [
            [
                $spanish ? 'Principios de tratamiento' : 'Principles of Treatment',
                $spanish ? 'Capítulo 69 · Ben y Biao, Zheng Qi, plenitud y vacío'
                    : 'Chapter 69 · Ben and Biao, Zheng Qi, Fullness and Emptiness',
                'principles-of-treatment',
            ],
        ],
    ]];

    foreach ($groups as $index => $group) {
        $links = [];
        foreach ($group['links'] as [$label, $description, $slug]) {
            $chapterurl = new moodle_url("/study-guide/foundations/{$slug}{$suffix}.html");
            if ($flashcards && $chapter === $slug) {
                $title = $label . ' Flash Card';
                $readingurl = $chapterurl;
                $practiceurl->param('section', $group['id']);
                $deckbacktitle = $group['title'] . ' Flash Card';
            }
            $links[] = $practice
                ? [$label . ' Flash Card', $description,
                    new moodle_url($route, array_replace($params, ['view' => 'flashcards', 'chapter' => $slug]))]
                : [$label . ($introduction ? ' Lecture' : ''), $description, $chapterurl];
        }
        if ($introduction) {
            $groups[$index]['title'] .= ' Lecture';
        }
        $groups[$index]['links'] = $links;
    }
}

$theorysection = ($introduction || $practice) ? optional_param('section', '', PARAM_ALPHANUMEXT) : '';
$selectedgroups = $theorysection === '' ? [] : array_values(array_filter(
    $groups,
    static fn(array $group): bool => ($group['id'] ?? '') === $theorysection
));
if ($selectedgroups) {
    $groups = $selectedgroups;
    $title = $groups[0]['title'] . ($practice ? ' Flash Card' : '');
    $params['section'] = $theorysection;
}

$lectureindex = $introduction && !$selectedgroups;
if ($lectureindex) {
    $title = $spanish ? 'Lecciones de Foundations' : 'Foundations Lectures';
    $positions = array_flip(array_column($groups, 'id'));
    $zangfuposition = $positions['internal-organ-functions'];
    $pathologyposition = $positions['pathology'];
    [$groups[$zangfuposition], $groups[$pathologyposition]] = [$groups[$pathologyposition], $groups[$zangfuposition]];
    $treatmentgroup = array_splice($groups, $positions['treatment-principles'], 1);
    array_splice($groups, $positions['diagnostic-foundations'] + 1, 0, $treatmentgroup);

    $lecturetitles = [];
    foreach ($theorylinks as [$label, , $url]) {
        $lecturetitles[$url->get_param('section')] = $spanish ? $label : $label . ' Lecture';
    }
    foreach ($groups as $index => $group) {
        $groups[$index]['title'] = $lecturetitles[$group['id']] ?? $group['title'];
    }
}

$practiceindex = $practice && !$selectedgroups;
if ($landing) {
    $links = [];
    foreach ($theorylinks as [$label, $description, $url]) {
        $target = clone $practiceurl;
        $target->set_anchor($url->get_param('section'));
        $links[] = [$label . ' Flash Card', $description, $target];
    }
    $groups[0]['links'] = array_map(
        static function (array $link) use ($lectureurl): array {
            $target = clone $lectureurl;
            $target->set_anchor($link[2]->get_param('section'));
            return [$link[0] . ' Lecture', $link[1], $target];
        },
        $theorylinks
    );
    $groups[1]['id'] = 'practice-by-flash-card';
    $groups[1]['links'] = array_merge($links, $practiceextras);
}

$flashcardgroups = [];
if ($practiceindex) {
    $title = $spanish ? 'Tarjetas de Foundations' : 'Foundations Flash Cards';
    $catalogfile = __DIR__ . '/foundations-flashcards-data.php';
    $defaultfile = __DIR__ . '/foundations-flashcards-default.json';
    $catalog = is_readable($catalogfile) ? json_decode(require($catalogfile), true) : [];
    $defaults = is_readable($defaultfile) ? json_decode(file_get_contents($defaultfile), true) : [];
    $decks = array_replace($defaults[$language] ?? [], array_filter($catalog[$language] ?? []));
    $topictitles = [];
    foreach ($theorylinks as [$label, , $url]) {
        $topictitles[$url->get_param('section')] = $label;
    }
    foreach ($groups as $group) {
        $id = $group['id'];
        $flashcardgroups[$id] = ['title' => $topictitles[$id] ?? $group['title'], 'decks' => []];
        foreach ($group['links'] as [$label, , $url]) {
            $slug = $url->get_param('chapter');
            if (!empty($decks[$slug])) {
                $flashcardgroups[$id]['decks'][$slug] = [
                    'title' => preg_replace('/ Flash Card$/', '', $label),
                    'cards' => $decks[$slug],
                ];
            }
            unset($decks[$slug]);
        }
    }
    if ($decks) {
        $flashcardgroups['other-decks'] = ['title' => $spanish ? 'Otros mazos' : 'Other decks', 'decks' => []];
        foreach ($decks as $slug => $cards) {
            $flashcardgroups['other-decks']['decks'][$slug] = [
                'title' => ucwords(str_replace('-', ' ', $slug)),
                'cards' => $cards,
            ];
        }
    }
}

$theorycards = [];
if ($summaries) {
    $theorycards = $spanish ? [
        ['Yin y Yang', [
            'Oposición' => 'Yin y Yang expresan tendencias opuestas de un mismo fenómeno. El frío es Yin y el calor es Yang.',
            'Interdependencia' => 'Cada aspecto depende del otro. El reposo permite recuperar fuerzas para la actividad, y la actividad genera la necesidad de reposo.',
            'Consumo mutuo' => 'Yin y Yang aumentan y disminuyen para mantener un equilibrio dinámico. Si aumenta el Yang, puede aparecer Calor por Exceso. Si disminuye el Yin, puede aparecer Calor por Insuficiencia.',
            'Intertransformación' => 'En determinadas condiciones, Yin y Yang pueden transformarse el uno en el otro. Al amanecer, la noche (Yin) da paso al día (Yang).',
        ]],
        ['Los Cinco Elementos', [
            'Madera' => 'Expansión · primavera · verde e ira · sabor ácido, tendones y ojos.',
            'Fuego' => 'Ascenso · verano · rojo y alegría · sabor amargo, vasos y lengua.',
            'Tierra' => 'Centro y estabilidad · transiciones estacionales · amarillo y reflexión · sabor dulce, músculos y boca.',
            'Metal' => 'Contracción · otoño · blanco y tristeza · sabor picante, piel y nariz.',
            'Agua' => 'Descenso · invierno · negro y miedo · sabor salado, huesos y oídos.',
            'Generación' => 'Madera → Fuego → Tierra → Metal → Agua → Madera.',
            'Control' => 'Madera → Tierra → Agua → Fuego → Metal → Madera. La explotación intensifica el control. La oposición invierte su dirección.',
        ]],
        ['Las Sustancias Vitales', [
            'Esencia (Jing)' => 'Cielo Anterior: heredada. Cielo Posterior: procede de la alimentación. Esencia de Riñón: integra ambas contribuciones.',
            'Formación del Qi' => 'El Gu Qi de los alimentos se une al Qi del aire para formar Zong Qi. El Yuan Qi favorece su transformación en Zhen Qi.',
            'Ying Qi y Wei Qi' => 'El Ying Qi nutre y circula en canales y vasos. El Wei Qi protege y regula la superficie.',
            'Sangre y Shen' => 'La Sangre nutre y humedece los tejidos y da una base material al Shen, la Mente.',
            'Líquidos (Jin y Ye)' => 'Los Jin son claros y móviles. Los Ye son más densos y nutren estructuras como las articulaciones y la Médula.',
        ]],
        ['La transformación del Qi', [
            'Yuan Qi y Ming Men' => 'El Yuan Qi aporta la fuerza motriz. Ming Men aporta el calor fisiológico.',
            'Los cuatro movimientos' => 'Ascenso, descenso, entrada y salida. En el Jiao Medio, el Qi de Bazo asciende y el de Estómago desciende.',
            'San Jiao' => 'Mantiene abiertas las vías del Qi y los líquidos y coordina su paso.',
            'Alteraciones del Qi' => 'Insuficiencia, hundimiento, estancamiento y Qi rebelde. El hundimiento implica pérdida de sostén. El descenso fisiológico permite que avance el contenido digestivo.',
            'Punto asociado' => 'Du-20 Baihui se relaciona con el hundimiento del Qi de Bazo.',
        ]],
    ] : [
        ['Yin and Yang', [
            'Opposition' => 'Yin and Yang express opposing tendencies within the same phenomenon. Cold is Yin and heat is Yang.',
            'Interdependence' => 'Each aspect depends on the other. Rest restores energy for activity, and activity creates the need for rest.',
            'Mutual consumption' => 'Yin and Yang increase and decrease to maintain a dynamic balance. An increase in Yang can lead to Heat from Excess. A decrease in Yin can lead to Heat from Deficiency.',
            'Intertransformation' => 'Under certain conditions, Yin and Yang can transform into one another. At dawn, night (Yin) gives way to day (Yang).',
        ]],
        ['Five Elements', [
            'Wood' => 'Expansion · spring · green and anger · sour taste, sinews and eyes.',
            'Fire' => 'Ascent · summer · red and joy · bitter taste, vessels and tongue.',
            'Earth' => 'Center and stability · seasonal transitions · yellow and reflection · sweet taste, muscles and mouth.',
            'Metal' => 'Contraction · autumn · white and grief · pungent taste, skin and nose.',
            'Water' => 'Descent · winter · black and fear · salty taste, bones and ears.',
            'Generation' => 'Wood → Fire → Earth → Metal → Water → Wood.',
            'Control' => 'Wood → Earth → Water → Fire → Metal → Wood. Overacting intensifies control. Opposition reverses its direction.',
        ]],
        ['The Vital Substances', [
            'Essence (Jing)' => 'Pre-Heaven Essence is inherited. Post-Heaven Essence comes from nourishment. Kidney Essence integrates both contributions.',
            'Formation of Qi' => 'Food Qi (Gu Qi) combines with Qi from the air to form Gathering Qi (Zong Qi). Original Qi supports its transformation into True Qi (Zhen Qi).',
            'Ying Qi and Wei Qi' => 'Ying Qi nourishes and circulates in channels and vessels. Wei Qi defends and regulates the exterior.',
            'Blood and Shen' => 'Blood nourishes and moistens tissues and provides a material basis for Shen, the Mind.',
            'Fluids (Jin and Ye)' => 'Jin are clear and mobile. Ye are denser and nourish structures such as the joints and Marrow.',
        ]],
        ['Qi Transformation', [
            'Yuan Qi and Ming Men' => 'Original Qi provides the motive force. Ming Men provides physiological warmth.',
            'Four movements' => 'Ascending, descending, entering and exiting. In the Middle Jiao, Spleen Qi ascends and Stomach Qi descends.',
            'San Jiao' => 'Keeps the passages for Qi and fluids open and coordinates their movement.',
            'Qi disturbances' => 'Deficiency, sinking, stagnation and rebellious Qi. Sinking involves loss of support. Physiological descent moves digestive contents onward.',
            'Associated point' => 'Du-20 Baihui is associated with sinking Spleen Qi.',
        ]],
    ];
}

$summaryindex = false;
if ($landing) {
    $comparisonindex = array_search($spanish ? 'Comparaciones' : 'Comparison', array_column($groups, 'title'), true);
    if ($comparisonindex !== false) {
        $groups[$comparisonindex]['links'][] = [
            'CAM Vs. Maciocia',
            $spanish ? 'Comparaciones del manual con WEB identificado como fuente aparte'
                : 'Handbook comparisons with WEB identified as a separate source',
            new moodle_url($route, $comparisonparams, 'cam-vs-maciocia'),
        ];
    }
    $secondaryindex = array_search(
        'secondary-study-guide',
        array_map(static fn(array $group): string => $group['id'] ?? '', $groups),
        true
    );
    $secondarylinks = [];
    foreach ($theorylinks as [$label, $description, $url]) {
        $section = $url->get_param('section');
        $secondarylinks[$section] = [$label . ' Summary', $description, new moodle_url($route, $summaryparams, $section)];
    }
    $groups[$secondaryindex]['links'] = array_merge(array_values($secondarylinks), $groups[$secondaryindex]['links']);
    if ($view === 'secondary') {
        $landing = false;
        $params['view'] = 'secondary';
        $libraryurl->set_anchor('secondary-study-guide');
        $section = optional_param('section', '', PARAM_ALPHANUMEXT);
        $summarychapters = [
            'general-theory' => [[
                $spanish ? 'Yin y Yang Summary' : 'Yin and Yang Summary',
                $spanish ? 'Ciclo, trigramas y cinco relaciones de Yin y Yang'
                    : 'Cycle, trigrams and five Yin–Yang relationships',
                new moodle_url("/study-guide/foundations/yin-yang-summary{$suffix}.html"),
            ], [
                $spanish ? 'Los Cinco Elementos Summary' : 'Five Elements Summary',
                $spanish ? 'Direcciones, ciclos de Sheng y Ke, y patrones de Madera'
                    : 'Directions, Sheng and Ke cycles, and Wood patterns',
                new moodle_url("/study-guide/foundations/five-elements-summary{$suffix}.html"),
            ], [
                $spanish ? 'Las Sustancias Vitales Summary' : 'The Vital Substances Summary',
                $spanish ? 'Diagramas de Esencia, Qi, Sangre, Líquidos Orgánicos y Shen'
                    : 'Diagrams of Essence, Qi, Blood, Body Fluids and Shen',
                new moodle_url("/study-guide/foundations/vital-substances-summary{$suffix}.html"),
            ], [
                $spanish ? 'La Transformación del Qi Summary' : 'Qi Transformation Summary',
                $spanish ? 'Diagramas de Ming Men, Yuan Qi y los movimientos del Qi'
                    : 'Diagrams of Ming Men, Yuan Qi and Qi movement',
                new moodle_url("/study-guide/foundations/qi-transformation-summary{$suffix}.html"),
            ]],
            'internal-organ-functions' => [[
                $spanish ? 'Órganos Zang Fu Summary' : 'Zang Fu Organs Summary',
                $spanish ? 'Funciones, parejas por elemento y analogía de los funcionarios'
                    : 'Functions, element pairs and the classical officials',
                new moodle_url("/study-guide/foundations/zang-fu-organs-summary{$suffix}.html"),
            ], [
                $spanish ? 'Relaciones entre los órganos Yin Summary' : 'Relationships Between the Yin Organs Summary',
                $spanish ? 'Diez pares de órganos Yin' : 'Ten Yin organ pairs',
                new moodle_url("/study-guide/foundations/yin-organ-relationships-summary{$suffix}.html"),
            ], [
                $spanish ? 'Órganos Yang extraordinarios Summary' : 'Extraordinary Yang Organs Summary',
                $spanish ? 'Los seis órganos, el útero, el ciclo menstrual y la Médula'
                    : 'The six organs, the Uterus, the menstrual cycle and Marrow',
                new moodle_url("/study-guide/foundations/extraordinary-yang-organs-summary{$suffix}.html"),
            ]],
            'causes-of-disease' => [[
                $spanish ? 'Causas de la enfermedad Summary' : 'Causes of Disease Summary',
                $spanish ? 'Causas, emociones, factores climáticos y patrones'
                    : 'Causes, emotions, climatic factors and patterns',
                new moodle_url("/study-guide/foundations/causes-of-disease-summary{$suffix}.html"),
            ]],
            'diagnostic-foundations' => [[
                $spanish ? 'Observación Summary' : 'Observation Summary',
                $spanish ? 'Mapas del rostro, el ojo y la lengua, y variaciones de la lengua'
                    : 'Maps of the face, eye and tongue, and variations of the tongue',
                new moodle_url("/study-guide/foundations/diagnosis-by-observation-summary{$suffix}.html"),
            ], [
                $spanish ? 'Escucha y olfacción Summary' : 'Hearing and Smelling Summary',
                $spanish ? 'Gráficos de sonidos, olores y los Cinco Elementos'
                    : 'Diagrams of sounds, odours and the Five Elements',
                new moodle_url("/study-guide/foundations/diagnosis-by-hearing-and-smelling-summary{$suffix}.html"),
            ], [
                $spanish ? 'Interrogatorio Summary' : 'Interrogation Summary',
                $spanish ? 'Diagramas de las preguntas y los patrones según los síntomas'
                    : 'Diagrams of interview topics and symptom patterns',
                new moodle_url("/study-guide/foundations/diagnosis-by-interrogation-summary{$suffix}.html"),
            ], [
                $spanish ? 'Palpación Summary' : 'Palpation Summary',
                $spanish ? 'Muñecas, profundidades, cualidades del pulso y palpación regional'
                    : 'Wrist maps, depths, pulse qualities and regional palpation',
                new moodle_url("/study-guide/foundations/diagnosis-by-palpation-summary{$suffix}.html"),
            ]],
            'pattern-identification' => [[
                $spanish ? 'Ocho Principios Summary' : 'Eight Principles Summary',
                $spanish ? 'Nueve métodos del manual, cuatro pares y patrones combinados'
                    : 'Nine methods in the handbook, four pairs, and mixed patterns',
                new moodle_url("/study-guide/foundations/eight-principles-summary{$suffix}.html"),
            ], [
                $spanish ? 'Qi, Sangre y Líquidos Corporales Summary' : 'Qi, Blood, and Body Fluids Summary',
                $spanish ? 'Diagramas de Qi, Sangre, edema y Flema'
                    : 'Diagrams of Qi, Blood, oedema, and Phlegm',
                new moodle_url("/study-guide/foundations/patterns-of-qi-blood-and-body-fluids-summary{$suffix}.html"),
            ], [
                $spanish ? 'Diferenciación Zang Fu Summary' : 'Zang Fu Differentiation Summary',
                $spanish ? 'Gráficos de patrones por órgano y patrones combinados'
                    : 'Diagrams of organ patterns and combined patterns',
                new moodle_url("/study-guide/foundations/zang-fu-differentiation-summary{$suffix}.html"),
            ], [
                $spanish ? 'Diferenciación por factores patógenos Summary' : 'Pathogenic Factors Differentiation Summary',
                $spanish ? 'Gráficos de los seis factores y sus signos distintivos'
                    : 'Diagrams of the six factors and their distinguishing signs',
                new moodle_url("/study-guide/foundations/pathogenic-factors-patterns-summary{$suffix}.html"),
            ], [
                $spanish ? 'Diferenciación por los Cinco Elementos Summary' : 'Five Elements Differentiation Summary',
                $spanish ? 'Ciclos, generación insuficiente, dominación excesiva y contradominación'
                    : 'Cycles, failed generation, overacting, and insulting',
                new moodle_url("/study-guide/foundations/five-elements-patterns-summary{$suffix}.html"),
            ], [
                $spanish ? 'Diferenciación por canales Summary' : 'Channel Differentiation Summary',
                $spanish ? 'Diagramas de canales principales, Luo, vasos extraordinarios y tendinomusculares'
                    : 'Diagrams of primary channels, Luo, extraordinary vessels, and sinew channels',
                new moodle_url("/study-guide/foundations/channel-differentiation-summary{$suffix}.html"),
            ], [
                $spanish ? 'Diferenciación Shang Han Lun Summary' : 'Shang Han Lun Differentiation Summary',
                $spanish ? 'Diagramas de las Seis Etapas y sus patrones'
                    : 'Diagrams of the Six Stages and their patterns',
                new moodle_url("/study-guide/foundations/six-stages-patterns-summary{$suffix}.html"),
            ], [
                $spanish ? 'Diferenciación Wen Bing Lun Summary' : 'Wen Bing Lun Differentiation Summary',
                $spanish ? 'Diagramas de los Cuatro Niveles y sus patrones'
                    : 'Diagrams of the Four Levels and their patterns',
                new moodle_url("/study-guide/foundations/four-levels-patterns-summary{$suffix}.html"),
            ], [
                $spanish ? 'Diferenciación por los Tres Jiao Summary' : 'Three Burners Differentiation Summary',
                $spanish ? 'Diagramas de los tres Jiaos, Humedad-Calor y los tres métodos'
                    : 'Diagrams of the Three Burners, Damp-Heat, and the three methods',
                new moodle_url("/study-guide/foundations/three-burners-patterns-summary{$suffix}.html"),
            ], [
                $spanish ? 'Enfermedades y patrones de MTC Summary' : 'TCM Diseases and Patterns Summary',
                $spanish ? 'Diagramas de diferenciación para 22 síntomas según WEB'
                    : 'Differentiation diagrams for 22 symptoms from WEB',
                new moodle_url("/study-guide/foundations/tcm-diseases-and-patterns-summary{$suffix}.html"),
            ]],
            'treatment-principles' => [[
                $spanish ? 'Secuencia de tratamiento Summary' : 'Treatment Sequence Summary',
                $spanish ? 'Diagramas de la secuencia, Ben y Biao, Zheng Qi y Xie Qi'
                    : 'Diagrams of the sequence, Ben and Biao, Zheng Qi and Xie Qi',
                new moodle_url("/study-guide/foundations/principles-of-treatment-summary{$suffix}.html"),
            ]],
        ];
        if (isset($secondarylinks[$section])) {
            $title = $secondarylinks[$section][0];
            $params['section'] = $section;
            $chapters = $summarychapters[$section] ?? [];
            $groups = $chapters ? [['title' => $title, 'id' => $section, 'links' => $chapters]] : [];
            $selectedgroups = $groups;
        } else {
            $summaryindex = true;
            $title = $spanish ? 'Resúmenes de Foundations' : 'Foundations Summaries';
            $groups = [];
            foreach ($secondarylinks as $id => [$label]) {
                $groups[] = ['title' => $label, 'id' => $id, 'links' => $summarychapters[$id] ?? []];
            }
        }
    }
}

$languageurl = new moodle_url($route, array_replace($params, ['lang' => $spanish ? 'en' : 'es']));
$PAGE->set_url(new moodle_url($route, $params));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title($title);
$PAGE->set_heading($title);
echo $OUTPUT->header();
?>
<style>
.foundations-library{max-width:1120px;margin:20px auto;padding:clamp(12px,2vw,22px);border:1px solid #b6d7d2;border-radius:14px;background:#f4faf9;color:#17364a}
.foundations-library__header{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:8px 16px;margin-bottom:14px}
.foundations-library__header h2{margin:0 0 4px;font-size:clamp(1.25rem,2.5vw,1.55rem);line-height:1.2}
.foundations-library__header p{margin:0;color:#48637a}
.foundations-library__intro-note{max-width:42rem;margin:0 0 14px;color:#48637a}
.foundations-library__nav{display:flex;flex-wrap:wrap;gap:7px}
.foundations-library__nav a,.foundations-library__resource{border:1px solid #c9d8e1;border-radius:8px;color:#17364a;text-decoration:none}
.foundations-library__nav a{display:inline-block;padding:.55rem .75rem;background:white;font-weight:700}
.foundations-library__grid{display:grid;grid-template-columns:minmax(0,1fr);gap:12px;max-width:42rem}
.foundations-library__group{padding:14px;border:1px solid #bfd4df;border-top:4px solid #087d75;border-radius:12px;background:white}
.foundations-library__grid--topics{grid-template-columns:repeat(auto-fit,minmax(min(100%,19rem),1fr));max-width:none;align-items:start}
.foundations-library__grid--topics h3{scroll-margin-top:5rem}
.foundations-library__lecture-stack{display:grid;gap:12px;min-width:0}
.foundations-comparison__section,.foundations-comparison__section h4{scroll-margin-top:5rem}
.foundations-comparison__section + .foundations-comparison__section{margin-top:22px}
.foundations-comparison__section > h3{font-size:1.2rem;margin-bottom:.75rem}
.foundations-comparison__links,.foundations-comparison__section .source-jump{display:flex;flex-wrap:wrap;gap:.4rem 1rem;margin-bottom:1rem}
.foundations-comparison__links a,.foundations-comparison__section .source-jump a{padding:.4rem .5rem}
.foundations-comparison__section .source-search{display:grid;gap:.3rem;max-width:36rem;margin:.65rem 0 .9rem}
.foundations-comparison__section .source-search input{width:100%;padding:.45rem .6rem;font:inherit;border:1px solid #9fb9c2;border-radius:.4rem}
.foundations-comparison__section .source-group{padding:12px 0}
.foundations-comparison__section .source-pattern{border:1px solid #c5dbe0;border-radius:.55rem;margin:.55rem 0;background:#f5faf9}
.foundations-comparison__section .source-pattern summary{padding:.65rem .75rem;cursor:pointer;color:#154951;font-weight:700}
.foundations-comparison__section .source-columns{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,14rem),1fr));gap:.5rem;margin:0;padding:.1rem .65rem .65rem}
.foundations-comparison__section .source-columns div{padding:.5rem;border:1px solid #d4e4e7;border-radius:.45rem;background:#fff}
.foundations-comparison__section .source-columns dt{font-weight:700}
.foundations-comparison__section .source-columns dd{margin:.35rem 0 0}
.foundations-library__group h3{margin:0 0 10px;font-size:1.05rem}
#internal-organ-functions{scroll-margin-top:5rem}
#causes-of-disease{scroll-margin-top:5rem}
#diagnostic-foundations{scroll-margin-top:5rem}
#pathology{scroll-margin-top:5rem}
#pattern-identification{scroll-margin-top:5rem}
.foundations-library__status{margin:0;color:#48637a;font-size:.88em}
.foundations-theory{margin:0 0 12px}
.foundations-theory>h3{font-size:1.05rem;margin:0 0 9px}
.foundations-theory__cards{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.foundations-theory__card{padding:12px;border:1px solid #bfd4df;border-top:3px solid #087d75;border-radius:10px;background:#fff}
.foundations-theory__card h4{margin:0 0 6px;font-size:1.02rem;color:#125957}
.foundations-theory__card dl{margin:0}
.foundations-theory__card dl>div{display:grid;grid-template-columns:minmax(0,10rem) minmax(0,1fr);gap:6px;padding:6px 0}
.foundations-theory__card dl>div+div{border-top:1px solid #e1ebee}
.foundations-theory__card dt{font-weight:700}
.foundations-theory__card dd{margin:0}
.foundations-theory--summaries{margin:0}
.foundations-theory--summaries>h3{margin:0 0 14px;color:#365d61;font-size:1rem}
.foundations-theory--summaries .foundations-theory__cards{gap:16px;align-items:start}
.foundations-theory--summaries .foundations-theory__card{overflow:hidden;padding:0;border:1px solid #c4dcd7;border-radius:16px;box-shadow:0 4px 12px #17364a0d}
.foundations-theory__toggle{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 20px;list-style:none;background:#e5f4ef;color:#164d47;font-size:1.125rem;font-weight:700;line-height:1.3;cursor:pointer}
.foundations-theory__toggle::-webkit-details-marker{display:none}
.foundations-theory__toggle::after{content:'';flex:none;width:.55rem;height:.55rem;margin-inline-end:4px;border:solid currentColor;border-width:0 2px 2px 0;transform:rotate(45deg)}
.foundations-theory__toggle:hover{background:#d6eee6}
.foundations-theory__toggle:focus-visible{outline:2px solid #185cca;outline-offset:-4px}
.foundations-theory__card[open]>.foundations-theory__toggle{border-bottom:1px solid #cee2dd}
.foundations-theory__card[open]>.foundations-theory__toggle::after{transform:rotate(225deg)}
.foundations-theory--summaries .foundations-theory__card dl{padding:4px 20px}
.foundations-theory--summaries .foundations-theory__card dl>div{grid-template-columns:minmax(0,1fr);gap:3px;padding:11px 0}
.foundations-theory--summaries .foundations-theory__card dt{color:#16665c;font-size:.92rem}
.foundations-theory--summaries .foundations-theory__card dd{line-height:1.5}
.foundations-theory--zangfu .foundations-theory__card[open]{grid-column:1/-1}
.foundations-zangfu__name{display:grid;gap:4px}
.foundations-zangfu__count{color:#48637a;font-size:.78em;font-weight:400}
.foundations-zangfu__body{display:grid;gap:18px;padding:16px}
.foundations-zangfu__scroll{overflow-x:auto;border:1px solid #cee2dd;border-radius:8px}
.foundations-zangfu__table{width:100%;margin:0;border-collapse:collapse;line-height:1.45}
.foundations-zangfu__table caption{caption-side:top;padding:8px 12px;background:#f4faf9;color:#164d47;font-weight:700;text-align:start}
.foundations-zangfu__table th,.foundations-zangfu__table td{padding:9px 12px;border-top:1px solid #e1ebee;text-align:start;vertical-align:top}
.foundations-zangfu__table thead{background:#e5f4ef;color:#164d47}
.foundations-zangfu__table tbody th{color:#164d47}
.foundations-zangfu__table tbody tr:nth-child(even){background:#f5f8fa}
.foundations-zangfu__table th:first-child{width:24%}
.foundations-zangfu__table th:nth-child(n+3){width:18%}
@media(max-width:660px){.foundations-zangfu__table{min-width:37rem}}
@media(max-width:760px){.foundations-theory__cards{grid-template-columns:minmax(0,1fr)}}
@media(max-width:460px){.foundations-theory__card dl>div{grid-template-columns:minmax(0,1fr);gap:0}}
.foundations-library__group ul{display:grid;gap:7px;margin:0;padding:0;list-style:none}
.foundations-library__resource{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:0 8px;padding:9px 10px;background:#f5f8fa}
.foundations-library__resource:disabled{width:100%;font:inherit;text-align:start;opacity:.72}
.foundations-library__resource small{grid-column:1;color:#48637a;font-size:.88em}
.foundations-library__resource span:last-child{grid-column:2;grid-row:1 / span 2;font-weight:700}
.foundations-library a:hover{border-color:#087d75;background:#eaf6f4;color:#075d56;text-decoration:none}
.foundations-library a:focus-visible{outline:2px solid #185cca;outline-offset:2px}
.foundations-deck__questions{display:grid;gap:12px;align-items:start}
.foundations-deck__questions details{padding:0;overflow:hidden}
.foundations-deck__questions summary{background:#fff}
.foundations-deck__questions details[open]>summary{background:#e5f4ef;border-bottom:1px solid #cee2dd}
.foundations-deck__answer{padding:14px 20px;background:#edf7f5}
@media(min-width:761px){.foundations-deck__questions{grid-template-columns:repeat(2,minmax(0,1fr))}}
.foundations-deck__answer p{margin:0}
.foundations-flashcard-index{display:grid;gap:14px}
.foundations-flashcard-index__links{display:flex;flex-wrap:wrap;gap:.4rem 1rem;margin-bottom:14px}
.foundations-flashcard-index__links a{padding:.4rem .5rem}
.foundations-flashcard-index__topic{scroll-margin-top:5rem}
.foundations-flashcard-index__deck + .foundations-flashcard-index__deck{margin-top:8px}
.foundations-flashcard-index__deck > summary{padding:.65rem;border:1px solid #c9d8e1;border-radius:8px;background:#f5f8fa;cursor:pointer;font-weight:700}
.foundations-flashcard-index__count{color:#48637a;font-size:.85em;font-weight:400;margin-inline-start:.4rem}
.foundations-flashcard-index__deck .foundations-deck__questions{margin-top:8px}
.foundations-four-seas__illustration{display:block;width:min(100%,220px);aspect-ratio:1;margin:0 auto 12px;background-size:200% 200%;border-radius:8px}
.foundations-four-seas__answer{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,13rem),1fr));gap:12px}
.foundations-four-seas__answer h3{font-size:1rem}
.foundations-four-seas__answer dt{font-weight:700}
.foundations-four-seas__answer dd{margin:0 0 8px}
@media(min-width:761px){
    .foundations-library__grid--landing{grid-template-columns:repeat(3,minmax(0,1fr));max-width:none}
    .foundations-library__grid--landing .foundations-library__group:nth-child(2){grid-column:1;grid-row:2}
}
</style>
<main class="foundations-library" lang="<?php echo s($language); ?>" aria-labelledby="foundations-library-title">
    <header class="foundations-library__header">
        <div>
            <h2 id="foundations-library-title"><?php echo s($title); ?></h2>
            <?php if ($landing): ?>
                <p><?php echo $spanish ? 'Abre las lecciones introductorias y los recursos de práctica.' :
                    'Open the introductory lessons and practice resources.'; ?></p>
            <?php endif; ?>
        </div>
        <nav class="foundations-library__nav" aria-label="<?php echo $spanish ? 'Navegación' : 'Navigation'; ?>">
            <?php if ($flashcards): ?>
                <a href="<?php echo $practiceurl->out(); ?>">← <?php echo s($deckbacktitle); ?></a>
            <?php elseif ($practice && $selectedgroups): ?>
                <?php
                $practicehomeurl = clone $practiceurl;
                $practicehomeurl->set_anchor($theorysection);
                ?>
                <a href="<?php echo $practicehomeurl->out(); ?>"><?php
                    echo $spanish ? '← Práctica con tarjetas' : '← Flash Card'; ?></a>
            <?php elseif (!$landing): ?>
                <a href="<?php echo $libraryurl->out(); ?>"><?php echo $spanish ? '← Guía de estudio' : '← Study Guide'; ?></a>
            <?php endif; ?>
            <a href="<?php echo $languageurl->out(); ?>" lang="<?php echo $spanish ? 'en' : 'es'; ?>"><?php
                echo $spanish ? 'English' : 'Español'; ?></a>
            <a href="<?php echo (new moodle_url('/my/'))->out(); ?>"><?php echo $spanish ? 'Panel principal' : 'Dashboard'; ?></a>
        </nav>
    </header>

    <?php if ($introduction && (!$selectedgroups || $theorysection === 'general-theory')): ?>
        <p class="foundations-library__intro-note"><?php echo $spanish
            ? 'Estas lecciones presentan los conceptos de base. En los dominios del examen aplicarás esa base a la evaluación del paciente, la diferenciación de patrones y la planificación del tratamiento.'
            : 'These lessons introduce the core concepts. In the exam domains, you apply them to patient assessment, pattern differentiation and treatment planning.'; ?></p>
    <?php endif; ?>

    <?php if ($flashcards && $readingurl): ?>
        <?php
        $deckpath = __DIR__ . '/foundations-flashcards-data.php';
        $deckcatalog = is_readable($deckpath) ? json_decode(require($deckpath), true) : [];
        $cards = $deckcatalog[$language][$chapter] ?? [];
        $defaultfile = __DIR__ . '/foundations-flashcards-default.json';
        if (!$cards && is_readable($defaultfile)) {
            $defaults = json_decode(file_get_contents($defaultfile), true);
            $cards = $defaults[$language][$chapter] ?? [];
        }
        ?>
        <div class="foundations-deck">
            <?php if ($cards): ?>
                <?php require(__DIR__ . '/foundations-flashcard-list.php'); ?>
            <?php else: ?>
                <p><?php echo $spanish ? 'No se pudieron cargar las tarjetas.' : 'The flashcards could not be loaded.'; ?></p>
            <?php endif; ?>
            <p class="mt-3"><a href="<?php echo $readingurl->out(); ?>#review"><?php
                echo $spanish ? 'Ver el repaso del capítulo' : 'View the chapter review'; ?></a></p>
        </div>
    <?php elseif ($flashcards): ?>
        <p><?php echo $spanish ? 'Elige un capítulo en Tarjetas de estudio.' : 'Choose a chapter in Flash Cards.'; ?></p>
    <?php elseif ($practiceindex): ?>
        <nav class="foundations-flashcard-index__links" aria-label="<?php echo s($title); ?>">
            <?php foreach ($flashcardgroups as $id => $group): ?>
                <a href="#<?php echo s($id); ?>"><?php echo s($group['title']); ?></a>
            <?php endforeach; ?>
            <a href="#four-seas"><?php echo $spanish ? 'Los Cuatro Mares' : 'The Four Seas'; ?></a>
        </nav>
        <div class="foundations-flashcard-index" data-foundations-flashcards>
            <?php foreach ($flashcardgroups as $id => $group): ?>
                <section id="<?php echo s($id); ?>" class="foundations-library__group foundations-flashcard-index__topic"
                         aria-labelledby="flashcard-<?php echo s($id); ?>">
                    <h3 id="flashcard-<?php echo s($id); ?>"><?php echo s($group['title']); ?></h3>
                    <?php foreach ($group['decks'] as $slug => $deck): ?>
                        <?php $cards = $deck['cards']; ?>
                        <details class="foundations-flashcard-index__deck" id="deck-<?php echo s($slug); ?>">
                            <summary><?php echo s($deck['title']); ?>
                                <small class="foundations-flashcard-index__count"><?php
                                    echo count($cards) . ($spanish ? ' tarjetas' : ' cards'); ?></small>
                            </summary>
                            <?php require(__DIR__ . '/foundations-flashcard-list.php'); ?>
                        </details>
                    <?php endforeach; ?>
                    <?php if (!$group['decks']): ?>
                        <p class="foundations-library__status"><?php echo $spanish
                            ? 'Aún no hay tarjetas para este tema.' : 'No cards are available for this topic yet.'; ?></p>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
            <section id="four-seas" class="foundations-library__group foundations-flashcard-index__topic"
                     aria-labelledby="four-seas-title" data-foundations-four-seas>
                <h3 id="four-seas-title"><?php echo $spanish ? 'Los Cuatro Mares' : 'The Four Seas'; ?></h3>
                <p data-four-seas-fallback><a href="<?php
                    echo (new moodle_url("/study-guide/foundations/four-seas-flashcards{$suffix}.html"))->out(); ?>"><?php
                    echo $spanish ? 'Abrir las tarjetas de los Cuatro Mares' : 'Open the Four Seas flash cards'; ?></a></p>
            </section>
            <?php foreach ($practiceextras as [$label, , $url]): ?>
                <a href="<?php echo $url->out(); ?>"><?php echo s($label); ?></a>
            <?php endforeach; ?>
        </div>
        <script defer src="<?php echo (new moodle_url('/study-guide/foundations/foundations-four-seas.js', ['v' => 1]))->out(); ?>"></script>
    <?php elseif ($zangfutips || $comparison): ?>
        <?php if ($comparison): ?>
            <nav class="foundations-comparison__links" aria-label="<?php echo s($title); ?>">
                <a href="#zang-fu-patterns-tips"><?php echo s($zangfutipstitle); ?></a>
                <a href="#cam-vs-maciocia">CAM Vs. Maciocia</a>
            </nav>
            <section id="zang-fu-patterns-tips" class="foundations-comparison__section" aria-labelledby="zang-fu-tips-heading">
                <h3 id="zang-fu-tips-heading"><?php echo s($zangfutipstitle); ?></h3>
        <?php endif; ?>
        <?php
        $tipspath = __DIR__ . '/foundations-zang-fu-tips-data.php';
        $organcards = is_readable($tipspath) ? json_decode(require($tipspath), true) : [];
        $labelindex = $spanish ? 1 : 0;
        $columns = $spanish ? ['Patrón', 'Hallazgos clínicos', 'Lengua', 'Pulso']
            : ['Pattern', 'Clinical findings', 'Tongue', 'Pulse'];
        ?>
        <?php if ($organcards): ?>
            <p class="foundations-library__intro-note"><?php
                echo $spanish ? 'Abre una ficha para comparar los patrones de un órgano. Un guion indica un dato sin especificar.'
                    : 'Open a card to compare patterns by organ. A dash indicates an unspecified finding.';
            ?></p>
            <div class="foundations-theory foundations-theory--summaries foundations-theory--zangfu">
                <div class="foundations-theory__cards">
                    <?php foreach ($organcards as $card): ?>
                        <?php $count = array_sum(array_map(static fn($group) => count($group['patterns']), $card['groups'])); ?>
                        <details class="foundations-theory__card">
                            <summary class="foundations-theory__toggle">
                                <span class="foundations-zangfu__name">
                                    <?php echo s($card['organ'][$labelindex]); ?>
                                    <small class="foundations-zangfu__count">
                                        <?php echo $count . ($spanish ? ' patrones' : ' patterns'); ?>
                                    </small>
                                </span>
                            </summary>
                            <div class="foundations-zangfu__body">
                                <?php foreach ($card['groups'] as $group): ?>
                                    <div class="foundations-zangfu__scroll" role="region" tabindex="0"
                                         aria-label="<?php echo s($card['organ'][$labelindex] . ' · ' . $group['name'][$labelindex]); ?>">
                                        <table class="foundations-zangfu__table">
                                            <caption><?php echo s($group['name'][$labelindex]); ?></caption>
                                            <thead>
                                                <tr>
                                                    <?php foreach ($columns as $column): ?>
                                                        <th scope="col"><?php echo s($column); ?></th>
                                                    <?php endforeach; ?>
                                                </tr>
                                            </thead>
                                            <tbody lang="en">
                                                <?php foreach ($group['patterns'] as [$pattern, $findings, $tongue, $pulse]): ?>
                                                    <tr>
                                                        <th scope="row"><?php echo s($pattern); ?></th>
                                                        <td><?php echo s($findings ?: '—'); ?></td>
                                                        <td><?php echo s($tongue ?: '—'); ?></td>
                                                        <td><?php echo s($pulse ?: '—'); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </details>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <p class="foundations-library__group foundations-library__status"><?php
                echo $spanish ? 'Las fichas Zang Fu todavía no se han cargado.' : 'The Zang Fu cards have not been loaded yet.';
            ?></p>
        <?php endif; ?>
        <?php if ($comparison): ?>
            </section>
            <section id="cam-vs-maciocia" class="foundations-comparison__section foundations-library__group"
                     aria-labelledby="cam-vs-maciocia-heading" data-foundations-cam>
                <h3 id="cam-vs-maciocia-heading">CAM Vs. Maciocia</h3>
                <p data-cam-fallback><a href="<?php echo $camurl->out(); ?>"><?php
                    echo $spanish ? 'Abrir CAM Vs. Maciocia' : 'Open CAM Vs. Maciocia'; ?></a></p>
            </section>
            <script defer src="<?php echo (new moodle_url('/study-guide/foundations/zang-fu-comparison.js', ['v' => 1]))->out(); ?>"></script>
        <?php endif; ?>
    <?php else: ?>
    <?php if ($theorycards): ?>
        <section class="foundations-theory foundations-theory--summaries" aria-labelledby="foundations-theory-title">
            <h3 id="foundations-theory-title"><?php echo $spanish ? 'Teoría general' : 'General Theory'; ?></h3>
            <div class="foundations-theory__cards">
                <?php foreach ($theorycards as [$heading, $items]): ?>
                    <details class="foundations-theory__card">
                        <summary class="foundations-theory__toggle"><?php echo s($heading); ?></summary>
                        <dl>
                            <?php foreach ($items as $term => $explanation): ?>
                                <div><dt><?php echo s($term); ?></dt><dd><?php echo s($explanation); ?></dd></div>
                            <?php endforeach; ?>
                        </dl>
                    </details>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
    <?php if ($groups): ?>
    <div class="foundations-library__grid<?php
        echo $landing ? ' foundations-library__grid--landing' : (($lectureindex || $summaryindex) ? ' foundations-library__grid--topics' : '');
    ?>"<?php echo $lectureindex ? ' data-foundations-lectures' : ''; ?><?php echo $summaryindex ? ' data-foundations-summaries' : ''; ?>>
        <?php foreach ($groups as $index => $group): ?>
            <?php $headingid = $group['id'] ?? 'foundations-group-' . $index; ?>
            <?php if ($lectureindex && $headingid === 'diagnostic-foundations'): ?>
                <div class="foundations-library__lecture-stack">
            <?php endif; ?>
            <?php if ($selectedgroups || $practiceindex): ?>
                <section class="foundations-library__group" id="<?php echo s($headingid); ?>"
                         aria-labelledby="foundations-library-title">
            <?php else: ?>
                <section class="foundations-library__group" aria-labelledby="<?php echo s($headingid); ?>">
                    <h3 id="<?php echo s($headingid); ?>">
                        <?php if ($landing && $index === 0): ?>
                            <a href="<?php echo $lectureurl->out(); ?>"><?php echo $spanish ? 'Lección' : 'Lecture'; ?></a>
                        <?php elseif ($landing && $headingid === 'practice-by-flash-card'): ?>
                            <a href="<?php echo $practiceurl->out(); ?>"><?php echo $spanish ? 'Tarjetas de estudio' : 'Flash Card'; ?></a>
                        <?php elseif ($landing && $headingid === 'comparison'): ?>
                            <a href="<?php echo $comparisonurl->out(); ?>"><?php echo $spanish ? 'Comparación' : 'Comparison'; ?></a>
                        <?php elseif ($landing && $headingid === 'foundations-quiz'): ?>
                            <a href="<?php echo $quizurl->out(); ?>"><?php echo $spanish ? 'Cuestionarios' : 'Quiz'; ?></a>
                        <?php elseif ($landing && $headingid === 'foundations-exams'): ?>
                            <a href="<?php echo $classicexamurl->out(); ?>"><?php echo s($group['title']); ?></a>
                        <?php elseif ($landing && $headingid === 'secondary-study-guide'): ?>
                            <a href="<?php echo $summaryurl->out(); ?>"><?php echo $spanish ? 'Resumen' : 'Summary'; ?></a>
                        <?php else: ?>
                            <?php echo s($group['title']); ?>
                        <?php endif; ?>
                    </h3>
            <?php endif; ?>
                <?php if (!$group['links'] && ($group['showemptystatus'] ?? true)): ?>
                    <p class="foundations-library__status"><?php
                        if ($summaryindex) {
                            echo $spanish ? 'Aún no hay resúmenes publicados para este tema.' : 'No summaries have been published for this topic yet.';
                        } else {
                            echo $spanish ? 'Pendiente de contenido' : 'Content pending';
                        }
                    ?></p>
                <?php elseif ($group['links']): ?>
                    <ul>
                        <?php foreach ($group['links'] as [$label, $description, $url]): ?>
                            <li>
                                <?php if ($url): ?>
                                    <a class="foundations-library__resource" href="<?php echo $url->out(); ?>">
                                <?php else: ?>
                                    <button class="foundations-library__resource" type="button" disabled>
                                <?php endif; ?>
                                    <strong><?php echo s($label); ?></strong>
                                    <?php if ($description !== ''): ?>
                                        <small><?php echo s($description); ?></small>
                                    <?php endif; ?>
                                    <span aria-hidden="true">›</span>
                                <?php if ($url): ?>
                                    </a>
                                <?php else: ?>
                                    </button>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
            <?php if ($lectureindex && $headingid === 'treatment-principles'): ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</main>
<?php
echo $OUTPUT->footer();
