<?php
// Targeted editorial correction to the existing draft only.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
define('CLI_SCRIPT', true);
require '/var/www/html/moodle/config.php';
require_once $CFG->dirroot . '/blocks/myprogress/herbology-question-overrides.php';
$id = 'SCORM-FC-F253685468AF';
$en = 'C is correct: Chao Wu Zhu Yu and Wu Wei Zi serve as assistants in Si Shen Wan. Chao Wu Zhu Yu warms the middle and disperses Cold; Wu Wei Zi astringes the Intestines to help control diarrhea. Together, they support the treatment of daybreak diarrhea associated with Kidney and Spleen Yang deficiency. In the hierarchy used by this question, Bu Gu Zhi is the chief (option D), Rou Dou Kou is the deputy (option A), and Sheng Jiang with Da Zao provide supporting and harmonizing functions as envoys (option B). These other options therefore do not identify the assistant ingredients.';
$es = 'La opción C es correcta: Chao Wu Zhu Yu y Wu Wei Zi actúan como asistentes en Si Shen Wan. Chao Wu Zhu Yu calienta el centro y dispersa el Frío; Wu Wei Zi astringe los Intestinos para ayudar a controlar la diarrea. Juntos apoyan el tratamiento de la diarrea al amanecer asociada con deficiencia de Yang de Riñón y Bazo. En la clasificación utilizada en esta pregunta, Bu Gu Zhi es el emperador (opción D), Rou Dou Kou es el ministro (opción A), y Sheng Jiang con Da Zao cumplen funciones de apoyo y armonización como mensajeros (opción B). Por ello, las otras opciones no identifican los ingredientes asistentes.';
$backup = null;
try {
    block_myprogress_herbology_override_update(function(array $store) use ($id, $en, $es, &$backup): array {
        $draft = $store['questions'][$id]['draft'] ?? null;
        if (!is_array($draft)) { throw new RuntimeException('No se encontró el borrador de la pregunta; no se cambió nada.'); }
        $prompt = (string)($draft['prompt'] ?? '');
        $options = [];
        foreach (($draft['options'] ?? []) as $option) { $options[(string)($option['label'] ?? '')] = (string)($option['text'] ?? ''); }
        if (stripos($prompt, 'Si Shen Wan') === false || stripos($prompt, 'Assistant') === false
                || ($draft['correctLabel'] ?? '') !== 'C'
                || stripos($options['C'] ?? '', 'Wu Zhu Yu') === false
                || stripos($options['C'] ?? '', 'Wu Wei Zi') === false
                || stripos($options['A'] ?? '', 'Rou Dou Kou') === false
                || stripos($options['B'] ?? '', 'Sheng Jiang') === false
                || stripos($options['D'] ?? '', 'Bu Gu Zhi') === false) {
            throw new RuntimeException('El borrador no coincide con la pregunta revisada; no se cambió nada.');
        }
        $dir = '/var/backups/acupuncturetests/si-shen-wan-feedback-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4));
        if (!mkdir($dir, 0700, true)) { throw new RuntimeException('No se pudo crear el respaldo.'); }
        $backup = $dir . '/herbology-question-overrides.json';
        $original = file_get_contents(block_myprogress_herbology_override_path());
        if ($original === false || file_put_contents($backup, $original, LOCK_EX) === false) { throw new RuntimeException('No se pudo guardar el respaldo.'); }
        chmod($backup, 0600);
        $draft['explanation'] = $en;
        $draft['translations']['es']['explanation'] = $es;
        $store['questions'][$id]['draft'] = $draft;
        return $store;
    });
    echo "OK: feedback EN/ES del borrador $id corregido; comienza por la opción C y los asistentes.\n";
    echo "Se conservaron el enunciado, las opciones, la clave y el estado de publicación.\n";
    echo "RESPALDO: $backup\n";
} catch (Throwable $e) { fwrite(STDERR, 'ERROR: ' . $e->getMessage() . "\n"); exit(1); }
