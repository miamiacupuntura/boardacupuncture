<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

/**
 * Put the two administration links together, wherever the legacy link originated.
 *
 * @param array $nodes Exported primary and custom navigation nodes
 * @return array The resulting primary navigation
 */
function block_myprogress_question_bank_navigation(array $nodes): array {
    global $CFG, $FULLME;

    $paths = [
        '/blocks/myprogress/admin-herbology-question-bank.php' => 'NCBAHM Herb Question Bank',
        '/blocks/myprogress/admin-foundations-question-bank.php' => 'NCBAHM Foundations Question Bank',
    ];
    $banklabels = array_values($paths);
    $banklabels[] = 'NCBAHM Question Bank';

    $oldposition = null;
    $filter = static function (array $items, bool $toplevel = false) use (&$filter, &$oldposition, $banklabels): array {
        $visible = [];
        foreach ($items as $item) {
            $properties = (array)$item;
            $text = trim(strip_tags((string)($properties['text'] ?? '')));
            $url = $properties['url'] ?? null;
            $path = $url instanceof moodle_url ? $url->get_path(false) : parse_url((string)$url, PHP_URL_PATH);
            if (in_array($text, $banklabels, true)
                    || preg_match('~/blocks/myprogress/admin-(?:herbology|foundations)-question-bank\.php$~D', (string)$path)) {
                if ($toplevel) {
                    $oldposition ??= count($visible);
                }
                continue;
            }
            if (!empty($properties['children'])) {
                $properties['children'] = $filter($properties['children']);
                $properties['haschildren'] = !empty($properties['children']);
            }
            $visible[] = is_object($item) ? (object)$properties : $properties;
        }
        return $visible;
    };

    $nodes = $filter($nodes, true);
    if (!isloggedin() || isguestuser() || !has_capability('moodle/site:config', context_system::instance())) {
        return $nodes;
    }

    $activepath = parse_url($FULLME ?? '', PHP_URL_PATH);
    $links = [];
    foreach ($paths as $path => $text) {
        if (!is_file($CFG->dirroot . $path)) {
            continue;
        }
        $url = new moodle_url($path);
        $links[] = (object)[
            'text' => $text,
            'url' => $url->out(false),
            'isactive' => $url->get_path(false) === $activepath,
            'haschildren' => false,
            'children' => [],
        ];
    }

    if ($oldposition === null) {
        foreach ($nodes as $index => $item) {
            $text = trim(strip_tags((string)(((array)$item)['text'] ?? '')));
            if (in_array($text, ['Student Evaluations', 'Evaluaciones de estudiantes'], true)) {
                $oldposition = $index + 1;
                break;
            }
        }
    }
    array_splice($nodes, $oldposition ?? count($nodes), 0, $links);
    return $nodes;
}
