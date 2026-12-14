<?php
// This file is part of Moodle - http://moodle.org/.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);
require('/var/www/html/moodle/config.php');
require_once($CFG->dirroot . '/blocks/myprogress/foundations-question-drafts.php');

$directory = $CFG->dataroot . '/foundations-question-drafts';
$batch = <<<'FOUNDATIONS_INQUIRY'
[
  {
    "questionId": "FOM-b91f977541f43cb17e0a89ae",
    "domain": "assessment",
    "category": "diagnostics",
    "topic": "Inquiry: measuring change in everyday activity",
    "assessmentMethod": "inquiry",
    "chapter": "ch24",
    "source": "Foundations Board Guideline · I.C.1 and I.C.2",
    "correctLabel": "B",
    "prompt": "A patient says, “I get tired more easily than I used to.” The patient climbs the same stairs at home every day. Which follow-up question best measures how much the patient’s ability to carry out this activity has changed?",
    "options": [
      {
        "label": "A",
        "text": "On a scale from zero to ten, how tired do you feel after climbing the stairs today?"
      },
      {
        "label": "B",
        "text": "How many flights could you climb before needing to stop last month, and how many can you climb now?"
      },
      {
        "label": "C",
        "text": "How long do you need to rest after climbing the stairs today?"
      },
      {
        "label": "D",
        "text": "Does the tiredness feel like leg heaviness or a general lack of energy?"
      }
    ],
    "explanation": "Inference step 1: The patient reports a change over time. A single rating or description of present symptoms does not establish the previous level of function.\n\nInference step 2: Comparing the number of flights the patient could climb before stopping, then and now, measures the change using the same activity and the same endpoint.\n\nOption A: Incorrect. This rates current symptom intensity without providing a baseline for comparison.\n\nOption B: Correct. Using the same staircase and the same stopping point makes the change in everyday function measurable.\n\nOption C: Incorrect. Recovery time describes what happens after the current activity and leaves the previous capacity unknown.\n\nOption D: Incorrect. The quality of fatigue can help characterize the complaint, but it does not measure change in activity tolerance.",
    "translations": {
      "es": {
        "prompt": "Un paciente dice: «Me canso con más facilidad que antes». Sube las mismas escaleras de su casa todos los días. ¿Qué pregunta de seguimiento permite medir mejor cuánto ha cambiado su capacidad para realizar esa actividad?",
        "options": [
          {
            "label": "A",
            "text": "En una escala de cero a diez, ¿qué tan cansado se siente después de subir las escaleras hoy?"
          },
          {
            "label": "B",
            "text": "¿Cuántos tramos podía subir el mes pasado antes de tener que detenerse y cuántos puede subir ahora?"
          },
          {
            "label": "C",
            "text": "¿Cuánto tiempo necesita descansar después de subir las escaleras hoy?"
          },
          {
            "label": "D",
            "text": "¿Siente pesadez en las piernas o una falta de energía general?"
          }
        ],
        "explanation": "Paso de inferencia 1: El paciente refiere un cambio a lo largo del tiempo. Una sola puntuación o descripción de los síntomas actuales no establece su capacidad previa.\n\nPaso de inferencia 2: Comparar cuántos tramos podía subir antes de detenerse y cuántos puede subir ahora mide el cambio con la misma actividad y el mismo punto de referencia.\n\nOpción A: Incorrecta. Mide la intensidad actual del síntoma sin aportar una referencia previa.\n\nOpción B: Correcta. Usar la misma escalera y el mismo criterio para detenerse permite medir el cambio en la función cotidiana.\n\nOpción C: Incorrecta. El tiempo de recuperación describe lo que sucede después de la actividad actual y deja sin aclarar la capacidad previa.\n\nOpción D: Incorrecta. La cualidad del cansancio ayuda a describirlo, pero no mide cuánto ha cambiado la tolerancia a la actividad."
      }
    }
  }
]
FOUNDATIONS_INQUIRY;

try {
    $drafts = array_map('block_myprogress_foundations_import_draft', json_decode($batch, true, 32, JSON_THROW_ON_ERROR));
    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
    if (!$lock) {
        throw new RuntimeException('No se pudo obtener acceso de escritura al inventario. Vuelve a ejecutar el comando.');
    }
    try {
        if (is_file("$directory/exam-1.json")) {
            throw new RuntimeException('Exam 1 ya está publicado.');
        }
        $revisions = [];
        $existing = block_myprogress_foundations_read_drafts($directory, $revisions);
        foreach ($drafts as $draft) {
            $id = $draft['questionId'];
            $current = $existing[$id] ?? null;
            if ($current !== null) {
                if ($current['status'] !== 'draft' || ($current['reservedExam'] ?? 1) !== 1
                        || $current['domain'] !== 'assessment'
                        || block_myprogress_foundations_assessment_method($current, []) !== 'inquiry') {
                    fwrite(STDERR, "$id ya existe con otra asignación, clasificación o estado. Se conservó tal como estaba.\n");
                    continue;
                }
                $draft = $current;
                if (isset($draft['reservedExam'])) {
                    fwrite(STDOUT, "$id ya está como borrador de Exam 1.\n");
                    continue;
                }
            }
            $draft['reservedExam'] = 1;
            $draft['updated'] = time();
            block_myprogress_foundations_write_draft($directory, $id, $draft, $revisions[$id] ?? '');
            fwrite(STDOUT, "$id guardada como borrador de Exam 1.\n");
        }
    } finally {
        $lock->release();
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
