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
$batch = <<<'FOUNDATIONS_APPLICATION_GROUP'
[
  {
    "questionId": "FOM-8f419d7e69d0a55a3bf5f476",
    "domain": "assessment",
    "category": "diagnostics",
    "topic": "Listening: distinguishing voice from breathing findings",
    "chapter": "ch26",
    "source": "Foundations Board Guideline · I.B.1",
    "correctLabel": "D",
    "assessmentMethod": "listening",
    "prompt": "While a patient reads aloud, the voice becomes progressively softer. During the silent pauses between sentences, the breathing remains audible and regular. Which entry best documents the listening findings?",
    "options": [
      {
        "label": "A",
        "text": "Breathing becomes progressively faint during the pauses."
      },
      {
        "label": "B",
        "text": "Both the voice and breathing become progressively faint."
      },
      {
        "label": "C",
        "text": "The voice remains steady while breathing becomes irregular."
      },
      {
        "label": "D",
        "text": "Voice volume diminishes during speech; breathing remains regular during the pauses."
      }
    ],
    "explanation": "Inference step 1: Speech and silent pauses allow the examiner to assess two distinct sound sources.\n\nInference step 2: The change occurred in the patient’s voice. The sounds heard between sentences support documenting the breathing as regular.\n\nOption A: Incorrect. The change was heard during speech, and regular breathing was heard during the pauses.\n\nOption B: Incorrect. The vignette supports a change in voice volume only.\n\nOption C: Incorrect. This reverses the observed findings.\n\nOption D: Correct. This records both sound sources and describes what actually changed.",
    "translations": {
      "es": {
        "prompt": "Mientras un paciente lee en voz alta, el volumen de su voz disminuye progresivamente. Durante las pausas entre frases, la respiración sigue siendo audible y regular. ¿Qué anotación documenta mejor los hallazgos de la auscultación?",
        "options": [
          {
            "label": "A",
            "text": "La respiración se vuelve cada vez más débil durante las pausas."
          },
          {
            "label": "B",
            "text": "La voz y la respiración se vuelven cada vez más débiles."
          },
          {
            "label": "C",
            "text": "La voz permanece estable mientras la respiración se vuelve irregular."
          },
          {
            "label": "D",
            "text": "El volumen de la voz disminuye al hablar y la respiración sigue siendo regular durante las pausas."
          }
        ],
        "explanation": "Paso de inferencia 1: El habla y las pausas permiten evaluar dos fuentes de sonido distintas.\n\nPaso de inferencia 2: El cambio se produjo en la voz. Lo que se escuchó entre frases permite registrar la respiración como regular.\n\nOpción A: Incorrecta. El cambio se oyó al hablar y la respiración fue regular en las pausas.\n\nOpción B: Incorrecta. El caso solo indica un cambio en el volumen de la voz.\n\nOpción C: Incorrecta. Esta anotación invierte los hallazgos.\n\nOpción D: Correcta. Registra ambas fuentes de sonido y precisa cuál cambió."
      }
    }
  },
  {
    "questionId": "FOM-d902d6f32b5216093f1c6360",
    "domain": "differentiation",
    "category": "eightprinciples",
    "topic": "Eight Principles: distinguishing true Cold from apparent Heat",
    "chapter": "ch30",
    "source": "Foundations Quiz · Patterns according to the eight principles · #26",
    "correctLabel": "A",
    "outlineArea": "eightprinciples",
    "prompt": "A patient has scattered redness over both cheeks but is otherwise pale. The patient alternates between irritability and listlessness, prefers to lie curled up, and has a pale, wet tongue. Which interpretation best reconciles these findings?",
    "options": [
      {
        "label": "A",
        "text": "True Cold with false Heat"
      },
      {
        "label": "B",
        "text": "Full Cold"
      },
      {
        "label": "C",
        "text": "True Heat with false Cold"
      },
      {
        "label": "D",
        "text": "Full Heat"
      }
    ],
    "explanation": "Inference step 1: The pale, wet tongue, the pale face outside the cheeks, and the preference to curl up support Cold despite the localized redness.\n\nInference step 2: The localized blush and intermittent irritability are apparent Heat signs. The broader presentation indicates true Cold.\n\nOption A: Correct. This interpretation accounts for the dominant Cold signs and the misleading signs of Heat.\n\nOption B: Incorrect. Full Cold could explain some Cold signs, but does not best capture the coexistence of superficial Heat signs and listlessness.\n\nOption C: Incorrect. True Heat would be supported by stronger interior Heat signs, such as a red, dry tongue.\n\nOption D: Incorrect. Full Heat does not explain the pale, wet tongue and the desire to curl up.",
    "translations": {
      "es": {
        "prompt": "Un paciente presenta enrojecimiento disperso en ambas mejillas, pero el resto de la cara está pálido. Alterna entre irritabilidad y apatía, prefiere permanecer recostado y encogido, y tiene la lengua pálida y húmeda. ¿Qué interpretación explica mejor estos hallazgos?",
        "options": [
          {
            "label": "A",
            "text": "Frío verdadero con Calor falso"
          },
          {
            "label": "B",
            "text": "Frío de Plenitud"
          },
          {
            "label": "C",
            "text": "Calor verdadero con Frío falso"
          },
          {
            "label": "D",
            "text": "Calor de Plenitud"
          }
        ],
        "explanation": "Paso de inferencia 1: La lengua pálida y húmeda, la palidez fuera de las mejillas y la postura encogida orientan a Frío a pesar del enrojecimiento localizado.\n\nPaso de inferencia 2: El rubor localizado y la irritabilidad intermitente son signos aparentes de Calor. El conjunto orienta a Frío verdadero.\n\nOpción A: Correcta. Explica tanto el predominio de los signos de Frío como los signos engañosos de Calor.\n\nOpción B: Incorrecta. El Frío de Plenitud explica parte del cuadro, pero integra peor los signos superficiales de Calor y la apatía.\n\nOpción C: Incorrecta. El Calor verdadero se apoyaría en signos interiores más claros, como una lengua roja y seca.\n\nOpción D: Incorrecta. El Calor de Plenitud no explica la lengua pálida y húmeda ni la preferencia por permanecer encogido."
      }
    }
  },
  {
    "questionId": "FOM-59481f1d104cccd66593d67b",
    "domain": "planning",
    "category": "nutrition",
    "topic": "Dietary counseling: adapting meal temperature to digestive Cold",
    "chapter": "ch69",
    "source": "Foundations Board Guideline · III.6",
    "correctLabel": "C",
    "outlineArea": "diet",
    "prompt": "A patient reports abdominal discomfort after iced smoothies and uncooked meals. The same portions of gently cooked foods served warm are better tolerated. Which dietary advice best applies Chinese medicine principles to the reported response?",
    "options": [
      {
        "label": "A",
        "text": "Keep serving the meals cold and reduce the portions instead."
      },
      {
        "label": "B",
        "text": "Increase the proportion of uncooked foods while keeping the same meal schedule."
      },
      {
        "label": "C",
        "text": "Try mostly warm, cooked meals and track whether the discomfort changes."
      },
      {
        "label": "D",
        "text": "Add strongly heating spices to every meal regardless of how the patient tolerates them."
      }
    ],
    "explanation": "Inference step 1: The response varies with food preparation and serving temperature even though portions are comparable.\n\nInference step 2: A trial of foods the patient already tolerates better applies the warming approach and lets the clinician reassess the response.\n\nOption A: Incorrect. The portions are comparable in the history, so reducing portions leaves the temperature association unaddressed.\n\nOption B: Incorrect. More uncooked food does not follow the better tolerance of warm, cooked meals.\n\nOption C: Correct. This matches the observed response and includes a way to evaluate the change.\n\nOption D: Incorrect. Aggressively heating every meal goes beyond the findings and ignores individual tolerance.",
    "translations": {
      "es": {
        "prompt": "Un paciente refiere malestar abdominal después de tomar batidos con hielo y comer alimentos crudos. Tolera mejor las mismas porciones de alimentos cocidos servidos calientes. ¿Qué recomendación dietética aplica mejor los principios de la medicina china a la respuesta descrita?",
        "options": [
          {
            "label": "A",
            "text": "Mantener las comidas frías y reducir el tamaño de las porciones."
          },
          {
            "label": "B",
            "text": "Aumentar la proporción de alimentos crudos y mantener el mismo horario de comidas."
          },
          {
            "label": "C",
            "text": "Probar comidas predominantemente calientes y cocidas y observar cómo cambia el malestar."
          },
          {
            "label": "D",
            "text": "Añadir especias muy calientes a todas las comidas sin tener en cuenta la tolerancia."
          }
        ],
        "explanation": "Paso de inferencia 1: La respuesta cambia con la preparación y la temperatura de los alimentos aunque las porciones sean comparables.\n\nPaso de inferencia 2: Probar los alimentos que el paciente ya tolera mejor aplica el principio de calentar y permite reevaluar la respuesta.\n\nOpción A: Incorrecta. Las porciones eran comparables, por lo que reducirlas deja sin atender la relación con la temperatura.\n\nOpción B: Incorrecta. Aumentar los alimentos crudos no sigue la mejor tolerancia a las comidas calientes y cocidas.\n\nOpción C: Correcta. Sigue la respuesta observada y permite evaluar el efecto del cambio.\n\nOpción D: Incorrecta. Calentar intensamente todas las comidas excede lo que indican los hallazgos e ignora la tolerancia individual."
      }
    }
  },
  {
    "questionId": "FOM-0629c6becfc34fe669cb35b9",
    "domain": "planning",
    "category": "strategies",
    "topic": "Treatment principle: weak voice with impaired urinary control",
    "chapter": "ch69",
    "source": "Foundations Quiz · Treatment Strategies · #13",
    "correctLabel": "B",
    "outlineArea": "principles",
    "prompt": "A patient reports recurrent urinary leakage and frequent clear urination at night, together with lower back soreness. The voice is weak, and the patient tires easily and becomes short of breath on exertion. Which Chinese medicine treatment principle best addresses both clusters of findings?",
    "options": [
      {
        "label": "A",
        "text": "Tonify Kidney Qi to improve urinary control"
      },
      {
        "label": "B",
        "text": "Tonify Kidney and Lung Qi to improve urinary control"
      },
      {
        "label": "C",
        "text": "Tonify Kidney Yang, drain Damp-Heat, and invigorate Blood"
      },
      {
        "label": "D",
        "text": "Dispel Damp-Cold and tonify Qi"
      }
    ],
    "explanation": "Inference step 1: Frequent clear urination and lower back soreness support Kidney Qi deficiency. A weak voice and exertional breathlessness also support Lung Qi deficiency.\n\nInference step 2: A principle addressing both systems accounts for the urinary and respiratory findings together.\n\nOption A: Incorrect. This addresses the urinary cluster but leaves the Lung Qi findings unaddressed.\n\nOption B: Correct. Supporting Kidney and Lung Qi matches both clusters and the stated objective of improving urinary control.\n\nOption C: Incorrect. The case lacks the urinary burning and other findings needed to support Damp-Heat or clear evidence of Blood stasis.\n\nOption D: Incorrect. This does not adequately account for the simultaneous signs of Kidney and Lung Qi deficiency.",
    "translations": {
      "es": {
        "prompt": "Un paciente refiere escapes urinarios recurrentes y micción frecuente y clara durante la noche, junto con molestias lumbares. Habla con voz débil, se cansa con facilidad y le falta el aire con el esfuerzo. ¿Qué principio de tratamiento de medicina china aborda mejor ambos grupos de hallazgos?",
        "options": [
          {
            "label": "A",
            "text": "Tonificar el Qi de Riñón para mejorar el control urinario"
          },
          {
            "label": "B",
            "text": "Tonificar el Qi de Riñón y de Pulmón para mejorar el control urinario"
          },
          {
            "label": "C",
            "text": "Tonificar el Yang de Riñón, drenar la Humedad-Calor y activar la Sangre"
          },
          {
            "label": "D",
            "text": "Dispersar la Humedad-Frío y tonificar el Qi"
          }
        ],
        "explanation": "Paso de inferencia 1: La micción frecuente y clara y las molestias lumbares orientan a deficiencia de Qi de Riñón. La voz débil y la falta de aire con el esfuerzo también apoyan una deficiencia de Qi de Pulmón.\n\nPaso de inferencia 2: Un principio que aborda ambos sistemas integra los hallazgos urinarios y respiratorios.\n\nOpción A: Incorrecta. Aborda los síntomas urinarios y deja sin atender los hallazgos de deficiencia de Qi de Pulmón.\n\nOpción B: Correcta. Apoyar el Qi de Riñón y de Pulmón corresponde a ambos grupos y al objetivo de mejorar el control urinario.\n\nOpción C: Incorrecta. El caso carece de ardor urinario y otros signos que apoyen Humedad-Calor o de evidencia clara de estasis de Sangre.\n\nOpción D: Incorrecta. No explica adecuadamente la coexistencia de signos de deficiencia de Qi de Riñón y Pulmón."
      }
    }
  }
]
FOUNDATIONS_APPLICATION_GROUP;

