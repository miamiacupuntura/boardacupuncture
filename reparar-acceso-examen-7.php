<?php
/** Repair ownership for the private Exam 7 draft batch imported from the CLI. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);

$root = $argv[1] ?? '/var/www/html/moodle';
require "$root/config.php";
require_once "$root/blocks/myprogress/foundations-question-drafts.php";

$ids = [
    'FOM-6e428fdbaa1cf458edac199b',
    'FOM-308ab3f55c9acf8fd36fe462',
    'FOM-f1edd2459734ee0557155b4f',
    'FOM-de9a16f881e683c496f96508',
    'FOM-8e0c504a9bf3135e59593595',
    'FOM-fb8d0e22ca3525757a49093f',
    'FOM-212df9fb2c018601ead8ee3d',
    'FOM-01991812b95bc16aeeaadada',
    'FOM-a61aa2c454ecf4a3714728a3',
    'FOM-cb9d260052d2303f41f7985e',
    'FOM-6b5c8b33d2c7fb9316481926',
    'FOM-30d1f77a5fc42a6913dbea1c',
    'FOM-bbd892918c6895c8af4a07af',
    'FOM-be19252d49f83b13da77dcbc',
    'FOM-6d268356973f19288218b382',
    'FOM-5143184bf6e20d426819931f',
    'FOM-c4e9472c0e18dfb9f251a2cb',
    'FOM-53013ec59d016f594231c673',
    'FOM-607a7c06ff0495d92719a4b6',
    'FOM-97fdbec80c02fece80ff85f9',
    'FOM-79d83370bc9eb9546a17275f',
    'FOM-30400ed429d774eeafc7850d',
    'FOM-63b5b6cf558c2ab45763749c',
    'FOM-b15439fb7b74ddc153ad104b',
    'FOM-92e872966500a3ff8f477836',
    'FOM-208ada617dbe77ac8abaa5e4',
    'FOM-ef8e40b6f0fbf7abc3300881',
    'FOM-ddedbc649654a50409dc11f8',
    'FOM-7aadb43d73f91685a1a9e274',
    'FOM-fc469784210ec934d16b4d9e',
    'FOM-0c7f54d9ebf463de217c08ed',
    'FOM-d7e34a7085403349176d6265',
    'FOM-be9c8d2e91a4e8654157de4f',
    'FOM-44af6ea222b6fdc2c520338a',
    'FOM-6951814d2a1470258744b994',
    'FOM-395ebc352da2fa4a0fb76900',
    'FOM-1b1fb01bb21e12d2af582032',
    'FOM-d889420b1b25cae5a007eabb',
];

try {
    $directory = "$CFG->dataroot/foundations-question-drafts";
    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
    if (!$lock) {
        throw new RuntimeException('El banco está ocupado. Repite el comando en unos segundos.');
    }

    try {
        $saved = block_myprogress_foundations_read_drafts($directory);
        $published = block_myprogress_foundations_exam_questions($saved, 7);
        $owners = [];
        foreach ($published as $id => $question) {
            $path = "$directory/$id.json";
            $info = lstat($path);
            if ($info !== false && !is_link($path) && $info['uid'] > 0 && ($info['mode'] & 0400)) {
                $owner = $info['uid'] . ':' . $info['gid'];
                $owners[$owner] = ($owners[$owner] ?? 0) + 1;
            }
        }
        if (!$owners) {
            throw new RuntimeException('No se encontró un propietario de referencia en las preguntas publicadas del Examen 7.');
        }
        arsort($owners);
        [$uid, $gid] = array_map('intval', explode(':', array_key_first($owners)));
        $fixed = $readable = $skipped = 0;
        foreach ($ids as $id) {
            $draft = $saved[$id] ?? null;
            $path = "$directory/$id.json";
            if (($draft['status'] ?? null) !== 'draft' || ($draft['reservedExam'] ?? $draft['reviewExam'] ?? null) !== 7
                    || !is_file($path) || is_link($path)) {
                $skipped++;
                continue;
            }
            $info = lstat($path);
            if ($info['uid'] === $uid && ($info['mode'] & 0600) === 0600) {
                $readable++;
                continue;
            }
            if ($info['uid'] !== 0) {
                $skipped++;
                continue;
            }
            if (!chmod($path, 0600) || !chgrp($path, $gid) || !chown($path, $uid)) {
                throw new RuntimeException("No se pudieron ajustar los permisos de $id. Ejecuta el comando como root.");
            }
            $fixed++;
        }
        printf("Examen 7: %d borradores reparados, %d ya accesibles, %d omitidos.
", $fixed, $readable, $skipped);
    } finally {
        $lock->release();
    }

    echo rtrim($CFG->wwwroot, '/') . '/blocks/myprogress/admin-foundations-question-bank.php'
        . '?lang=es&exam=7&statusfilter=examdraft#foundations-saved-drafts' . PHP_EOL;
} catch (Throwable $failure) {
    fwrite(STDERR, "Moodle detuvo la corrección: {$failure->getMessage()}
");
    exit(1);
}
