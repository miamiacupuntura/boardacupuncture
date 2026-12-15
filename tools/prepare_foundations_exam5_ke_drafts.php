<?php
// This file is part of Moodle - http://moodle.org/.

/** Load the five revised Ke cycle questions as bilingual Exam 5 drafts. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);

$moodleroot = $argv[1] ?? '/var/www/html/moodle';
require($moodleroot . '/config.php');
require_once($moodleroot . '/blocks/myprogress/foundations-question-drafts.php');
require_once($moodleroot . '/blocks/myprogress/foundations-quiz-review.php');

$examnumber = 5;
$directory = $CFG->dataroot . '/foundations-question-drafts';
$sourceid = 'FQ-3aca0cae19d1f717db3680b7';
$letters = ['A', 'B', 'C', 'D'];

// Each entry contains its source row, key, and an English and Spanish version.
$batch = <<<'QUESTIONS'
1|B|Ke cycle: from Gallbladder to the Yin channel of Earth
In a Ke cycle diagram, the Gallbladder is the starting Yang channel. Which Yin channel belongs to the phase controlled by Wood?
Liver|Spleen|Lung|Kidney
The Gallbladder belongs to Wood.
Wood controls Earth. The Spleen is Earth's Yin channel.
The Liver is the Yin channel of Wood, the starting phase.
The Spleen belongs to Earth, the phase Wood controls.
The Lung belongs to Metal, which controls Wood.
The Kidney belongs to Water, which generates Wood.
En un esquema del ciclo Ke, la Vesícula Biliar es el canal Yang de partida. ¿Qué canal Yin corresponde a la fase que controla Madera?
Hígado|Bazo|Pulmón|Riñón
Vesícula Biliar pertenece a Madera.
Madera controla Tierra. Bazo es el canal Yin de Tierra.
Hígado es el canal Yin de Madera, la fase de partida.
Bazo pertenece a Tierra, la fase controlada por Madera.
Pulmón pertenece a Metal, que controla Madera.
Riñón pertenece a Agua, que genera Madera.

3|D|Ke cycle: follow the arrow from Small Intestine
In an exercise, a student starts at the Small Intestine channel and follows one Ke cycle arrow to the corresponding Yin channel. Which channel do they reach?
Heart|Kidney|Spleen|Lung
The Small Intestine is a Yang channel of Fire.
Fire controls Metal. The Yin channel of Metal is the Lung.
The Heart is the Yin channel of Fire, the starting phase.
Water controls Fire. Choosing the Kidney reverses the arrow.
Fire generates Earth. The Spleen would fit the generating cycle.
The Lung is the Yin channel of Metal, the phase Fire controls.
En un ejercicio, un estudiante parte del canal de Intestino Delgado y sigue una flecha del ciclo Ke hasta el canal Yin correspondiente. ¿A qué canal llega?
Corazón|Riñón|Bazo|Pulmón
Intestino Delgado es un canal Yang de Fuego.
Fuego controla Metal. El canal Yin de Metal es Pulmón.
Corazón es Yin de Fuego, la fase de partida.
Agua controla Fuego. Elegir Riñón invierte el sentido de la flecha.
Fuego genera Tierra. Bazo correspondería al ciclo de generación.
Pulmón es Yin de Metal, la fase controlada por Fuego.

5|A|Ke cycle: identify the Yin endpoint from Stomach
In a Ke cycle diagram, the Yang Stomach channel is already shown. Which Yin channel belongs at the end of the arrow leaving Earth?
Kidney|Spleen|Lung|Liver
The Stomach is the Yang channel of Earth. The arrow leaves that phase.
Earth controls Water. The Kidney is the Yin channel of Water.
The Kidney completes the Earth → Water relationship.
The Spleen is Yin Earth and would occupy the starting phase.
The Lung belongs to Metal, the phase Earth generates.
Wood controls Earth. The Liver would be at the start of an arrow pointing toward Earth.
En un diagrama del ciclo Ke, el canal Yang de Estómago ya está escrito. ¿Qué canal Yin debe colocarse en el extremo de la flecha que sale de Tierra?
Riñón|Bazo|Pulmón|Hígado
Estómago es Yang de Tierra. La flecha sale de esa fase.
Tierra controla Agua. Riñón es el canal Yin de Agua.
Riñón completa la relación Tierra → Agua.
Bazo es Yin de Tierra y estaría en el mismo punto de partida.
Pulmón pertenece a Metal, la fase que Tierra genera.
Madera controla Tierra. Hígado quedaría al inicio de una flecha que llega a Tierra.

7|C|Ke cycle: work back from Liver to the Yang channel
The Liver appears at the end of a controlling-cycle arrow. Which Yang channel belongs at the start of that arrow?
Stomach|Gallbladder|Large Intestine|Small Intestine
The Liver is the Yin channel of Wood. The task is to identify which phase controls Wood.
Metal controls Wood. Its Yang channel is the Large Intestine.
The Stomach is Yang Earth. Earth controls Water.
The Gallbladder is Yang Wood, the phase receiving the arrow.
The Large Intestine is Yang Metal, the phase that controls Wood.
The Small Intestine is Yang Fire. Fire controls Metal.
Hígado aparece al final de una flecha de control. ¿Qué canal Yang debe figurar al inicio de esa flecha?
Estómago|Vesícula Biliar|Intestino Grueso|Intestino Delgado
Hígado es Yin de Madera. La pregunta pide identificar qué fase controla Madera.
Metal controla Madera. Su canal Yang es Intestino Grueso.
Estómago es Yang de Tierra. Tierra controla Agua.
Vesícula Biliar es Yang de Madera, la fase que recibe la flecha.
Intestino Grueso es Yang de Metal, la fase que controla Madera.
Intestino Delgado es Yang de Fuego. Fuego controla Metal.

9|B|Ke cycle: distinguish the controlled phase from the same-phase pair
A student pairs the Bladder with the Kidney because both belong to Water. The exercise asks them to follow the Ke cycle from the Bladder. Which Yin channel should they choose?
Liver|Heart|Kidney|Spleen
The Bladder establishes Water as the starting phase. The exercise asks which phase Water controls.
Water controls Fire. The Heart is the Yin channel of Fire among the options.
The Liver belongs to Wood, which Water generates.
The Heart completes the Water → Fire relationship.
The Kidney belongs to Water. That pairing is based on sharing a phase.
The Spleen belongs to Earth, which controls Water.
Un estudiante empareja Vejiga con Riñón porque ambos pertenecen a Agua. El ejercicio pide seguir el ciclo Ke desde Vejiga. ¿Qué canal Yin debe elegir?
Hígado|Corazón|Riñón|Bazo
Vejiga fija Agua como fase de partida. El ejercicio pide la fase que Agua controla.
Agua controla Fuego. Corazón es el canal Yin de Fuego entre las opciones.
Hígado pertenece a Madera, que Agua genera.
Corazón completa la relación Agua → Fuego.
Riñón pertenece a Agua. Ese emparejamiento se basa en compartir fase.
Bazo pertenece a Tierra, que controla Agua.
QUESTIONS;

try {
    $source = block_myprogress_foundations_quiz_find($CFG->dataroot, $sourceid);
    $expectedpairs = [
        ['1. Gall-Bladder', '6. Spleen'],
        ['3. Small Intestine', '8. Lungs'],
        ['5. Stomach', '10. Kidneys.'],
        ['7. Large Intestine', '2. Liver'],
        ['9. Bladder', '4. Heart'],
    ];
    if ($source['type'] !== 'matching' || ($source['formattedEnglish']['pairs'] ?? []) !== $expectedpairs) {
        throw new DomainException('Las correspondencias de la pregunta #1271 cambian con respecto a la fuente revisada.');
    }

    $adminid = (int)get_admin()->id;
    $prepared = [];
    foreach (explode("\n\n", $batch) as $entry) {
        $lines = explode("\n", $entry);
        [$pair, $key, $topic] = explode('|', array_shift($lines), 3);
        $content = ['correctLabel' => $key];
        foreach (['en' => 0, 'es' => 8] as $language => $offset) {
            $content[$language] = [
                'prompt' => $lines[$offset],
                'options' => array_combine($letters, explode('|', $lines[$offset + 1])),
                'inference' => $lines[$offset + 2],
                'inference2' => $lines[$offset + 3],
                'reasons' => array_combine($letters, array_slice($lines, $offset + 4, 4)),
            ];
        }
        $draft = block_myprogress_foundations_validate_draft($content);
        block_myprogress_foundations_require_mock_feedback($draft);
        $id = 'FOM-' . substr(hash('sha256', "Foundations Ke cycle:$sourceid:$pair"), 0, 24);
        $prepared[$id] = $draft + [
            'questionId' => $id,
            'topic' => $topic,
            'source' => block_myprogress_foundations_quiz_reference($source) . " · Ke cycle · pair $pair",
            'domain' => 'differentiation',
            'category' => 'fiveelementspatterns',
            'outlineArea' => 'fiveelements',
            'chapter' => 'ch49',
            'status' => 'draft',
            'reviewExam' => $examnumber,
            'updated' => time(),
            'updatedBy' => $adminid,
        ];
    }

    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
    if (!$lock) {
        throw new RuntimeException('El banco está ocupado. Vuelve a ejecutar el comando.');
    }
    try {
        if (!in_array($examnumber, block_myprogress_foundations_exam_numbers($directory), true)
                || is_file("$directory/exam-$examnumber.json")) {
            throw new DomainException('Exam 5 debe existir y seguir en preparación.');
        }
        $saved = block_myprogress_foundations_read_drafts($directory);
        $en = array_fill_keys(array_column(array_column($saved, 'en'), 'prompt'), true);
        $es = array_fill_keys(array_column(array_column($saved, 'es'), 'prompt'), true);
        $created = 0;
        foreach ($prepared as $id => $draft) {
            if (isset($saved[$id]) || is_file("$directory/$id.json")
                    || isset($en[$draft['en']['prompt']]) || isset($es[$draft['es']['prompt']])) {
                echo "Ya existe una versión de: {$draft['topic']}\n";
                continue;
            }
            block_myprogress_foundations_write_draft($directory, $id, $draft, '');
            $created++;
        }
    } finally {
        $lock->release();
    }
    echo "Exam 5: $created borradores nuevos de Cinco Elementos.\n";
    echo $CFG->wwwroot . '/blocks/myprogress/admin-foundations-question-bank.php'
        . '?lang=es&exam=5&statusfilter=examdraft&outlinefilter=fiveelements#foundations-saved-drafts' . PHP_EOL;
} catch (Exception $failure) {
    fwrite(STDERR, "No se pudo completar la carga: " . $failure->getMessage() . PHP_EOL);
    exit(1);
}