$examnumber = 2;
fwrite(STDOUT, "Cargando cuatro borradores bilingües para Exam $examnumber.\n");
try {
    $drafts = array_map('block_myprogress_foundations_import_draft', json_decode($batch, true, 32, JSON_THROW_ON_ERROR));
    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
    if (!$lock) {
        throw new RuntimeException('No se pudo obtener acceso de escritura al inventario. Vuelve a ejecutar el comando.');
    }
    try {
        if (is_file("$directory/exam-$examnumber.json")) {
            throw new RuntimeException("Exam $examnumber ya está publicado.");
        }
        if (!in_array($examnumber, block_myprogress_foundations_exam_numbers($directory), true)) {
            throw new RuntimeException("Exam $examnumber no existe en el banco de Foundations.");
        }
        $revisions = [];
        $existing = block_myprogress_foundations_read_drafts($directory, $revisions);
        $ready = 0;
        foreach ($drafts as $draft) {
            $id = $draft['questionId'];
            $current = $existing[$id] ?? null;
            $reviewurl = $CFG->wwwroot . "/blocks/myprogress/admin-foundations-question-bank.php?lang=en&exam=$examnumber&draft=$id";
            if ($current !== null) {
                if ($current['status'] === 'published') {
                    $publishedexam = (int) ($current['examNumber'] ?? 1);
                    fwrite(STDOUT, "$id ya está publicada en Exam $publishedexam.\n");
                    continue;
                }
                if ($current['status'] !== 'draft' || ($current['reservedExam'] ?? $examnumber) !== $examnumber) {
                    $destination = $current['reservedExam'] ?? 'sin examen';
                    fwrite(STDOUT, "$id conserva su estado {$current['status']} y su destino $destination.\n");
                    continue;
                }
                if (isset($current['reservedExam'])) {
                    $ready++;
                    fwrite(STDOUT, "$id ya está como borrador de Exam $examnumber. $reviewurl\n");
                    continue;
                }
                $draft = $current;
            }
            $draft['reservedExam'] = $examnumber;
            $draft['updated'] = time();
            block_myprogress_foundations_write_draft($directory, $id, $draft, $revisions[$id] ?? '');
            $ready++;
            fwrite(STDOUT, "$id guardada como borrador de Exam $examnumber. $reviewurl\n");
        }
        fwrite(STDOUT, "$ready de 4 preguntas disponibles como borrador en Exam $examnumber.\n");
    } finally {
        $lock->release();
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
