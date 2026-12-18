<?php
/** Compare the Exam 11–28 inventory with the actual Foundations Mock pool. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);

try {
    $root = getcwd();
    require "$root/config.php";
    require_once "$root/blocks/myprogress/foundations-question-drafts.php";

    $directory = "$CFG->dataroot/foundations-question-drafts";
    if (!is_dir($directory) || !is_readable($directory)) {
        throw new RuntimeException('No se puede leer el banco de Foundations.');
    }
    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
    if (!$lock) {
        throw new RuntimeException('El banco está ocupado.');
    }
    try {
        $saved = block_myprogress_foundations_read_drafts($directory);
        $practice = block_myprogress_foundations_practice_questions($directory);
        $catalogue = array_column(json_decode(
            require "$root/blocks/myprogress/foundations-exam-candidates.php", true, 32, JSON_THROW_ON_ERROR
        ), null, 'questionId');
        $pool = [];
        $fingerprint = static fn(array $question): string => hash('sha256', serialize($question));
        foreach (block_myprogress_foundations_mock_pool($directory) as $group => $items) {
            $pool[$group] = array_fill_keys(array_map($fingerprint, $items), true);
        }

        $total = $countmock = $drafts = 0;
        $missing = [];
        for ($exam = 11; $exam <= 28; $exam++) {
            $path = "$directory/exam-$exam.json";
            if (is_file($path)) {
                $snapshot = json_decode((string)file_get_contents($path), true, 32, JSON_THROW_ON_ERROR);
                $inventory = array_column($snapshot['questions'], null, 'questionId');
            } else {
                $inventory = block_myprogress_foundations_exam_questions($saved, $exam);
            }
            $count = 0;
            foreach (array_keys($inventory) as $id) {
                $question = $practice[$id] ?? null;
                $reason = 'fuera de la práctica publicada';
                if ($question !== null) {
                    $group = match ($question['domain'] ?? '') {
                        'assessment' => block_myprogress_foundations_assessment_method($question, $catalogue),
                        'differentiation' => 'pattern-differentiation',
                        'planning' => 'treatment-planning',
                        default => '',
                    };
                    $group = $group === 'listening' ? 'listening-and-smelling' : $group;
                    $reason = 'sin categoría válida de Mock';
                    if (isset($pool[$group])) {
                        try {
                            $normalized = block_myprogress_foundations_validate_draft($question)
                                + array_intersect_key($question, ['caseContext' => true]);
                            if (isset($pool[$group][$fingerprint($normalized)])) {
                                $count++;
                                continue;
                            }
                            $reason = 'fuera del grupo de Mock';
                        } catch (InvalidArgumentException $failure) {
                            $reason = 'contenido bilingüe incompleto o inválido (' . $failure->getMessage() . ')';
                        }
                    }
                }
                $missing[] = "Examen $exam · $id · $reason";
            }
            $total += count($inventory);
            $countmock += $count;
            echo "Examen $exam · $count/" . count($inventory) . " en Mock\n";
        }
        foreach ($saved as $question) {
            $target = $question['reservedExam'] ?? $question['reviewExam'] ?? 0;
            $drafts += (int)(($question['status'] ?? '') === 'draft' && $target >= 11 && $target <= 28);
        }
        echo "TOTAL · $countmock/$total preguntas aprobadas en Mock.\n";
        echo "Borradores asignados a los exámenes 11–28 · $drafts fuera de Mock.\n";
        foreach ($missing as $line) {
            echo "$line\n";
        }
    } finally {
        $lock->release();
    }
} catch (Throwable $failure) {
    file_put_contents('php://stderr', 'Verificación de Mock · ' . $failure->getMessage() . PHP_EOL);
    exit(1);
}
