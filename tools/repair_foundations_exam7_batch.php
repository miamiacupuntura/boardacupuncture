<?php
/** Recover the ten prepared draft records so the Exam 7 button can use them. */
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
    $batchfile = "$CFG->dataroot/foundations-exam-7-prepared-batch.json";
    $worker = getenv('MOODLE_WEB_USER') ?: 'www-data';
    $owner = function_exists('posix_getpwnam') ? (posix_getpwnam($worker)['uid'] ?? null) : null;
    $items = json_decode(file_get_contents($batchfile), true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($items) || !array_is_list($items) || count($items) !== BLOCK_MYPROGRESS_FOUNDATIONS_REVIEW_BATCH_SIZE) {
        throw new RuntimeException('El lote privado debe contener diez borradores.');
    }
    $ids = [];
    foreach ($items as $item) {
        $draft = block_myprogress_foundations_import_draft($item);
        block_myprogress_foundations_require_mock_feedback($draft);
        $ids[$draft['questionId']] = $draft;
    }
    if (count($ids) !== count($items)) {
        throw new RuntimeException('El lote tiene identificadores duplicados.');
    }

    $factory = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam');
    $examlock = $factory->get_lock('exam-1', 10);
    if (!$examlock) {
        throw new RuntimeException('El banco está ocupado. Puedes repetir el comando.');
    }
    $protected = 0;
    $repaired = 0;
    $quarantined = 0;
    $backupdir = '';
    try {
        if (is_file("$directory/exam-7.json")) {
            throw new RuntimeException('El Examen 7 ya está publicado.');
        }
        $trash = block_myprogress_foundations_trash($directory);
        $factory = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_drafts');
        foreach (array_keys($ids) as $id) {
            $path = "$directory/$id.json";
            if (!is_file($path)) {
                continue;
            }
            if (isset($trash[$id]) || is_link($path)) {
                $protected++;
                continue;
            }
            $lock = $factory->get_lock($id, 5);
            if (!$lock) {
                throw new RuntimeException("No se pudo bloquear $id.");
            }
            $temp = null;
            try {
                $contents = file_get_contents($path);
                if ($contents === false) {
                    throw new RuntimeException("No se pudo leer $id como administrador.");
                }
                $saved = json_decode($contents, true);
                $replace = $saved === null && json_last_error() !== JSON_ERROR_NONE;
                $normalize = false;
                if (!$replace) {
                    if (!is_array($saved) || ($saved['questionId'] ?? '') !== $id
                            || !in_array($saved['status'] ?? 'draft', ['draft', 'published'], true)
                            || !is_string($saved['topic'] ?? null)
                            || !isset(block_myprogress_foundations_exam_quotas()[$saved['domain'] ?? ''])) {
                        $protected++;
                        continue;
                    }
                    try {
                        block_myprogress_foundations_validate_draft($saved);
                    } catch (InvalidArgumentException $failure) {
                        $protected++;
                        continue;
                    }
                    $normalize = !isset($saved['updated']) || !isset($saved['status']);
                    if ($normalize) {
                        if (!isset($saved['status']) && isset($saved['examNumber'])) {
                            $protected++;
                            continue;
                        }
                        $saved += ['updated' => filemtime($path) ?: time(), 'status' => 'draft'];
                    }
                }

                if ($replace || $normalize) {
                    if ($backupdir === '') {
                        $backupdir = "$CFG->dataroot/.exam7-repair-" . bin2hex(random_bytes(8));
                        if (!mkdir($backupdir, 0700)) {
                            throw new RuntimeException('No se pudo crear el respaldo privado.');
                        }
                    }
                    if (!copy($path, "$backupdir/$id.json") || !chmod("$backupdir/$id.json", 0600)) {
                        throw new RuntimeException("No se pudo respaldar $id.");
                    }
                }
                if ($replace) {
                    // The corrupt bytes remain in the backup. The button can now load the prepared item.
                    if (!unlink($path)) {
                        throw new RuntimeException("No se pudo apartar el archivo dañado $id.");
                    }
                    $quarantined++;
                    continue;
                }
                if ($normalize) {
                    $temp = tempnam($directory, '.exam7-repair-');
                    $json = json_encode($saved, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                    if ($temp === false || file_put_contents($temp, $json) !== strlen($json)) {
                        throw new RuntimeException("No se pudo preparar el archivo $id.");
                    }
                } elseif (fileowner($path) === $owner && (fileperms($path) & 0777) === 0600) {
                    continue;
                }
                $destination = $temp ?? $path;
                if (!chmod($destination, 0600) || (fileowner($destination) !== $owner && !chown($destination, $worker))) {
                    throw new RuntimeException("No se pudieron corregir los permisos de $id.");
                }
                if ($temp !== null && !rename($temp, $path)) {
                    throw new RuntimeException("No se pudo actualizar $id.");
                }
                $repaired++;
            } finally {
                if ($temp && is_file($temp)) {
                    unlink($temp);
                }
                $lock->release();
            }
        }
    } finally {
        $examlock->release();
    }
    printf("Reparación Examen 7 · %d archivos corregidos · %d dañados respaldados · %d protegidos sin cambios\n",
        $repaired, $quarantined, $protected);
    echo "Vuelve a Moodle y pulsa «Cargar 10 borradores del Examen 7».\n";
} catch (Throwable $failure) {
    fwrite(STDERR, 'Reparación Examen 7 detenida · ' . $failure->getMessage() . PHP_EOL);
    exit(1);
}
