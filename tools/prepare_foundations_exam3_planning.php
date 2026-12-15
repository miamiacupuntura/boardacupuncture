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
    "topic": "Prioritize the branch while retaining the root plan",
    "category": "rootbranch",
    "correctLabel": "B",
    "en": {
      "prompt": "A patient has an established Spleen Qi deficiency pattern with longstanding fatigue and loose stools. Today bloating is the main limitation after an unusually large meal. The case has already been assessed, and the clinician identifies the bloating as a temporary branch manifestation. Which treatment sequence best reflects that assessment?",
      "options": {
        "A": "Address the underlying deficiency only and defer reevaluating the new bloating.",
        "B": "Address the bothersome bloating first, then reassess and continue care for the underlying deficiency.",
        "C": "Focus on relieving bloating and stop tracking the longstanding fatigue and stools.",
        "D": "Treat the two goals at equal intensity until the longstanding symptoms resolve."
      },
      "inference": "The longstanding pattern is the root. The recent bloating is a branch manifestation and is currently limiting the patient.",
      "inference2": "The immediate priority can shift to the branch while the root remains part of the plan after reassessment.",
      "reasons": {
        "A": "Focusing only on the root leaves the immediate limitation unaddressed.",
        "B": "This sequence reflects the temporary priority and keeps follow-up care for the established root pattern.",
        "C": "Relieving the branch does not establish that the longstanding deficiency has resolved.",
        "D": "Equal emphasis overlooks the case finding that the new bloating is the immediate priority."
      }
    },
    "es": {
      "prompt": "Un paciente presenta un patrón establecido de deficiencia de Qi de Bazo, con cansancio y heces blandas de larga evolución. Hoy su principal limitación es la distensión abdominal tras una comida inusualmente abundante. El caso ya fue evaluado y el profesional identifica la distensión como una manifestación temporal de la rama. ¿Qué secuencia refleja mejor esa evaluación?",
      "options": {
        "A": "Abordar solo la deficiencia de base y posponer la reevaluación de la distensión.",
        "B": "Abordar primero la distensión que causa la molestia, reevaluar y continuar la atención de la deficiencia de base.",
        "C": "Centrarse en aliviar la distensión y dejar de observar el cansancio y las heces.",
        "D": "Tratar ambos objetivos con la misma intensidad hasta que desaparezcan los síntomas de larga evolución."
      },
      "inference": "El patrón de larga evolución constituye la raíz. La distensión reciente es una manifestación de la rama y actualmente limita al paciente.",
      "inference2": "La prioridad inmediata puede pasar a la rama, mientras la raíz sigue formando parte del plan después de reevaluar.",
      "reasons": {
        "A": "Centrarse únicamente en la raíz deja sin atender la limitación inmediata.",
        "B": "La secuencia atiende la prioridad temporal y conserva el seguimiento del patrón de base.",
        "C": "Aliviar la rama no demuestra que se haya resuelto la deficiencia de larga evolución.",
        "D": "Dar la misma intensidad a ambos objetivos pasa por alto que la distensión reciente es la prioridad inmediata."
      }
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
    "category": "prevention",
    "correctLabel": "C",
    "en": {
      "prompt": "A patient with rotating shifts wants to resume a brief gentle breathing exercise that previously helped them wind down. They stopped because the plan required the exercise at 9 p.m., when they often work. Which self-care plan best addresses the barrier?",
      "options": {
        "A": "Keep the 9 p.m. schedule and add a phone reminder.",
        "B": "Recommend completing missed sessions together on days off.",
        "C": "Choose a brief routine linked to the end of their waking period and record which shifts allow it.",
        "D": "Choose a different exercise each shift and review only the total minutes at follow-up."
      },
      "inference": "The patient found the exercise useful. The fixed clock time made it difficult to follow on workdays.",
      "inference2": "A cue tied to their own schedule makes the routine more feasible, and recording completion by shift helps identify remaining barriers.",
      "reasons": {
        "A": "A reminder cannot make the exercise feasible when the patient is working at that time.",
        "B": "Grouping sessions on days off does not support winding down on workdays.",
        "C": "It keeps the useful exercise and adapts the timing to a schedule the patient can follow.",
        "D": "Changing the exercise adds complexity, and total minutes do not reveal which shifts created the barrier."
      }
    },
    "es": {
      "prompt": "Un paciente que trabaja por turnos rotativos quiere retomar un ejercicio breve de respiración suave que le ayudaba a desconectarse. Lo abandonó porque el plan indicaba hacerlo a las 9 p. m., cuando a menudo está trabajando. ¿Qué plan de autocuidado aborda mejor la barrera?",
      "options": {
        "A": "Mantener el horario de las 9 p. m. y añadir un recordatorio en el teléfono.",
        "B": "Recomendar que recupere las sesiones perdidas juntas en sus días libres.",
        "C": "Acordar una rutina breve al final de su periodo de vigilia y anotar en qué turnos logra hacerla.",
        "D": "Elegir un ejercicio distinto en cada turno y revisar solo el total de minutos en el seguimiento."
      },
      "inference": "El ejercicio le resultaba útil. El horario fijo dificultaba realizarlo en los días de trabajo.",
      "inference2": "Vincular la rutina con su propio horario la hace más viable. Anotar el cumplimiento por turno ayuda a identificar las barreras que persisten.",
      "reasons": {
        "A": "Un recordatorio no facilita realizar el ejercicio cuando el paciente está trabajando a esa hora.",
        "B": "Acumular las sesiones en días libres no ayuda a relajarse al final de los días de trabajo.",
        "C": "Mantiene el ejercicio útil y adapta el momento a un horario que el paciente puede seguir.",
        "D": "Cambiar el ejercicio añade complejidad, y el total de minutos no identifica qué turnos dificultaron la práctica."
      }
    }
  },
  {
    "outlineArea": "diet",
    "topic": "Choose moistening foods when Dryness is established",
    "category": "nutrition",
    "correctLabel": "B",
    "en": {
      "prompt": "A review case describes dry, hard stools and a dry mouth. The Chinese medicine assessment identifies Dryness as the focus of dietary counseling. The patient asks how to replace a daily meal of dry crackers. Which change best matches the dietary objective?",
      "options": {
        "A": "Replace the crackers with a dry, heavily spiced snack.",
        "B": "Try a moist cooked meal such as rice congee with tender vegetables and review tolerance.",
        "C": "Replace the crackers with a dry meal of toasted grains and roasted nuts.",
        "D": "Keep the crackers and add strongly warming seasonings."
      },
      "inference": "Dryness is the stated focus and the current meal is dry. The dietary decision should address the quality of the food rather than intensify its heating effect.",
      "inference2": "A moist cooked meal fits the moistening objective and a follow-up allows the practitioner to assess tolerance.",
      "reasons": {
        "A": "The dry replacement retains the quality being addressed and strong spice does not meet the moistening goal.",
        "B": "The preparation supplies moisture while allowing the patient to try a tolerable replacement.",
        "C": "Toasting the grains and roasting the nuts keeps the meal relatively dry.",
        "D": "Adding strong warming seasonings changes temperature characteristics while keeping the meal dry."
      }
    },
    "es": {
      "prompt": "Un caso de revisión describe heces secas y duras y sequedad de boca. La evaluación de medicina china identifica la Sequedad como objetivo de la orientación alimentaria. El paciente pregunta con qué podría sustituir una comida diaria de galletas saladas secas. ¿Qué cambio se ajusta mejor al objetivo alimentario?",
      "options": {
        "A": "Sustituir las galletas por un refrigerio seco y muy condimentado.",
        "B": "Probar una preparación cocida y húmeda, como gachas de arroz con verduras tiernas, y revisar la tolerancia.",
        "C": "Sustituir las galletas por una comida seca de cereales tostados y frutos secos asados.",
        "D": "Mantener las galletas y añadir condimentos de naturaleza muy caliente."
      },
      "inference": "La Sequedad es el objetivo señalado y la comida habitual es seca. La decisión debe centrarse en la cualidad del alimento sin intensificar su efecto calentador.",
      "inference2": "Una preparación cocida y húmeda encaja con el objetivo de humedecer. El seguimiento permite evaluar la tolerancia.",
      "reasons": {
        "A": "El sustituto conserva la sequedad que se quiere abordar y los condimentos intensos no cumplen el objetivo de humedecer.",
        "B": "La preparación aporta humedad y permite probar un sustituto que el paciente pueda tolerar.",
        "C": "Tostar los cereales y asar los frutos secos mantiene la comida relativamente seca.",
        "D": "Los condimentos cambian la naturaleza térmica, mientras la comida sigue siendo seca."
      }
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
    $revisions = [];
    $saved = block_myprogress_foundations_read_drafts($directory, $revisions);
    $published = block_myprogress_foundations_exam_questions($saved, $examnumber);
    $planningcount = count(array_filter($published, static fn(array $question): bool => $question['domain'] === 'planning'));
    $pendingcount = count(array_filter($saved, static fn(array $question): bool => $question['status'] === 'draft'
        && $question['domain'] === 'planning' && ($question['reservedExam'] ?? $question['reviewExam'] ?? null) === $examnumber));
    $slots = max(0, block_myprogress_foundations_exam_quotas()['planning'] - $planningcount - $pendingcount);
    $normalize = static fn(string $prompt): string => trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', core_text::strtolower($prompt)));
    $known = array_fill_keys(array_map($normalize, array_merge(
        array_column(array_column($saved, 'en'), 'prompt'), array_column(array_column($saved, 'es'), 'prompt')
    )), true);

    // Replace only the untouched older versions of these three drafts.
    $previous = [
        'priorities' => ['Prioritize a patient-defined functional goal', 'strategies',
            '7cebb398af36ba59b0b638387f454455b0e4dc072ee02e4930e96ce7000bfcfe'],
        'selfcare' => ['Adapt a self-care plan to rotating shifts', 'strategies',
            '92b4cc1f25a7559059117842237c8d160c89c599eb907c55b994b6b56c942c45'],
        'diet' => ['Test meal size while keeping food choices steady', 'nutrition',
            '31b237ba30047fe287c4138574e59cee1f28cd71e1eacdd32e8932e3f37c2e35'],
    ];
    $prepared = [];
    $updates = [];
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
        $existing = $saved[$id] ?? null;
        if ($existing === null) {
            if (!isset($known[$normalize($draft['en']['prompt'])]) && !isset($known[$normalize($draft['es']['prompt'])])) {
                $prepared[$id] = $draft;
            }
            continue;
        }
        $prior = $previous[$fields['outlineArea']] ?? null;
        if ($prior === null || $existing['status'] !== 'draft' || $existing['domain'] !== 'planning'
                || ($existing['reviewExam'] ?? null) !== $examnumber || isset($existing['reservedExam'])
                || $existing['topic'] !== $prior[0] || $existing['category'] !== $prior[1]
                || ($existing['chapter'] ?? '') !== 'ch69' || ($existing['outlineArea'] ?? '') !== $fields['outlineArea']
                || ($existing['source'] ?? '') !== $draft['source']) {
            continue;
        }
        $contenthash = hash('sha256', json_encode([$existing['en'], $existing['es']], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        if ($contenthash === $prior[2] && $existing['correctLabel'] === $draft['correctLabel']) {
            $updates[$id] = array_replace($existing, $draft);
        }
    }
    foreach ($updates as $id => $draft) {
        block_myprogress_foundations_write_draft($directory, $id, $draft, $revisions[$id]);
    }
    $created = 0;
    foreach (array_slice($prepared, 0, $slots, true) as $id => $draft) {
        block_myprogress_foundations_write_draft($directory, $id, $draft, '');
        $created++;
    }
    echo "Exam 3 · $created borradores nuevos y " . count($updates) . " actualizados.\n";
    echo $CFG->wwwroot . '/blocks/myprogress/admin-foundations-question-bank.php?lang=en&exam=3&statusfilter=examdraft&domainfilter=planning'
        . "#foundations-saved-drafts\n";
} catch (DomainException | RuntimeException | InvalidArgumentException | JsonException $failure) {
    fwrite(STDERR, "No se pudo completar el lote. Comprueba que el Exam 3 siga en preparación.\n");
    $exitcode = 1;
} finally {
    $lock->release();
}
exit($exitcode);
