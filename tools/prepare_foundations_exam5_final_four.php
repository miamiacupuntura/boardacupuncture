<?php
// This file is part of Moodle - http://moodle.org/.

/** Prepare the last four bilingual planning drafts for Foundations Exam 5. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);

$revisebilling = in_array('--revise-billing', $argv, true);
$arguments = array_values(array_diff(array_slice($argv, 1), ['--revise-billing']));
$moodleroot = $arguments[0] ?? '/var/www/html/moodle';
require($moodleroot . '/config.php');
require_once($moodleroot . '/blocks/myprogress/foundations-question-drafts.php');

$examnumber = 5;
$directory = $CFG->dataroot . '/foundations-question-drafts';
$letters = ['A', 'B', 'C', 'D'];
$batch = <<<'QUESTIONS'
pharmacology|modifyplan|unclassified|B|Pharmacology: reconsider new dryness after oxybutynin|DailyMed · oxybutynin prescribing information, adverse reactions
A patient's dry mouth worsened soon after starting oxybutynin. Their earlier symptom history did not suggest a Yin-deficiency pattern. How should the practitioner use the new finding when reviewing the acupuncture plan?|Reclassify the pattern as Yin deficiency on the basis of dry mouth alone.|Review the timing and the rest of the pattern, and advise the patient to discuss bothersome dryness with the prescriber.|Recommend stopping oxybutynin briefly to see if the mouth dryness resolves.|Keep the previous pattern and omit the dryness from the follow-up assessment.|Oxybutynin has antimuscarinic effects, and dry mouth is a recognized adverse effect.|The medication timing changes the interpretation of an isolated clue. Reassessing the full pattern and referring medication concerns to the prescriber preserves a sound basis for the plan.|An isolated symptom after a medication change is insufficient to establish Yin deficiency.|This accounts for a plausible medication effect, reassesses the pattern and keeps prescribing decisions with the prescriber.|Stopping the medication is a prescribing decision that requires discussion with the prescriber.|Recording the symptom and its timing matters even if the traditional pattern ultimately stays the same.
La sequedad bucal de un paciente empeoró poco después de iniciar oxibutinina. Sus síntomas previos no apuntaban a un patrón de deficiencia de Yin. ¿Cómo debe usar el profesional el nuevo hallazgo al revisar el plan de acupuntura?|Reclasificar el patrón como deficiencia de Yin basándose únicamente en la boca seca.|Revisar cuándo empezó la sequedad y los demás hallazgos, y sugerir al paciente que consulte con quien le recetó el medicamento si la sequedad le molesta.|Recomendar suspender la oxibutinina por unos días para ver si cede la sequedad.|Mantener el patrón previo y omitir la sequedad en la reevaluación.|La oxibutinina tiene efectos antimuscarínicos y la boca seca es un efecto adverso reconocido.|La cronología del medicamento cambia el valor de este hallazgo aislado. Reevaluar el patrón completo y remitir las dudas sobre la medicación a quien la indicó da una base más sólida al plan.|Un síntoma aislado tras un cambio de medicación es insuficiente para establecer deficiencia de Yin.|Considera un posible efecto del medicamento, reevalúa el patrón y deja las decisiones de prescripción en manos de quien lo indicó.|La suspensión es una decisión sobre la medicación que requiere consultar con quien la recetó.|Conviene documentar la sequedad y el momento en que apareció, aunque al final se mantenga el mismo patrón.

floridalaw|priorities|unclassified|D|Florida law: verify an acupuncture license before scheduling care|Florida Department of Health · MQA License Verification
A Florida clinic is scheduling acupuncture patients with a new practitioner. The practitioner presents a national certification certificate and an old Florida license card. Which step best establishes the current state licensure status before scheduling independent acupuncture visits?|Accept the national credential as verification of the current Florida license.|Record the old license number and assume the license remains active.|Ask a participating insurer whether it has issued a provider number.|Check the Florida Department of Health license verification record for the practitioner and confirm the current status.|National certification and an older card do not establish the current status of a Florida professional license.|The state licensing record allows the clinic to confirm licensure status for the identified practitioner before scheduling visits.|A national credential does not answer whether the state license is currently active.|The old number helps locate the record, but the card alone does not show its current status.|Insurer enrollment addresses payment arrangements and does not replace state license verification.|The Department of Health record directly addresses the Florida license status the clinic needs to establish.
Una clínica de Florida va a programar citas de acupuntura con un nuevo profesional. Este presenta un certificado nacional y una tarjeta antigua de licencia de Florida. ¿Qué paso permite comprobar mejor el estado actual de la licencia estatal antes de programar consultas independientes?|Aceptar la certificación nacional como verificación de la licencia vigente en Florida.|Registrar el número de la tarjeta antigua y suponer que la licencia sigue activa.|Preguntar a una aseguradora participante si le ha asignado un número de proveedor.|Consultar el registro de verificación de licencias del Departamento de Salud de Florida y confirmar el estado actual del profesional.|La certificación nacional y una tarjeta antigua no acreditan el estado actual de una licencia profesional de Florida.|El registro estatal permite confirmar el estado de la licencia del profesional identificado antes de programar las consultas.|La certificación nacional no responde si la licencia estatal está activa en la actualidad.|El número antiguo ayuda a localizar el registro, pero la tarjeta por sí sola no muestra su estado actual.|La inscripción con una aseguradora se refiere a los pagos y no sustituye la verificación de la licencia estatal.|El registro del Departamento de Salud aporta directamente el dato de la licencia de Florida que necesita la clínica.

billingcoding|priorities|unclassified|A|Billing and coding: initial consultation for a new patient (99202)|CPT 99202 · Office or other outpatient evaluation and management for a new patient
A new patient comes to an outpatient clinic for an initial evaluation before deciding whether to start acupuncture. A clinician eligible to bill evaluation and management documents a medically appropriate history and examination, straightforward medical decision-making, and 18 minutes of total clinician time on the date of the visit. No needling is performed. Which CPT code best fits the documented visit?|99202: New-patient office or outpatient evaluation and management.|99203: New-patient office or outpatient evaluation and management at the next level.|99212: Established-patient office or outpatient evaluation and management.|97810: Initial acupuncture service without electrical stimulation.|This is a new-patient outpatient evaluation and management visit. The clinician took the history, examined the patient and assessed the concerns before any procedure.|Straightforward decision-making supports 99202. The 18 minutes of documented total time also meet its 15-minute threshold and fall short of the 30-minute threshold for 99203.|This matches the patient status, the type of encounter and the documented level of service.|99203 requires low-complexity medical decision-making or at least 30 minutes when selecting the code by time. The record supports neither.|99212 is for an established patient. The case specifies a new patient.|97810 describes acupuncture performed without electrical stimulation. The visit only involved evaluation and management.
Un paciente nuevo acude a una clínica ambulatoria para una consulta inicial antes de decidir si empezará acupuntura. Un profesional habilitado para facturar servicios de evaluación y manejo documenta una anamnesis y una exploración apropiadas, toma de decisiones médicas sencilla y 18 minutos de tiempo profesional total el día de la consulta. No se realiza punción. ¿Qué código CPT corresponde mejor a la consulta documentada?|99202: Evaluación y manejo ambulatorios de paciente nuevo.|99203: Evaluación y manejo ambulatorios de paciente nuevo en el nivel siguiente.|99212: Evaluación y manejo ambulatorios de paciente establecido.|97810: Servicio inicial de acupuntura sin estimulación eléctrica.|Es una consulta ambulatoria de evaluación y manejo de un paciente nuevo. El profesional obtuvo la historia clínica, examinó al paciente y evaluó sus motivos de consulta antes de cualquier procedimiento.|La toma de decisiones sencilla sustenta 99202. Los 18 minutos documentados también cumplen su umbral de 15 minutos y quedan por debajo del umbral de 30 minutos de 99203.|Coincide con la condición de paciente nuevo, el tipo de consulta y el nivel de servicio documentado.|99203 requiere toma de decisiones médicas de baja complejidad o al menos 30 minutos si se elige el código por tiempo. La nota no sustenta ninguno de esos criterios.|99212 corresponde a un paciente establecido. El caso especifica que el paciente es nuevo.|97810 describe una acupuntura realizada sin estimulación eléctrica. En esta consulta solo se prestaron servicios de evaluación y manejo.

rootbranch|priorities|ch69|C|Foundations: prioritize acute Food Retention and reassess the Spleen root|Original Foundations application · Ben Biao, principles of treatment
A patient has a longstanding tendency to fatigue and loose stools when tired. After an unusually large meal, they develop new epigastric fullness, sour belching and discomfort that increases with pressure. Which plan best distinguishes the root and the branch?|Tonify Spleen Qi as the sole immediate priority because the earlier symptoms are chronic.|Treat the new fullness as Spleen Yang deficiency and emphasize warming as the initial priority.|Address the acute Food Retention first, then reassess the longstanding Spleen Qi deficiency signs.|Use the sour taste alone to prioritize clearing Liver Fire.|The longstanding fatigue and loose stools support a Spleen Qi deficiency background. The abrupt postprandial fullness, sour belching and aggravation with pressure support a Full branch of Food Retention.|Ben Biao planning addresses the active accumulation first. Once the acute findings settle, reassessment can confirm whether treatment of the longer-standing root is appropriate.|A plan directed only at the chronic root leaves the current Full presentation unaddressed.|The new symptoms point to retained food. The case supplies little evidence of pronounced Cold that would prioritize warming.|This addresses the acute Full branch and preserves a plan to reassess the deficiency root.|Sour belching in this meal-related cluster supports Food Retention. The isolated taste does not establish Liver Fire.
Un paciente tiene desde hace tiempo tendencia a la fatiga y a las heces sueltas cuando se encuentra cansado. Después de una comida inusualmente abundante aparecen plenitud epigástrica, eructos agrios y molestia que empeora con la presión. ¿Qué plan distingue mejor la raíz y la manifestación?|Tonificar el Qi de Bazo como única prioridad inmediata porque los síntomas previos son crónicos.|Atribuir la plenitud nueva a deficiencia de Yang de Bazo y dar prioridad inicial a calentar.|Atender primero la Retención de Alimentos aguda y luego reevaluar los signos de deficiencia de Qi de Bazo de larga evolución.|Usar el sabor agrio por sí solo para dar prioridad a aclarar Fuego de Hígado.|La fatiga y las heces sueltas de larga evolución orientan hacia una base de deficiencia de Qi de Bazo. El inicio tras la comida, los eructos agrios y el empeoramiento con la presión apoyan una manifestación de Exceso por Retención de Alimentos.|Según Ben Biao, se aborda primero la acumulación activa. Cuando ceden los hallazgos agudos, se reevalúa si conviene tratar la raíz de larga evolución.|Abordar solo la raíz crónica deja sin atender la manifestación actual de Exceso.|Los síntomas nuevos apuntan a retención de alimentos. El caso aporta poca evidencia de Frío marcado que justifique priorizar el calentamiento.|Atiende la manifestación aguda de Exceso y conserva un plan para reevaluar la raíz de deficiencia.|En este conjunto de síntomas relacionados con la comida, los eructos agrios apoyan Retención de Alimentos. El sabor aislado no establece Fuego de Hígado.
QUESTIONS;

try {
    $topics = block_myprogress_foundations_exam_topics();
    $areas = block_myprogress_foundations_outline_areas('en')['planning'];
    $userid = (int)get_admin()->id;
    $prepared = [];
    foreach (explode("\n\n", trim($batch)) as $entry) {
        [$heading, $english, $spanish] = explode("\n", $entry, 3);
        [$category, $area, $chapter, $key, $topic, $source] = explode('|', $heading, 6);
        if (!isset($topics[$category], $areas[$area])) {
            throw new InvalidArgumentException("Clasificación no disponible: $topic");
        }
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
        $id = 'FOM-' . substr(hash('sha256', 'Foundations Exam 5 final four:' . $category), 0, 24);
        $prepared[$id] = $draft + [
            'questionId' => $id, 'topic' => $topic, 'source' => $source,
            'domain' => 'planning', 'category' => $category, 'outlineArea' => $area, 'chapter' => $chapter,
            'status' => 'draft', 'reviewExam' => $examnumber, 'updated' => time(), 'updatedBy' => $userid,
        ];
    }

    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
    if (!$lock) {
        throw new RuntimeException('El banco está ocupado. Vuelve a ejecutar el mismo comando.');
    }
    try {
        if (!in_array($examnumber, block_myprogress_foundations_exam_numbers($directory), true)
                || is_file("$directory/exam-$examnumber.json")) {
            throw new DomainException('Exam 5 debe existir y seguir en preparación.');
        }
        $revisions = [];
        $saved = block_myprogress_foundations_read_drafts($directory, $revisions);
        if ($revisebilling) {
            $id = 'FOM-d61e0f762dbb5704fae1181f';
            $current = $saved[$id] ?? null;
            if ($current === null || ($current['status'] ?? '') !== 'draft'
                    || ($current['reservedExam'] ?? $current['reviewExam'] ?? null) !== $examnumber
                    || ($current['category'] ?? '') !== 'billingcoding') {
                throw new DomainException('El borrador de facturación debe seguir asignado al Exam 5.');
            }
            $fingerprint = static fn(array $draft): string => hash('sha256', json_encode([
                $draft['topic'], $draft['source'], $draft['correctLabel'], $draft['en'], $draft['es'],
            ], JSON_THROW_ON_ERROR));
            $updated = $prepared[$id];
            $originalhash = '72d61309247031e093d5b619c4b23688aef85ea000ffeccb2c0fa4748af1689e';
            if ($fingerprint($current) === $originalhash) {
                $fields = array_flip(['topic', 'source', 'correctLabel', 'en', 'es', 'updated', 'updatedBy']);
                block_myprogress_foundations_write_draft($directory, $id, array_intersect_key($updated, $fields) + $current,
                    $revisions[$id]);
                echo "Borrador actualizado a consulta inicial CPT 99202.\n";
            } elseif ($fingerprint($current) === $fingerprint($updated)) {
                echo "El borrador ya corresponde a la consulta inicial CPT 99202.\n";
            } else {
                throw new DomainException('Se conservó el borrador porque tiene cambios posteriores.');
            }
            echo $CFG->wwwroot . '/blocks/myprogress/admin-foundations-question-bank.php'
                . '?lang=es&exam=5&draft=' . $id . '#foundations-preview' . PHP_EOL;
            return;
        }
        $coverage = block_myprogress_foundations_exam_questions($saved, $examnumber)
            + array_filter($saved, static fn(array $question): bool =>
                $question['status'] === 'draft' && ($question['reservedExam'] ?? $question['reviewExam'] ?? null) === $examnumber);
        $planning = count(array_filter($coverage, static fn(array $question): bool => $question['domain'] === 'planning'));
        $slots = max(0, block_myprogress_foundations_exam_quotas()['planning'] - $planning);
        $categories = array_count_values(array_column($coverage, 'category'));
        uasort($prepared, static fn(array $left, array $right): int =>
            ($categories[$left['category']] ?? 0) <=> ($categories[$right['category']] ?? 0));
        $normalize = static fn(string $text): string =>
            trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', core_text::strtolower($text)));
        $catalogue = json_decode(require($moodleroot . '/blocks/myprogress/foundations-exam-candidates.php'),
            true, 32, JSON_THROW_ON_ERROR);
        $corpus = array_merge(array_values($saved), $catalogue);
        foreach (block_myprogress_foundations_exam_numbers($directory, true) as $number) {
            $snapshot = json_decode(file_get_contents("$directory/exam-$number.json"), true, 32, JSON_THROW_ON_ERROR);
            array_push($corpus, ...array_values($snapshot['questions'] ?? []));
        }
        $en = array_fill_keys(array_map($normalize, array_column(array_column($corpus, 'en'), 'prompt')), true);
        $es = array_fill_keys(array_map($normalize, array_column(array_column($corpus, 'es'), 'prompt')), true);
        $created = 0;
        foreach ($prepared as $id => $draft) {
            if ($created >= $slots) {
                break;
            }
            if (isset($saved[$id]) || is_file("$directory/$id.json")
                    || isset($en[$normalize($draft['en']['prompt'])]) || isset($es[$normalize($draft['es']['prompt'])])) {
                echo "Se conservó la versión existente: {$draft['topic']}\n";
                continue;
            }
            block_myprogress_foundations_write_draft($directory, $id, $draft, '');
            $created++;
        }
        echo "Exam 5: $created borradores nuevos de planificación.\n";
    } finally {
        $lock->release();
    }

    echo $CFG->wwwroot . '/blocks/myprogress/admin-foundations-question-bank.php'
        . '?lang=es&exam=5&statusfilter=examdraft&domainfilter=planning#foundations-saved-drafts' . PHP_EOL;
} catch (Exception $failure) {
    fwrite(STDERR, "Moodle detuvo la carga: " . $failure->getMessage() . PHP_EOL);
    exit(1);
}
