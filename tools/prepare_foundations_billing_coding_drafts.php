<?php
// This file is part of Moodle - http://moodle.org/.

/** Prepare bilingual billing and coding drafts for the Foundations exams after Exam 5. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);

$moodleroot = $argv[1] ?? '/var/www/html/moodle';
require($moodleroot . '/config.php');
require_once($moodleroot . '/blocks/myprogress/foundations-question-drafts.php');

$directory = $CFG->dataroot . '/foundations-question-drafts';
$letters = ['A', 'B', 'C', 'D'];
$batch = <<<'QUESTIONS'
99202|B|Coding 99202: choosing the new-patient level by decision-making|CPT · office/outpatient evaluation and management
An eligible clinician sees a new patient in an outpatient office, performs a medically appropriate history and exam, and documents straightforward medical decision-making. No procedure is performed. Total visit time is not documented. Which code is supported when the level is selected by medical decision-making?|99212|99202|99203|97810|Because total time is unavailable, the exercise uses the documented medical decision-making and patient status.|Straightforward medical decision-making for this new-patient office evaluation supports 99202.|99212 is an established-patient office evaluation code.|99202 matches a new patient and straightforward medical decision-making. The level can be selected by decision-making when documented.|99203 calls for low rather than straightforward medical decision-making when using that method.|97810 is a procedure code. No acupuncture was performed.
Un profesional habilitado atiende a un paciente nuevo en consulta ambulatoria, realiza una anamnesis y exploración apropiadas y documenta toma de decisiones médicas sencilla. No realiza ningún procedimiento. La nota no indica el tiempo total. ¿Qué código se sustenta al seleccionar el nivel por la toma de decisiones médicas?|99212|99202|99203|97810|Como no se dispone del tiempo total, el ejercicio se basa en la toma de decisiones documentada y en la condición de paciente nuevo.|La toma de decisiones sencilla en esta evaluación ambulatoria de un paciente nuevo sustenta el código 99202.|99212 corresponde a una evaluación ambulatoria de un paciente establecido.|99202 concuerda con un paciente nuevo y toma de decisiones sencilla. El nivel puede seleccionarse por la toma de decisiones cuando está documentada.|99203 requiere toma de decisiones de baja complejidad en lugar de sencilla cuando se usa ese criterio.|97810 es un código de procedimiento. No se realizó acupuntura.

99203|D|Coding 99203: count clinician time on the date of service|CPT · office/outpatient evaluation and management
During a new-patient office visit, an eligible clinician spends 26 minutes evaluating the patient and 7 minutes documenting the evaluation later that same day. A staff member separately spends 10 minutes rooming the patient. No procedure is performed. When selecting the E/M level by time, which code is supported?|99202|99213|99204|99203|The clinician's evaluation and same-day documentation count in this exercise. Staff time is separate.|The clinician totals 33 minutes, meeting the 30-minute threshold for a new-patient 99203 visit.|The documented time reaches the higher 30-minute new-patient level.|99213 belongs to the established-patient family.|99204 requires at least 45 minutes when time determines the level.|The 33 qualifying minutes meet the 99203 threshold for a new patient.
Durante la consulta ambulatoria de un paciente nuevo, un profesional habilitado pasa 26 minutos evaluándolo y 7 minutos documentando la evaluación ese mismo día. Por separado, un miembro del personal dedica 10 minutos a preparar al paciente en la sala. No se realiza ningún procedimiento. Si se elige el nivel de evaluación y manejo por tiempo, ¿qué código se sustenta?|99202|99213|99204|99203|En este ejercicio cuentan la evaluación y la documentación que realiza el profesional ese día. El tiempo del personal se contabiliza por separado.|El profesional suma 33 minutos, lo que alcanza el umbral de 30 minutos de 99203 para un paciente nuevo.|El tiempo documentado alcanza el nivel superior de 30 minutos para un paciente nuevo.|99213 pertenece a la familia de códigos para pacientes establecidos.|99204 requiere al menos 45 minutos si el nivel se determina por tiempo.|Los 33 minutos que cuentan cumplen el umbral de 99203 para un paciente nuevo.

99212|C|Coding 99212: a brief established-patient follow-up|CPT · office/outpatient evaluation and management
An established patient returns to the clinic for evaluation of a resolved complaint and a brief follow-up plan. An eligible clinician documents 12 minutes of total E/M time on the visit date. The patient spent another 12 minutes waiting. No procedure is performed. Which code is supported by time?|99202|99213|99212|99211|The clinical follow-up is for an established patient. Waiting in the clinic is outside the documented clinician time.|The 12 minutes meet the 10-minute threshold for 99212 and fall short of the 20-minute threshold for 99213.|99202 is for new patients.|The documented clinician time does not reach 20 minutes.|This fits the documented established-patient evaluation when using time.|99211 does not represent the documented clinician E/M level supported by the 12 minutes.
Un paciente establecido regresa a la clínica para evaluar una molestia ya resuelta y acordar un breve seguimiento. Un profesional habilitado documenta 12 minutos totales de evaluación y manejo el día de la consulta. El paciente pasó otros 12 minutos en la sala de espera. No se realiza ningún procedimiento. ¿Qué código se sustenta por tiempo?|99202|99213|99212|99211|Es una consulta de seguimiento de un paciente establecido. El tiempo en sala de espera queda fuera del tiempo profesional documentado.|Los 12 minutos alcanzan el umbral de 10 minutos de 99212 y quedan por debajo del umbral de 20 minutos de 99213.|99202 corresponde a pacientes nuevos.|El tiempo documentado del profesional no alcanza los 20 minutos.|Corresponde a la evaluación documentada de un paciente establecido cuando se usa el criterio de tiempo.|99211 no representa el nivel de evaluación y manejo por el profesional sustentado por los 12 minutos.

99213|A|Coding 99213: distinguish evaluation time from a separate procedure|CPT · office/outpatient evaluation and management
For an established patient, the note supports a separately documented, medically necessary E/M service. An eligible clinician documents 24 minutes of qualifying E/M work on the visit date and separately records 15 minutes for a procedure. Select only the E/M level by time.|99213|99212|99215|99203|The level is based on the established patient's separately documented E/M time. The time spent on the procedure is excluded.|The 24 qualifying minutes meet the 20-minute threshold for 99213 and are below the next level's 30-minute threshold.|99213 corresponds to the established patient's documented E/M time.|The time supports the next level above 99212.|99215 requires at least 40 minutes of qualifying E/M time. The separate procedure does not raise the E/M total.|99203 is in the new-patient office visit family.
En un paciente establecido, la nota sustenta un servicio médicamente necesario de evaluación y manejo documentado por separado. Un profesional habilitado registra 24 minutos de trabajo que cuentan para evaluación y manejo ese día y, por separado, 15 minutos de un procedimiento. Elige únicamente el nivel de evaluación y manejo por tiempo.|99213|99212|99215|99203|El nivel depende del tiempo documentado por separado para evaluar y manejar al paciente establecido. El tiempo del procedimiento se excluye.|Los 24 minutos que cuentan cumplen el umbral de 20 minutos de 99213 y quedan por debajo de los 30 minutos del nivel siguiente.|99213 corresponde al tiempo de evaluación y manejo documentado para el paciente establecido.|El tiempo sustenta el nivel siguiente a 99212.|99215 requiere al menos 40 minutos de evaluación y manejo que cuenten. El procedimiento separado no aumenta ese total.|99203 pertenece a la familia de consultas ambulatorias de pacientes nuevos.

97010|C|Coding 97010: identify the modality documented|CPT · physical medicine modality descriptors
A modality log records application of an ordinary cold pack to the shoulder during supervised care. No electrical stimulation, traction or ultrasound is documented. For this code-description exercise, which CPT code identifies the recorded modality?|97012|97014|97010|97035|The log identifies the treatment as application of a cold pack.|In the CPT descriptor set, 97010 is the category for hot or cold packs. Reimbursement is a separate question.|97012 identifies mechanical traction. The note describes pack application.|97014 identifies unattended electrical stimulation. No current was delivered.|97010 describes the recorded hot or cold pack modality.|97035 identifies therapeutic ultrasound. The note does not describe ultrasound.
En el registro de modalidades consta la aplicación de una compresa fría común en el hombro durante la atención supervisada. No se documentan estimulación eléctrica, tracción ni ultrasonido. En este ejercicio sobre descripciones de códigos, ¿qué código CPT identifica la modalidad registrada?|97012|97014|97010|97035|El registro identifica el tratamiento como aplicación de una compresa fría.|En las descripciones CPT, 97010 corresponde a compresas calientes o frías. El reembolso se evalúa por separado.|97012 identifica tracción mecánica. La nota describe el uso de una compresa.|97014 identifica estimulación eléctrica no atendida. No se aplicó corriente.|97010 describe la modalidad registrada de compresa caliente o fría.|97035 identifica ultrasonido terapéutico. La nota no describe ultrasonido.

97014|B|Coding 97014: distinguish unattended stimulation from electroacupuncture|CPT · physical medicine modality descriptors
Surface electrodes were placed for electrical stimulation. The device ran without continuous one-on-one attendance, and no needles were used. For this exercise, identify the CPT modality by its description. Which code fits?|97032|97014|97813|97010|Surface electrodes identify an electrical modality. The documentation also distinguishes unattended stimulation from direct individual attendance.|The CPT descriptor for unattended electrical stimulation is 97014. Electroacupuncture requires needles, which were absent here.|97032 describes an attended electrical stimulation modality involving direct contact.|97014 is the descriptor for the unattended electrical stimulation documented here.|97813 describes an initial electroacupuncture service. Surface electrodes alone do not establish needling.|97010 describes heat or cold packs, which are absent from the note.
Se colocaron electrodos superficiales para estimulación eléctrica. El equipo funcionó sin atención individual continua y no se usaron agujas. En este ejercicio, identifica la modalidad por su descripción CPT. ¿Qué código encaja?|97032|97014|97813|97010|Los electrodos superficiales identifican una modalidad eléctrica. La nota también distingue la estimulación no atendida de la atención individual directa.|La descripción CPT de estimulación eléctrica no atendida corresponde a 97014. La electroacupuntura requiere agujas, que no se usaron.|97032 describe una modalidad de estimulación eléctrica atendida con contacto directo.|97014 es la descripción para la estimulación eléctrica no atendida documentada.|97813 describe un servicio inicial de electroacupuntura. Los electrodos superficiales por sí solos no acreditan punción.|97010 describe compresas calientes o frías, que no figuran en la nota.

97011|D|Coding check: distinguish 97011 from acupuncture add-on 97811|Foundations Quiz · ICD and CPT Codes · Acupuncture additional service
A draft claim already includes 97810 for the first 15 minutes of acupuncture without electrical stimulation. The note supports another 15 minutes of personal contact with needle reinsertion and no electrical stimulation. The billing template suggests 97011 for the additional service. Which code belongs on the additional line after reviewing the note?|97011|97810|97814|97811|The added service includes an additional documented 15 minutes of personal contact and needle reinsertion without current.|The qualifying additional acupuncture service without electrical stimulation is represented by 97811. A template entry cannot establish the correct code.|The template entry does not match the documented add-on acupuncture service.|97810 identifies the initial service, already accounted for.|97814 is the additional electroacupuncture service and requires electrical stimulation.|97811 matches the additional documented acupuncture service without electrical stimulation.
Un borrador de reclamación ya incluye 97810 por los primeros 15 minutos de acupuntura sin estimulación eléctrica. La nota sustenta otros 15 minutos de atención directa con reinserción de agujas y sin estimulación eléctrica. La plantilla propone 97011 para el servicio adicional. Tras revisar la nota, ¿qué código corresponde a la línea adicional?|97011|97810|97814|97811|El servicio adicional incluye 15 minutos más de atención directa documentada con reinserción de agujas y sin corriente.|El servicio adicional de acupuntura sin estimulación eléctrica se representa con 97811. La sugerencia de una plantilla no establece el código correcto.|La entrada de la plantilla no coincide con el servicio adicional de acupuntura documentado.|97810 identifica el servicio inicial, que ya se registró.|97814 corresponde al servicio adicional de electroacupuntura y requiere estimulación eléctrica.|97811 coincide con el servicio adicional documentado de acupuntura sin estimulación eléctrica.

97013|A|Coding check: distinguish 97013 from initial electroacupuncture 97813|Foundations Quiz · ICD and CPT Codes · Initial electroacupuncture
An auditor sees 97013 on a charge worksheet. The visit note documents one initial 15-minute period of one-on-one acupuncture with electrical stimulation delivered through inserted needles. There was no additional period. Which CPT code fits the service documented in the note?|97813|97013|97014|97814|Stimulation through needles identifies electroacupuncture. The note supports one initial period of qualifying personal contact.|The initial electroacupuncture service corresponds to 97813. Adding minutes or following a look-alike entry would change what the claim represents.|97813 identifies the initial documented electroacupuncture service.|A similar number on a worksheet does not identify the initial electroacupuncture service.|97014 describes unattended electrical stimulation rather than acupuncture through needles with personal contact.|97814 identifies an additional electroacupuncture service. The note documents one initial period only.
Un auditor ve 97013 en una hoja de cargos. La nota documenta un período inicial de 15 minutos de acupuntura con atención directa individual y estimulación eléctrica a través de agujas insertadas. No hubo período adicional. ¿Qué código CPT corresponde al servicio documentado?|97813|97013|97014|97814|La estimulación a través de agujas identifica electroacupuntura. La nota sustenta un período inicial de atención directa que cumple el criterio.|El servicio inicial de electroacupuntura corresponde a 97813. Añadir minutos o seguir un número parecido cambiaría lo que representa la reclamación.|97813 identifica el servicio inicial de electroacupuntura documentado.|Un número parecido en la hoja de cargos no identifica el servicio inicial de electroacupuntura.|97014 describe estimulación eléctrica no atendida, una modalidad distinta de la acupuntura con agujas y atención directa.|97814 identifica un servicio adicional de electroacupuntura. La nota documenta solo un período inicial.
QUESTIONS;

$normalize = static fn(string $text): string =>
    trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', core_text::strtolower($text)));

try {
    if (!isset(block_myprogress_foundations_exam_topics()['billingcoding'])) {
        throw new DomainException('Instala primero la versión del banco que incluye Billing and Coding.');
    }
    $prepared = [];
    $userid = (int)get_admin()->id;
    foreach (explode("\n\n", trim($batch)) as $entry) {
        [$heading, $english, $spanish] = explode("\n", $entry, 3);
        [$code, $key, $topic, $source] = explode('|', $heading, 4);
        $content = ['correctLabel' => $key];
        foreach (['en' => $english, 'es' => $spanish] as $locale => $text) {
            $parts = explode('|', $text);
            if (count($parts) !== 11) {
                throw new InvalidArgumentException("Faltan campos de $locale: $topic");
            }
            $content[$locale] = [
                'prompt' => $parts[0], 'options' => array_combine($letters, array_slice($parts, 1, 4)),
                'inference' => $parts[5], 'inference2' => $parts[6],
                'reasons' => array_combine($letters, array_slice($parts, 7, 4)),
            ];
        }
        $draft = block_myprogress_foundations_validate_draft($content);
        block_myprogress_foundations_require_mock_feedback($draft);
        $id = 'FOM-' . substr(hash('sha256', 'Foundations subsequent exams billing and coding:' . $code), 0, 24);
        $prepared[$id] = $draft + [
            'questionId' => $id, 'topic' => $topic, 'source' => $source,
            'domain' => 'planning', 'category' => 'billingcoding', 'outlineArea' => 'priorities', 'chapter' => 'unclassified',
            'status' => 'draft', 'updated' => time(), 'updatedBy' => $userid,
        ];
    }

    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
    if (!$lock) {
        throw new RuntimeException('El banco está ocupado. Vuelve a ejecutar el mismo comando.');
    }
    try {
        $saved = block_myprogress_foundations_read_drafts($directory);
        $usedexams = [];
        foreach (array_intersect_key($saved, $prepared) as $draft) {
            $assigned = block_myprogress_foundations_published_exam_number($draft) ?? $draft['reservedExam'] ?? $draft['reviewExam'] ?? 0;
            $usedexams[$assigned] = true;
        }
        $draftsbyexam = [];
        foreach ($saved as $draft) {
            $assigned = $draft['reservedExam'] ?? $draft['reviewExam'] ?? null;
            if (($draft['status'] ?? '') === 'draft' && $assigned !== null) {
                $draftsbyexam[$assigned][] = $draft;
            }
        }
        $exams = [];
        foreach (block_myprogress_foundations_exam_numbers($directory) as $exam) {
            if ($exam <= 5 || isset($usedexams[$exam]) || is_file("$directory/exam-$exam.json")) {
                continue;
            }
            $coverage = array_merge(array_values(block_myprogress_foundations_exam_questions($saved, $exam)),
                $draftsbyexam[$exam] ?? []);
            if (count(array_filter($coverage, static fn(array $item): bool => $item['domain'] === 'planning'))
                    >= block_myprogress_foundations_exam_quotas()['planning']) {
                continue;
            }
            $exams[$exam] = count(array_filter($coverage, static fn(array $item): bool => ($item['category'] ?? '') === 'billingcoding'));
        }
        // Use exams with no billing question first, then fill in exam-number order.
        asort($exams, SORT_NUMERIC);
        $exams = array_keys($exams);

        $corpus = array_merge(array_values($saved),
            json_decode(require($moodleroot . '/blocks/myprogress/foundations-exam-candidates.php'), true, 32, JSON_THROW_ON_ERROR));
        foreach (block_myprogress_foundations_exam_numbers($directory, true) as $exam) {
            $snapshot = json_decode(file_get_contents("$directory/exam-$exam.json"), true, 32, JSON_THROW_ON_ERROR);
            array_push($corpus, ...array_values($snapshot['questions'] ?? []));
        }
        $stems = [];
        foreach (['en', 'es'] as $locale) {
            $stems[$locale] = array_fill_keys(array_map($normalize, array_column(array_column($corpus, $locale), 'prompt')), true);
        }
        $created = 0;
        $pending = 0;
        foreach ($prepared as $id => $draft) {
            if (isset($saved[$id]) || is_file("$directory/$id.json")
                    || isset($stems['en'][$normalize($draft['en']['prompt'])])
                    || isset($stems['es'][$normalize($draft['es']['prompt'])])) {
                echo "Ya existe: {$draft['topic']}\n";
                continue;
            }
            if (!$exams) {
                $pending++;
                echo "Sin cupo en otro examen en preparación: {$draft['topic']}\n";
                continue;
            }
            $exam = array_shift($exams);
            block_myprogress_foundations_write_draft($directory, $id, $draft + ['reviewExam' => $exam], '');
            $created++;
            echo "Exam $exam: {$draft['topic']}\n";
            echo $CFG->wwwroot . '/blocks/myprogress/admin-foundations-question-bank.php'
                . "?lang=es&exam=$exam&draft=$id#foundations-preview" . PHP_EOL;
        }
        echo "$created borradores nuevos. $pending quedaron sin cargar por falta de cupo.\n";
    } finally {
        $lock->release();
    }
} catch (Exception $failure) {
    fwrite(STDERR, "Moodle detuvo la carga: " . $failure->getMessage() . PHP_EOL);
    exit(1);
}
