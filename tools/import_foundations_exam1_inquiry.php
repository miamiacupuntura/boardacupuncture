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
    "questionId": "FOM-cd46f36446a977d92ec205cc",
    "domain": "assessment",
    "category": "diagnostics",
    "topic": "Inquiry: timing of cramping and bowel movements",
    "assessmentMethod": "inquiry",
    "chapter": "ch24",
    "source": "Foundations Board Guideline · I.C.2 and I.C.3",
    "correctLabel": "B",
    "prompt": "A patient reports recurrent lower abdominal cramping and urgent bowel movements. The two symptoms often occur around the same time. Which follow-up question would best clarify how the cramping relates to defecation?",
    "options": [
      {
        "label": "A",
        "text": "Do the cramps tend to occur on days when you skip breakfast?"
      },
      {
        "label": "B",
        "text": "When do the cramps start relative to a bowel movement, and what happens to them afterward?"
      },
      {
        "label": "C",
        "text": "Has your stool become harder or softer since the symptoms started?"
      },
      {
        "label": "D",
        "text": "Does the sensation of urgency wake you during the night?"
      }
    ],
    "explanation": "Inference step 1: The patient has reported two symptoms and their approximate timing, but their sequence and the effect of defecation remain unclear.\n\nInference step 2: Asking when the cramping begins and whether it changes afterward establishes whether it precedes defecation and whether defecation affects it.\n\nOption A: Incorrect. This explores a possible dietary trigger while leaving the relation to defecation unclear.\n\nOption B: Correct. This clarifies the sequence and any relief or worsening after defecation.\n\nOption C: Incorrect. Stool consistency adds useful information but leaves the sequence unresolved.\n\nOption D: Incorrect. Nighttime urgency describes a time pattern without showing how defecation affects cramping.",
    "translations": {
      "es": {
        "prompt": "Un paciente refiere cólicos recurrentes en la parte baja del abdomen y urgencia para defecar. Ambos síntomas suelen ocurrir casi al mismo tiempo. ¿Qué pregunta de seguimiento aclararía mejor la relación entre el cólico y la defecación?",
        "options": [
          {
            "label": "A",
            "text": "¿Los cólicos suelen aparecer los días en que no desayuna?"
          },
          {
            "label": "B",
            "text": "¿Cuándo empieza el cólico con respecto a la evacuación y qué ocurre con el dolor después?"
          },
          {
            "label": "C",
            "text": "¿Las heces se han vuelto más duras o más blandas desde que comenzaron los síntomas?"
          },
          {
            "label": "D",
            "text": "¿La urgencia para defecar lo despierta por la noche?"
          }
        ],
        "explanation": "Paso de inferencia 1: El paciente ha descrito dos síntomas y su proximidad en el tiempo, pero aún falta precisar la secuencia y el efecto de la evacuación.\n\nPaso de inferencia 2: Preguntar cuándo comienza el cólico y cómo cambia después permite establecer si precede a la evacuación y si esta modifica el dolor.\n\nOpción A: Incorrecta. Explora un posible desencadenante alimentario y deja sin aclarar la relación con la defecación.\n\nOpción B: Correcta. Aclara la secuencia y si el dolor mejora o empeora después de evacuar.\n\nOpción C: Incorrecta. La consistencia de las heces aporta información útil y deja sin resolver la secuencia.\n\nOpción D: Incorrecta. La urgencia nocturna describe un horario sin aclarar cómo la defecación modifica el dolor."
      }
    }
  },
  {
    "questionId": "FOM-eea5f13570b50e838f5d9315",
    "domain": "assessment",
    "category": "diagnostics",
    "topic": "Inquiry: occupational exposure and symptom timing",
    "assessmentMethod": "inquiry",
    "chapter": "ch24",
    "source": "Foundations Board Guideline · I.C.4",
    "correctLabel": "D",
    "prompt": "After starting a new job, a patient notices throat irritation and hoarseness near the end of work shifts. Both improve on days off. Which question best investigates a possible occupational contributor?",
    "options": [
      {
        "label": "A",
        "text": "How long does your voice take to recover after you wake up on a day off?"
      },
      {
        "label": "B",
        "text": "Have you had similar throat symptoms at another time of year?"
      },
      {
        "label": "C",
        "text": "Which drinks, if any, soothe your throat after work?"
      },
      {
        "label": "D",
        "text": "What tasks are you doing when symptoms start, and are you around dust, fumes, or prolonged voice use?"
      }
    ],
    "explanation": "Inference step 1: The onset after a job change and improvement away from work make shift-related exposures or vocal demands worth exploring.\n\nInference step 2: Linking symptom onset to specific tasks can distinguish possible irritant exposure from sustained voice use and clarify what deserves further assessment.\n\nOption A: Incorrect. Recovery time describes the course without identifying a workplace task or exposure.\n\nOption B: Incorrect. Seasonal recurrence may suggest a separate contributor but does not characterize the work setting.\n\nOption C: Incorrect. A soothing drink identifies what relieves symptoms rather than what happens when they start.\n\nOption D: Correct. This connects symptom onset to work activities and checks two plausible workplace contributors.",
    "translations": {
      "es": {
        "prompt": "Después de empezar un trabajo nuevo, un paciente nota irritación de garganta y ronquera hacia el final de los turnos. Ambos síntomas mejoran en sus días libres. ¿Qué pregunta ayuda más a investigar un posible factor laboral?",
        "options": [
          {
            "label": "A",
            "text": "¿Cuánto tarda en recuperarse su voz después de despertar en un día libre?"
          },
          {
            "label": "B",
            "text": "¿Ha tenido síntomas de garganta parecidos en otra época del año?"
          },
          {
            "label": "C",
            "text": "¿Qué bebidas, si alguna, le alivian la garganta después del trabajo?"
          },
          {
            "label": "D",
            "text": "¿Qué tareas realiza cuando empiezan los síntomas y está expuesto a polvo, vapores o al uso prolongado de la voz?"
          }
        ],
        "explanation": "Paso de inferencia 1: El inicio tras un cambio de trabajo y la mejoría en días libres justifican explorar las exposiciones y las exigencias de la voz durante el turno.\n\nPaso de inferencia 2: Relacionar el comienzo de los síntomas con tareas concretas ayuda a diferenciar una posible exposición a irritantes del uso sostenido de la voz.\n\nOpción A: Incorrecta. El tiempo de recuperación describe la evolución sin identificar una tarea o exposición laboral.\n\nOpción B: Incorrecta. La recurrencia estacional puede orientar hacia otro factor, pero aporta poco sobre las condiciones del trabajo.\n\nOpción C: Incorrecta. Una bebida que alivia señala qué mejora los síntomas y deja sin explorar su inicio.\n\nOpción D: Correcta. Relaciona el inicio con las tareas del turno y explora dos posibles factores laborales."
      }
    }
  },
  {
    "questionId": "FOM-2ba2d96d4a90f375d361a62b",
    "domain": "assessment",
    "category": "diagnostics",
    "topic": "Inquiry: verifying a family history of headaches",
    "assessmentMethod": "inquiry",
    "chapter": "ch24",
    "source": "Foundations Board Guideline · I.C.5",
    "correctLabel": "A",
    "prompt": "A patient with recurrent headaches says, “My mother and sister get headaches too, so I think we all have migraines.” The patient’s own headache history has already been documented. Which follow-up would best clarify the family health history?",
    "options": [
      {
        "label": "A",
        "text": "Did either relative receive a diagnosis for her headaches, and about how old was she when they began?"
      },
      {
        "label": "B",
        "text": "Do your headaches interfere with the same daily activities as theirs?"
      },
      {
        "label": "C",
        "text": "Do you and your relatives notice headaches after eating similar foods?"
      },
      {
        "label": "D",
        "text": "Do you tend to use the same over-the-counter medicine for your headaches?"
      }
    ],
    "explanation": "Inference step 1: Headaches in two first-degree relatives are relevant, but the patient is inferring a shared diagnosis.\n\nInference step 2: Asking about diagnoses and age at onset distinguishes documented history from the patient’s assumption and describes when the condition appeared in each relative.\n\nOption A: Correct. This clarifies what was diagnosed in each relative and the timing of onset.\n\nOption B: Incorrect. Comparing daily limitations clarifies impact but cannot establish what was diagnosed.\n\nOption C: Incorrect. Shared triggers may be worth exploring without resolving whether the relatives had the same condition.\n\nOption D: Incorrect. Use of the same medicine describes symptom management and offers little information about diagnosis or onset.",
    "translations": {
      "es": {
        "prompt": "Un paciente con cefaleas recurrentes dice: «Mi madre y mi hermana también tienen dolores de cabeza, así que creo que los tres tenemos migraña». La historia de las cefaleas del propio paciente ya está documentada. ¿Qué pregunta de seguimiento aclararía mejor sus antecedentes familiares?",
        "options": [
          {
            "label": "A",
            "text": "¿Alguna de ellas recibió un diagnóstico por sus cefaleas y qué edad tenía aproximadamente cuando comenzaron?"
          },
          {
            "label": "B",
            "text": "¿Sus dolores de cabeza interfieren con las mismas actividades diarias que los de ellas?"
          },
          {
            "label": "C",
            "text": "¿Usted y sus familiares notan dolor de cabeza después de consumir alimentos similares?"
          },
          {
            "label": "D",
            "text": "¿Suelen utilizar el mismo medicamento de venta libre para el dolor de cabeza?"
          }
        ],
        "explanation": "Paso de inferencia 1: Las cefaleas en dos familiares de primer grado son relevantes, pero el diagnóstico compartido es una suposición del paciente.\n\nPaso de inferencia 2: Preguntar por los diagnósticos y la edad de inicio permite distinguir los antecedentes documentados de esa suposición y situar la aparición de los síntomas en cada familiar.\n\nOpción A: Correcta. Aclara qué se diagnosticó en cada familiar y cuándo comenzaron los síntomas.\n\nOpción B: Incorrecta. Comparar las limitaciones diarias aclara el impacto, pero no establece qué se diagnosticó.\n\nOpción C: Incorrecta. Los desencadenantes compartidos pueden explorarse sin que eso aclare si las familiares tenían la misma afección.\n\nOpción D: Incorrecta. Usar el mismo medicamento describe el manejo de los síntomas y aporta poca información sobre su diagnóstico o inicio."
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
