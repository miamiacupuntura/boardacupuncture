<?php
// This file is part of Moodle - http://moodle.org/.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);

$exam = filter_var($argv[1] ?? '2', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$limit = filter_var($argv[2] ?? '4', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
if ($exam === false || $limit === false || !is_readable('config.php')) {
    fwrite(STDERR, "Ejecuta desde el directorio de Moodle: php archivo.php NUMERO_EXAMEN CANTIDAD (1 a 100).\n");
    exit(1);
}
require(getcwd() . '/config.php');

$created = 0;
$reason = '';
try {
    require_once($CFG->dirroot . '/blocks/myprogress/foundations-question-drafts.php');
    require_once($CFG->dirroot . '/blocks/myprogress/foundations-quiz-source.php');

    $directory = $CFG->dataroot . '/foundations-question-drafts';
    $examfile = "$directory/exam-$exam.json";
    if (!in_array($exam, block_myprogress_foundations_exam_numbers($directory), true)) {
        throw new RuntimeException('El examen no existe en Foundations.');
    }

    $seed = json_decode(require($CFG->dirroot . '/blocks/myprogress/foundations-exam-candidates.php'), true, 32, JSON_THROW_ON_ERROR);
    $candidates = [];
    foreach ($seed as $item) {
        $candidate = block_myprogress_foundations_import_draft($item);
        $candidates[$candidate['questionId']] = $candidate;
    }
    $quizcandidates = array_filter($candidates, static fn(array $item): bool =>
        str_starts_with($item['source'] ?? '', 'Foundations Quiz · '));
    $reviewed = array_column($seed, 'quizFingerprint');
    $domains = [
        'assessment' => 'Patient Assessment Methods: observation, listening and smelling, inquiry, palpation.',
        'differentiation' => 'Pathomechanisms and Pattern Differentiation: interpret findings using Chinese medicine theories.',
        'planning' => 'Treatment Planning: select or prioritize principles, adapt a plan, or explain self-care and diet.',
    ];
    $context = context_system::instance();
    $admin = get_admin();
    $userid = (int)$admin->id;
    $action = \core_ai\aiactions\generate_text::class;
    $providers = \core_ai\manager::get_providers_for_actions([$action], true);
    $hasprovider = !empty($providers[$action]);
    $examlocks = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam');
    $available = static fn(array $bank): array => block_myprogress_foundations_exam_questions($bank, $exam)
        + array_filter($bank, static fn(array $item): bool =>
            $item['status'] === 'draft' && ($item['reservedExam'] ?? 0) === $exam);

    for ($attempts = 0; $created < $limit && $attempts < $limit * 3; $attempts++) {
        clearstatcache(true, $examfile);
        if (is_file($examfile)) {
            throw new RuntimeException('El examen completo ya fue publicado.');
        }
        $saved = block_myprogress_foundations_read_drafts($directory);
        $current = $available($saved);
        $usedsources = array_flip(array_column($saved, 'source'));
        $prepared = array_filter($quizcandidates, static fn(array $item): bool => !isset($usedsources[$item['source']]));
        $draft = block_myprogress_foundations_pick_editorial_application($current, $saved, $prepared);
        if ($draft === null) {
            if (!$hasprovider) {
                $reason = 'Moodle no tiene un proveedor activo para generar texto y no quedan borradores preparados del Quiz que encajen.';
                break;
            }
            if (!is_readable($CFG->dataroot . '/foundations-quiz/question-bank.json')
                    && !is_readable($CFG->dirroot . '/blocks/myprogress/foundations-quiz-bank.php')) {
                throw new RuntimeException('Falta el banco de opción múltiple de Foundations Quiz en Moodle.');
            }
            $source = block_myprogress_foundations_pick_quiz_source($CFG->dataroot, $saved, $candidates, $reviewed, $exam);
            if ($source === null) {
                $reason = 'No se encontró otra pregunta del Quiz que encaje en los cupos pendientes.';
                break;
            }
            $reviewed[] = $source['quizFingerprint'];
            if (in_array($source['source'], array_column($saved + $candidates, 'source'), true)) {
                continue;
            }
            $related = array_filter($current, static fn(array $item): bool => $item['category'] === $source['category']);
            $existing = array_slice(array_column(array_column($related, 'en'), 'prompt'), -8);
            try {
                $draft = block_myprogress_foundations_quiz_application(
                    $source, $domains[$source['domain']], $existing, $context->id, $userid
                );
            } catch (InvalidArgumentException $failure) {
                fwrite(STDERR, "Omitida por validación editorial: {$source['source']}.\n");
                continue;
            } catch (UnexpectedValueException $failure) {
                throw new RuntimeException('El proveedor de IA de Moodle no devolvió una respuesta utilizable.', 0, $failure);
            }
            unset($source['stem'], $source['options']);
            $draft += $source;
        }
        $draft['status'] = 'draft';
        $draft['reservedExam'] = $exam;
        $draft['updated'] = time();
        $draft['updatedBy'] = $userid;
        $id = $draft['questionId'];
        $lock = $examlocks->get_lock('exam-1', 10);
        if (!$lock) {
            throw new RuntimeException('El banco está ocupado. Vuelve a ejecutar el comando.');
        }
        try {
            clearstatcache(true, $examfile);
            if (is_file($examfile)) {
                throw new RuntimeException('El examen completo ya fue publicado.');
            }
            $saved = block_myprogress_foundations_read_drafts($directory);
            $method = block_myprogress_foundations_assessment_method($draft, $candidates);
            if (isset($saved[$id])
                    || !block_myprogress_foundations_has_exam_slot($available($saved), $draft['domain'], $method, $candidates)) {
                continue;
            }
            try {
                block_myprogress_foundations_write_draft($directory, $id, $draft, '');
            } catch (DomainException $failure) {
                if ($failure->getMessage() !== 'revision') {
                    throw $failure;
                }
                continue;
            }
        } finally {
            $lock->release();
        }
        $created++;
        printf("Borrador guardado: %s/blocks/myprogress/admin-foundations-question-bank.php?lang=en&exam=%d&draft=%s\n",
            $CFG->wwwroot, $exam, $id);
    }
} catch (Throwable $failure) {
    fwrite(STDERR, "Proceso detenido: {$failure->getMessage()}\nBorradores guardados en esta ejecución: $created.\n");
    exit(1);
}
printf("Exam %d: %d borradores guardados para revisión.\n", $exam, $created);
if ($created < $limit) {
    echo ($reason ?: 'Se alcanzó el límite de intentos de esta tanda.') . PHP_EOL;
}
exit($created > 0 ? 0 : 1);
