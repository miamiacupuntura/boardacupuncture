<?php
/** Reserve the verified duplicate billing question and stage one replacement for review. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);

try {
    $root = getcwd();
    require "$root/config.php";
    require_once "$root/blocks/myprogress/foundations-question-drafts.php";
    require_once "$root/blocks/myprogress/foundations-clinical-lib.php";

    $directory = "$CFG->dataroot/foundations-question-drafts";
    $surplusid = 'FOM-032211a2f438c0c65c78e723';
    $keepid = 'FOM-f1e2b2793d350630425fe96e';
    $factory = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam');
    $lock = $factory->get_lock('exam-1', 10);
    if (!$lock) {
        throw new RuntimeException('El banco está ocupado.');
    }
    try {
        if (is_file("$directory/exam-9.json")) {
            echo "Examen 9 ya publicado.\n";
            exit;
        }
        $revisions = [];
        $saved = block_myprogress_foundations_read_drafts($directory, $revisions);
        $candidates = [];
        $catalogue = json_decode(require "$root/blocks/myprogress/foundations-exam-candidates.php", true, 32, JSON_THROW_ON_ERROR);
        foreach (block_myprogress_foundations_clinical_catalogue($directory) as $case) {
            array_push($catalogue, ...array_values($case['questions']));
        }
        foreach ($catalogue as $item) {
            $draft = block_myprogress_foundations_import_draft($item);
            $candidates[$draft['questionId']] = $draft;
        }
        if (block_myprogress_foundations_exam_is_complete($saved, 9, $candidates)) {
            echo "Examen 9 cumple los cupos y el límite de facturación. Actualiza el inventario para publicarlo.\n";
            exit;
        }
        $current = block_myprogress_foundations_exam_questions($saved, 9);
        $billing = array_filter($current, static fn(array $q): bool => ($q['category'] ?? '') === 'billingcoding');
        $counts = block_myprogress_foundations_exam_counts($saved, 9);
        $methods = array_count_values(array_map(static fn(array $q): string =>
            block_myprogress_foundations_assessment_method($q, $candidates), $current));
        $known = array_intersect_key($methods, block_myprogress_foundations_assessment_targets());
        $summary = sprintf('Evaluación %d/28, diferenciación %d/38, planificación %d/34, facturación %d/1',
            $counts['assessment'], $counts['differentiation'], $counts['planning'], count($billing));
        $moved = count($current) === 100 && count($billing) === 2 && isset($billing[$keepid], $billing[$surplusid]);
        $open = count($current) === 99 && count($billing) <= BLOCK_MYPROGRESS_FOUNDATIONS_BILLING_LIMIT;
        if ((!$moved && !$open)
                || $counts['assessment'] !== 28 || $counts['differentiation'] !== 38
                || $known != block_myprogress_foundations_assessment_targets()) {
            throw new RuntimeException("$summary. La situación no coincide con el excedente conocido.");
        }

        $prospective = $saved;
        if ($moved) {
            $question = $billing[$surplusid];
            $question['status'] = 'draft';
            $question['updated'] = time();
            unset($question['examNumber'], $question['published'], $question['publishedBy'],
                $question['reservedExam'], $question['reviewExam']);
            $prospective[$surplusid] = $question;
        }
        if (count(block_myprogress_foundations_exam_questions($prospective, 9)) !== 99) {
            throw new RuntimeException("$summary. El ajuste esperado debe dejar 99 preguntas aprobadas.");
        }
        $batchfile = "$CFG->dataroot/foundations-exam-9-prepared-final-batch.json";
        $batch = is_readable($batchfile) ? json_decode((string)file_get_contents($batchfile), true, 32) : null;
        $batch = is_array($batch) ? $batch : [];
        $batch[] = json_decode(<<<'JSON'
{
    "questionId": "FOM-0e073ef7a48152549b4488c4",
    "topic": "Intestinal dryness after illness: nourish and moisten",
    "domain": "planning",
    "outlineArea": "principles",
    "category": "strategies",
    "correctLabel": "C",
    "source": "Original bilingual Foundations draft · Exam 9",
    "prompt": "In a Foundations case, an older adult recovering from a prolonged illness passes small, hard, dry stools. The mouth is dry, the tongue is pale and dry, and the pulse is thin. There is no abdominal fullness or thick yellow tongue coating. Which traditional treatment principle best fits these findings?",
    "options": [
        {
            "label": "A",
            "text": "Clear Interior Heat and strongly purge accumulation"
        },
        {
            "label": "B",
            "text": "Warm the Middle Burner and dry Dampness"
        },
        {
            "label": "C",
            "text": "Nourish Blood and fluids to moisten the intestines"
        },
        {
            "label": "D",
            "text": "Move Qi and break up food stagnation"
        }
    ],
    "explanation": "Inference step 1: Dry stool and a dry tongue indicate inadequate moisture. The pale tongue and thin pulse after illness favor a deficiency pattern.\n\nInference step 2: Nourishing Blood and fluids addresses the underlying deficiency, while moistening the intestines addresses the dry stool.\n\nOption A: Incorrect. The findings do not support a strong excess-Heat accumulation.\n\nOption B: Incorrect. Drying Dampness does not address the dry stool and tongue.\n\nOption C: Correct. It addresses both the deficient nourishment and the intestinal dryness.\n\nOption D: Incorrect. Food stagnation would be more consistent with fullness and a thick coating.",
    "translations": {
        "es": {
            "prompt": "En un caso de Foundations, una persona mayor que se recupera de una enfermedad prolongada evacúa heces escasas, duras y secas. Tiene la boca seca, la lengua pálida y seca y el pulso fino. No hay plenitud abdominal ni saburra amarilla gruesa. ¿Qué principio de tratamiento tradicional concuerda mejor con estos hallazgos?",
            "options": [
                {
                    "label": "A",
                    "text": "Aclarar el Calor interno y purgar intensamente la acumulación"
                },
                {
                    "label": "B",
                    "text": "Calentar el Jiao Medio y secar la Humedad"
                },
                {
                    "label": "C",
                    "text": "Nutrir la Sangre y los líquidos para humedecer los intestinos"
                },
                {
                    "label": "D",
                    "text": "Movilizar el Qi y dispersar el estancamiento de alimentos"
                }
            ],
            "explanation": "Paso de inferencia 1: Las heces y la lengua secas indican falta de humedad. La lengua pálida y el pulso fino tras la enfermedad favorecen un patrón de deficiencia.\n\nPaso de inferencia 2: Nutrir la Sangre y los líquidos aborda la deficiencia subyacente, y humedecer los intestinos aborda la sequedad de las heces.\n\nOpción A: Incorrecta. Los hallazgos no apoyan una acumulación marcada de Calor por exceso.\n\nOpción B: Incorrecta. Secar la Humedad no aborda la sequedad de las heces y la lengua.\n\nOpción C: Correcta. Aborda tanto la falta de nutrición como la sequedad intestinal.\n\nOpción D: Incorrecta. El estancamiento de alimentos concuerda más con plenitud y una saburra gruesa."
        }
    }
}
JSON, true, 32, JSON_THROW_ON_ERROR);
        $prepared = [];
        $replacement = null;
        $alreadyassigned = false;
        foreach ($batch as $item) {
            try {
                $candidate = block_myprogress_foundations_import_draft($item);
            } catch (InvalidArgumentException $invalid) {
                continue;
            }
            $id = $candidate['questionId'];
            if (isset($prospective[$id])) {
                $candidate = $prospective[$id];
            } elseif (is_file("$directory/$id.json")) {
                continue;
            }
            if (preg_match('/\AFQ-[a-f0-9]{24}\z/', $item['sourceReference'] ?? '')) {
                $candidate['copiedFromQuizSourceId'] = $item['sourceReference'];
            }
            if (preg_match('/\A[a-f0-9]{64}\z/', $item['sourceFingerprint'] ?? '')) {
                $candidate['copiedFromQuizFingerprint'] = $item['sourceFingerprint'];
            }
            $target = $candidate['reservedExam'] ?? $candidate['reviewExam'] ?? null;
            if (($candidate['status'] ?? '') !== 'draft' || !empty($candidate['mockOnly']) || ($target !== null && $target !== 9)) {
                continue;
            }
            try {
                block_myprogress_foundations_require_mock_feedback(block_myprogress_foundations_validate_draft($candidate));
            } catch (InvalidArgumentException $invalid) {
                continue;
            }
            if ($target === 9) {
                $replacement = $candidate;
                $alreadyassigned = true;
                break;
            }
            $prepared[$id] = $candidate;
        }
        if ($replacement === null) {
            [, , $shortlist, , , $assigned] = block_myprogress_foundations_later_shortlist(
                $directory, 9, $prospective, $candidates, block_myprogress_foundations_exam_topics(),
                block_myprogress_foundations_outline_areas('en'), 'domain:planning', $prepared
            );
            $replacement = $assigned['planning'][0] ?? $shortlist['planning'][0]['question'] ?? null;
            $alreadyassigned = isset($assigned['planning'][0]);
        }
        if ($replacement === null) {
            throw new RuntimeException('No se encontró un reemplazo que cumpla los cupos y el control de duplicados. No se cambió el inventario.');
        }
        $replacementid = $replacement['questionId'];
        $verify = $prospective;
        $verify[$replacementid] = ['status' => 'published', 'examNumber' => 9] + $replacement;
        if (!block_myprogress_foundations_exam_is_complete($verify, 9, $candidates)) {
            throw new RuntimeException('El reemplazo no cierra el inventario. No se cambió el examen.');
        }

        if (!$alreadyassigned) {
            $replacement['reviewExam'] = 9;
            $replacement['updated'] = time();
            block_myprogress_foundations_write_draft($directory, $replacementid, $replacement, $revisions[$replacementid] ?? '');
        }
        if ($moved) {
            block_myprogress_foundations_write_draft($directory, $surplusid, $prospective[$surplusid], $revisions[$surplusid]);
        }
        echo ($moved ? '97010 trasladada a reserva. ' : '')
            . 'Examen 9: 99 aprobadas. Reemplazo para revisar: ' . $replacement['topic'] . PHP_EOL;
    } finally {
        $lock->release();
    }
} catch (Throwable $failure) {
    file_put_contents('php://stderr', 'Examen 9 · ' . $failure->getMessage() . PHP_EOL);
    exit(1);
}
