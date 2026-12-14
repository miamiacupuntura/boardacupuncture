<?php
// This file is part of Moodle - http://moodle.org/.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);

$exam = filter_var($argv[1] ?? '2', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$audit = ($argv[2] ?? '') === '--audit';
$limit = $audit ? 0 : filter_var($argv[2] ?? '4', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
if ($exam === false || $limit === false || !is_readable('config.php')) {
    fwrite(STDERR, "Ejecuta desde el directorio de Moodle: php archivo.php NUMERO_EXAMEN CANTIDAD (1 a 100) o --audit.\n");
    exit(1);
}
fwrite(STDERR, "Abriendo Moodle…\n");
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

    $comparisonkeys = static function (array $item): array {
        $keys = [];
        $source = $item['source'] ?? '';
        if (str_starts_with($source, 'Foundations Quiz · ')) {
            $keys[] = 'source:' . $source;
        }
        if (!empty($item['quizFingerprint'])) {
            $keys[] = 'fingerprint:' . $item['quizFingerprint'];
        }
        foreach (['en', 'es'] as $locale) {
            $prompt = $item[$locale]['prompt'] ?? '';
            $normalized = trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', core_text::strtolower($prompt)));
            if ($normalized !== '') {
                $keys[] = $locale . ':' . $normalized;
            }
        }
        return $keys;
    };
    $comparisonindex = static function (array $bank) use ($comparisonkeys): array {
        $index = [];
        foreach ($bank as $id => $item) {
            foreach ($comparisonkeys($item) as $key) {
                $index[$key][] = $id;
            }
        }
        return $index;
    };
    if ($audit) {
        fwrite(STDERR, "Revisando el inventario del Exam {$exam}…\n");
        $bank = block_myprogress_foundations_read_drafts($directory);
        $index = $comparisonindex($bank);
        $pending = array_filter($bank, static fn(array $item): bool =>
            $item['status'] === 'draft' && ($item['reservedExam'] ?? 0) === $exam);
        printf("Exam %d: %d borradores reservados.\n", $exam, count($pending));
        foreach ($pending as $id => $item) {
            printf("%s · %s\n", $id, $item['topic']);
        }
        $matches = 0;
        foreach ($bank as $id => $item) {
            if (($item['examNumber'] ?? $item['reservedExam'] ?? 1) !== $exam) {
                continue;
            }
            $related = [];
            foreach ($comparisonkeys($item) as $key) {
                foreach ($index[$key] as $match) {
                    if ($id !== $match) {
                        $related[$match] = true;
                    }
                }
            }
            if ($related) {
                $matches++;
                printf("%s (%s) coincide con %s\n", $id, $item['status'], implode(', ', array_keys($related)));
            }
        }
        printf("Exam %d: %d preguntas con coincidencia de fuente o enunciado.\n", $exam, $matches);
        exit;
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
    $hasprovider = null;
    $examlocks = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam');
    $available = static fn(array $bank): array => block_myprogress_foundations_exam_questions($bank, $exam)
        + array_filter($bank, static fn(array $item): bool =>
            $item['status'] === 'draft' && ($item['reservedExam'] ?? 0) === $exam);

    for ($attempts = 0; $created < $limit && $attempts < $limit * 3; $attempts++) {
        fprintf(STDERR, "Exam %d: buscando borrador %d de %d (intento %d).\n", $exam, $created + 1, $limit, $attempts + 1);
        clearstatcache(true, $examfile);
        if (is_file($examfile)) {
            throw new RuntimeException('El examen completo ya fue publicado.');
        }
        $saved = block_myprogress_foundations_read_drafts($directory);
        $current = $available($saved);
        $index = $comparisonindex($saved);
        $prepared = array_filter($quizcandidates, static fn(array $item): bool =>
            !array_intersect_key($index, array_fill_keys($comparisonkeys($item), true)));
        $draft = block_myprogress_foundations_pick_editorial_application(
            $current, $saved, $prepared, block_myprogress_foundations_quiz_reserve($directory)
        );
        if ($draft === null) {
            if ($hasprovider === null) {
                $providers = \core_ai\manager::get_providers_for_actions([$action], true);
                $hasprovider = !empty($providers[$action]);
            }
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
            $related = array_filter($current + $saved, static fn(array $item): bool => $item['category'] === $source['category']);
            $existing = array_slice(array_column(array_column($related, 'en'), 'prompt'), 0, 16);
            try {
                fwrite(STDERR, "Esperando respuesta de la IA de Moodle para {$source['source']}…\n");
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
            if (array_intersect_key($comparisonindex($saved), array_fill_keys($comparisonkeys($draft), true))) {
                printf("Omitida por coincidencia de fuente o enunciado: %s\n", $draft['source']);
                continue;
            }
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
