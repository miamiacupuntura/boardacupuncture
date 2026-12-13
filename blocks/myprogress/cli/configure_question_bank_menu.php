<?php
// This file is part of Moodle - http://moodle.org/.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);
require_once(__DIR__ . '/../../../config.php');

$herbpath = '/blocks/myprogress/admin-herbology-question-bank.php';
$foundationpath = '/blocks/myprogress/admin-foundations-question-bank.php';
$menu = (string)($CFG->custommenuitems ?? '');
$newline = str_contains($menu, "\r\n") ? "\r\n" : "\n";
$lines = preg_split('/\R/', $menu);
$pathof = static fn(array $fields): string => (string)parse_url(trim($fields[1] ?? ''), PHP_URL_PATH);
$updated = [];
$found = 0;
foreach ($lines as $line) {
    $fields = explode('|', $line);
    $path = $pathof($fields);
    if ($path === $foundationpath) {
        continue;
    }
    if ($path === $herbpath) {
        preg_match('/^(\s*-*)/', $fields[0], $prefix);
        $fields[0] = $prefix[0] . 'NCBAHM Herb Question Bank';
        if (isset($fields[2]) && trim($fields[2]) === 'NCBAHM Question Bank') {
            $fields[2] = 'NCBAHM Herb Question Bank';
        }
        $updated[] = implode('|', $fields);
        $foundation = $fields;
        $foundation[0] = $prefix[0] . 'NCBAHM Foundations Question Bank';
        $foundation[1] = str_replace($herbpath, $foundationpath, explode('?', $fields[1], 2)[0]);
        if (isset($foundation[2])) {
            $foundation[2] = 'NCBAHM Foundations Question Bank';
        }
        $updated[] = implode('|', $foundation);
        $found++;
    } else {
        $updated[] = $line;
    }
}
if ($found === 0) {
    fwrite(STDERR, "El menú personalizado de Moodle no contiene el enlace a Herbology. La ruta de Foundations está instalada, pero falta enlazarla junto a Herbology.\n");
    exit(0);
}
$result = implode($newline, $updated);
if ($result !== $menu) {
    if (isset($CFG->config_php_settings['custommenuitems'])) {
        fwrite(STDERR, "El menú personalizado está fijado por config.php. Deben actualizarse allí las dos entradas.\n");
        exit(0);
    }
    if (get_config('core', 'custommenuitems') !== $menu) {
        fwrite(STDERR, "El menú cambió durante la instalación. Repite el comando del menú.\n");
        exit(1);
    }
    set_config('custommenuitems', $result);
}
echo "Menú actualizado: NCBAHM Herb Question Bank y NCBAHM Foundations Question Bank.\n";
