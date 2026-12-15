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

$examnumber = 3;
$directory = $CFG->dataroot . '/foundations-question-drafts';
$batch = json_decode(<<<'FOUNDATIONS_PLANNING'
[
  {
    "outlineArea": "priorities",
    "topic": "Prioritize a patient-defined functional goal",
    "category": "strategies",
    "correctLabel": "B",
    "en": {
      "prompt": "A patient seeks care for stable neck stiffness and occasional difficulty falling asleep. They say the neck stiffness keeps them from turning comfortably to check traffic on their bicycle, which is their main reason for the visit. Which initial plan best reflects the patient's priority?",
      "options": {"A":"Start with sleep and use sleep duration as the primary outcome.","B":"Agree on a comfortable head-turning goal and reassess that function at follow-up.","C":"Use resting pain as the sole outcome for the neck complaint.","D":"Set equally intensive plans for both concerns from the first visit."},
      "inference": "The patient has two concerns and identifies a specific functional limitation that matters most to them.",
      "inference2": "A shared, measurable head-turning goal makes the initial plan responsive to that priority and gives the next visit a useful comparison.",
      "reasons": {"A":"Sleep can remain a secondary concern because it is not the patient's stated reason for seeking care.","B":"This begins with the function the patient wants to regain and specifies how to review progress.","C":"Resting pain may change independently of the movement needed to check traffic.","D":"Equal emphasis obscures the priority the patient already identified."}
    },
    "es": {
      "prompt": "Un paciente consulta por rigidez cervical estable y dificultad ocasional para conciliar el sueño. Explica que su motivo principal es que la rigidez le impide girar la cabeza con comodidad para comprobar el tráfico cuando va en bicicleta. ¿Qué plan inicial refleja mejor su prioridad?",
      "options": {"A":"Empezar por el sueño y usar su duración como resultado principal.","B":"Acordar una meta de giro cómodo de la cabeza y reevaluar esa función en el seguimiento.","C":"Utilizar el dolor en reposo como único resultado del problema cervical.","D":"Establecer planes de igual intensidad para ambas molestias desde la primera visita."},
      "inference": "El paciente presenta dos molestias e identifica la limitación funcional concreta que más le importa.",
      "inference2": "Una meta de giro cervical acordada y medible responde a esa prioridad y ofrece un punto de comparación para el seguimiento.",
      "reasons": {"A":"El sueño puede quedar como preocupación secundaria porque no es el motivo principal de consulta.","B":"El plan empieza por la función que el paciente quiere recuperar y define cómo medir el progreso.","C":"El dolor en reposo puede cambiar independientemente del movimiento necesario para comprobar el tráfico.","D":"Dar el mismo peso a ambos problemas diluye la prioridad que el paciente ya identificó."}
    }
  },
  {
    "outlineArea": "modifyplan",
    "topic": "Modify the plan when relief does not improve function",
    "category": "strategies",
    "correctLabel": "D",
    "en": {
      "prompt": "A patient receiving care for stable shoulder discomfort reports less pain for a few hours after each of three visits. Between visits, reaching the kitchen shelf remains just as difficult as at baseline. What is the best next step in planning?",
      "options": {"A":"Continue the same plan based on the immediate pain relief.","B":"Shorten the interval between identical visits before reassessing function.","C":"Replace the reaching goal with the immediate pain rating.","D":"Reassess what limits reaching, adjust the plan, and track the same functional goal."},
      "inference": "Brief symptom relief has occurred, while the patient's function between visits has not improved.",
      "inference2": "Reassessing the barrier to reaching supports an informed adjustment, and retaining the original goal lets the clinician measure its effect.",
      "reasons": {"A":"Short-term relief alone does not show progress on the stated functional goal.","B":"Increasing frequency repeats the approach without clarifying what limits reaching.","C":"Changing the outcome loses the comparison that revealed the gap between relief and function.","D":"This responds to the limited functional progress and preserves a meaningful measure of improvement."}
    },
    "es": {
      "prompt": "Un paciente en tratamiento por una molestia estable de hombro refiere menos dolor durante unas horas después de cada una de tres visitas. Entre visitas, alcanzar el estante de la cocina sigue siendo tan difícil como al inicio. ¿Cuál es el mejor paso siguiente?",
      "options": {"A":"Continuar el mismo plan porque el dolor mejora justo después de cada visita.","B":"Acortar el intervalo entre visitas idénticas antes de reevaluar la función.","C":"Sustituir la meta de alcanzar el estante por la medición inmediata del dolor.","D":"Reevaluar qué limita el alcance, ajustar el plan y seguir midiendo la misma meta funcional."},
      "inference": "Se ha producido alivio breve de los síntomas, mientras que la función entre visitas no ha mejorado.",
      "inference2": "Reevaluar el obstáculo permite ajustar el plan con fundamento. Mantener la meta inicial permite medir el efecto del cambio.",
      "reasons": {"A":"El alivio breve por sí solo no demuestra progreso hacia la meta funcional acordada.","B":"Aumentar la frecuencia repite el abordaje sin aclarar qué limita el alcance.","C":"Cambiar el resultado medido elimina la comparación que mostró la diferencia entre alivio y función.","D":"Responde al escaso avance funcional y conserva una medida pertinente para evaluar la mejoría."}
    }
  },
  {
    "outlineArea": "explainplan",
    "topic": "Explain a traditional pattern and check understanding",
    "category": "strategies",
    "correctLabel": "A",
    "en": {
      "prompt": "After hearing the term “Spleen Qi deficiency,” a patient asks whether the practitioner has found damage to their spleen. Which response best explains the findings and the plan?",
      "options": {"A":"Explain the traditional pattern using the patient's symptoms, connect it to the agreed goal, and check their understanding.","B":"Repeat the pattern name and give the patient a glossary to read at home.","C":"Discuss the visit schedule and postpone explaining the term until symptoms change.","D":"Tell the patient that the pattern establishes the medical status of the spleen."},
      "inference": "The patient's question shows they understand the traditional term as a claim about an anatomical organ.",
      "inference2": "Plain language linked to the findings and care goal can clarify the intended meaning, and asking the patient to explain it back checks understanding.",
      "reasons": {"A":"It addresses the patient's concern, explains why the pattern matters to the plan, and checks what they understood.","B":"A glossary does not resolve the specific misunderstanding while the patient is asking about it.","C":"Scheduling information leaves the patient's concern about organ damage unanswered.","D":"A traditional pattern label cannot establish the medical status of an anatomical organ."}
    },
    "es": {
      "prompt": "Al oír «deficiencia de Qi de Bazo», un paciente pregunta si el profesional ha detectado daño en su bazo. ¿Qué respuesta explica mejor los hallazgos y el plan?",
      "options": {"A":"Explicar el patrón tradicional con los síntomas del paciente, relacionarlo con la meta acordada y comprobar qué entendió.","B":"Repetir el nombre del patrón y darle un glosario para leer en casa.","C":"Hablar del calendario de visitas y aplazar la explicación hasta que cambien sus síntomas.","D":"Decirle que el patrón determina el estado médico del bazo."},
      "inference": "La pregunta del paciente muestra que ha interpretado el término tradicional como una afirmación sobre un órgano anatómico.",
      "inference2": "Explicar el término en lenguaje sencillo y vincularlo con los hallazgos y la meta aclara su significado. Pedir al paciente que lo explique con sus propias palabras permite comprobar la comprensión.",
      "reasons": {"A":"Atiende la inquietud, explica la relación del patrón con el plan y comprueba qué entendió el paciente.","B":"El glosario no resuelve el malentendido concreto en el momento en que el paciente lo plantea.","C":"El calendario deja sin respuesta la inquietud sobre un posible daño orgánico.","D":"La denominación de un patrón tradicional no determina el estado médico de un órgano anatómico."}
    }
  },
  {
    "outlineArea": "selfcare",
    "topic": "Adapt a self-care plan to rotating shifts",
    "category": "strategies",
    "correctLabel": "C",
    "en": {
      "prompt": "A patient with rotating shifts wants to resume a brief relaxation exercise that previously helped them wind down. They stopped because the plan required the exercise at 9 p.m., when they often work. Which self-care plan best addresses the barrier?",
      "options": {"A":"Keep the 9 p.m. schedule and add a phone reminder.","B":"Recommend completing missed sessions together on days off.","C":"Choose a brief routine linked to the end of their waking period and record which shifts allow it.","D":"Choose a different exercise each shift and review only the total minutes at follow-up."},
      "inference": "The patient found the exercise useful. The fixed clock time made it difficult to follow on workdays.",
      "inference2": "A cue tied to their own schedule makes the routine more feasible, and recording completion by shift helps identify remaining barriers.",
      "reasons": {"A":"A reminder cannot make the exercise feasible when the patient is working at that time.","B":"Grouping sessions on days off does not support winding down on workdays.","C":"It keeps the useful exercise and adapts the timing to a schedule the patient can follow.","D":"Changing the exercise adds complexity, and total minutes do not reveal which shifts created the barrier."}
    },
    "es": {
      "prompt": "Un paciente que trabaja por turnos rotativos quiere retomar un ejercicio breve de relajación que le ayudaba a desconectarse. Lo abandonó porque el plan indicaba hacerlo a las 9 p. m., cuando a menudo está trabajando. ¿Qué plan de autocuidado aborda mejor la barrera?",
      "options": {"A":"Mantener el horario de las 9 p. m. y añadir un recordatorio en el teléfono.","B":"Recomendar que recupere las sesiones perdidas juntas en sus días libres.","C":"Acordar una rutina breve al final de su periodo de vigilia y anotar en qué turnos logra hacerla.","D":"Elegir un ejercicio distinto en cada turno y revisar solo el total de minutos en el seguimiento."},
      "inference": "El ejercicio le resultaba útil. El horario fijo dificultaba realizarlo en los días de trabajo.",
      "inference2": "Vincular la rutina con su propio horario la hace más viable. Anotar el cumplimiento por turno ayuda a identificar las barreras que persisten.",
      "reasons": {"A":"Un recordatorio no facilita realizar el ejercicio cuando el paciente está trabajando a esa hora.","B":"Acumular las sesiones en días libres no ayuda a relajarse al final de los días de trabajo.","C":"Mantiene el ejercicio útil y adapta el momento a un horario que el paciente puede seguir.","D":"Cambiar el ejercicio añade complejidad, y el total de minutos no identifica qué turnos dificultaron la práctica."}
    }
  },
  {
    "outlineArea": "diet",
    "topic": "Test meal size while keeping food choices steady",
    "category": "nutrition",
    "correctLabel": "B",
    "en": {
      "prompt": "A patient reports mild post-meal fullness after large dinners. They tolerate the same foods in smaller meals and report no difference between warm and room-temperature meals. Which advice best follows from this history?",
      "options": {"A":"Keep dinner the same size and serve it warmer.","B":"Try smaller evening portions, keep food choices similar, and track fullness.","C":"Remove several usual foods at once while keeping dinner size the same.","D":"Skip dinner on workdays and eat the same amount later at night."},
      "inference": "The patient tolerates the same foods in smaller servings, and reports no consistent effect from serving temperature.",
      "inference2": "Adjusting portion size first tests the clearest association and lets the patient compare symptoms without changing several variables at once.",
      "reasons": {"A":"Warming the meal changes a factor the patient did not identify as relevant and leaves the portion unchanged.","B":"Smaller portions reproduce the situation the patient tolerates better, and tracking allows reassessment.","C":"Eliminating several foods would make the response hard to interpret and does not address the consistent portion effect.","D":"Moving the same large amount later leaves the precipitating meal size unchanged."}
    },
    "es": {
      "prompt": "Un paciente refiere plenitud leve después de cenas abundantes. Tolera los mismos alimentos en comidas más pequeñas y no nota diferencias entre comidas tibias o a temperatura ambiente. ¿Qué recomendación se ajusta mejor a esta historia?",
      "options": {"A":"Mantener el tamaño de la cena y servirla más caliente.","B":"Probar porciones más pequeñas en la cena, mantener alimentos similares y registrar la plenitud.","C":"Eliminar varios alimentos habituales a la vez, manteniendo el tamaño de la cena.","D":"Saltarse la cena los días de trabajo y comer la misma cantidad más tarde por la noche."},
      "inference": "El paciente tolera los mismos alimentos en porciones menores y no refiere un efecto constante de la temperatura.",
      "inference2": "Ajustar primero el tamaño de la porción permite comprobar la asociación más clara y comparar los síntomas sin cambiar varias variables a la vez.",
      "reasons": {"A":"Calentar la cena modifica un factor que el paciente no identificó como relevante y deja la porción igual.","B":"Las porciones menores reproducen lo que tolera mejor, y el registro permite reevaluar la respuesta.","C":"Eliminar varios alimentos dificultaría interpretar la respuesta y deja sin abordar el efecto del tamaño de la porción.","D":"Comer la misma cantidad más tarde conserva el tamaño de comida asociado con la molestia."}
    }
  }
]
FOUNDATIONS_PLANNING, true, 32, JSON_THROW_ON_ERROR);

$lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
if (!$lock) {
    fwrite(STDERR, "El constructor está ocupado. Vuelve a intentar.\n");
    exit(1);
}
$exitcode = 0;
try {
    if (!in_array($examnumber, block_myprogress_foundations_exam_numbers($directory), true)
            || is_file("$directory/exam-$examnumber.json")) {
        throw new DomainException('Exam unavailable');
    }
    $saved = block_myprogress_foundations_read_drafts($directory);
    $published = block_myprogress_foundations_exam_questions($saved, $examnumber);
    $planningcount = count(array_filter($published, static fn(array $question): bool => $question['domain'] === 'planning'));
    $pendingcount = count(array_filter($saved, static fn(array $question): bool => $question['status'] === 'draft'
        && $question['domain'] === 'planning' && ($question['reservedExam'] ?? $question['reviewExam'] ?? null) === $examnumber));
    $slots = max(0, block_myprogress_foundations_exam_quotas()['planning'] - $planningcount - $pendingcount);
    $normalize = static fn(string $prompt): string => trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', core_text::strtolower($prompt)));
    $known = array_fill_keys(array_map($normalize, array_merge(
        array_column(array_column($saved, 'en'), 'prompt'), array_column(array_column($saved, 'es'), 'prompt')
    )), true);

    $prepared = [];
    foreach ($batch as $fields) {
        $id = 'FOM-' . substr(hash('sha256', 'exam3-treatment-planning:' . $fields['outlineArea']), 0, 24);
        $draft = block_myprogress_foundations_validate_draft($fields) + [
            'questionId' => $id,
            'domain' => 'planning',
            'category' => $fields['category'],
            'outlineArea' => $fields['outlineArea'],
            'chapter' => 'ch69',
            'topic' => $fields['topic'],
            'source' => 'Original Foundations application draft · Domain III',
            'status' => 'draft',
            'reviewExam' => $examnumber,
            'updated' => time(),
            'updatedBy' => (int)$USER->id,
        ];
        block_myprogress_foundations_require_mock_feedback($draft);
        if (!isset($saved[$id]) && !isset($known[$normalize($draft['en']['prompt'])])
                && !isset($known[$normalize($draft['es']['prompt'])])) {
            $prepared[$id] = $draft;
        }
    }
    $created = 0;
    foreach (array_slice($prepared, 0, $slots, true) as $id => $draft) {
        block_myprogress_foundations_write_draft($directory, $id, $draft, '');
        $created++;
    }
    echo "Exam 3 · $created borradores nuevos de Planificación del tratamiento.\n";
    echo $CFG->wwwroot . '/blocks/myprogress/admin-foundations-question-bank.php?lang=en&exam=3&statusfilter=examdraft&domainfilter=planning'
        . "#foundations-saved-drafts\n";
} catch (DomainException | RuntimeException | InvalidArgumentException | JsonException $failure) {
    fwrite(STDERR, "No se pudo completar el lote. Comprueba que el Exam 3 siga en preparación.\n");
    $exitcode = 1;
} finally {
    $lock->release();
}
exit($exitcode);
