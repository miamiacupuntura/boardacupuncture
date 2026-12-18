<?php
// Connect the published Comprehensive Review card layout to the shared study links.

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/dashboard-study-actions.php');

/**
 * Attach the study actions only to the published Board cards.
 *
 * @param stdClass $content Dashboard block content.
 * @return stdClass
 */
function block_menu_extend_live_dashboard(stdClass $content): stdClass {
    global $DB;

    $html = $content->text ?? '';
    if (strpos($html, 'Smart Study Tools') === false || strpos($html, 'Comprehensive Review') === false
            || strpos($html, 'data-live-dashboard-study-actions') !== false) {
        return $content;
    }

    $courses = [];
    foreach (['exams' => 30, 'simulation' => 43] as $resource => $courseid) {
        if ($DB->record_exists('course', ['id' => $courseid, 'visible' => 1])) {
            $courses[$resource] = $courseid;
        }
    }
    $actions = [];
    foreach (['foundations', 'pointlocation', 'herbology', 'biomedicine', 'cleanneedle'] as $area) {
        [$labels, $urls] = block_menu_dashboard_study_links($area, $area === 'foundations' ? $courses : []);
        foreach ($labels as $key => $label) {
            $actions[$area][$key] = ['label' => $label, 'url' => isset($urls[$key]) ? $urls[$key]->out(false) : null];
        }
    }
    $stylesheet = new moodle_url('/study-guide/comparisons/herbology-quiz-origin.css', ['v' => 4]);
    $script = new moodle_url('/blocks/menu/live-dashboard-study-actions.js', ['v' => 5]);
    $content->text .= '<span hidden data-live-dashboard-study-actions="' . s(json_encode($actions)) . '"></span>'
        . '<link rel="stylesheet" href="' . $stylesheet->out() . '">'
        . '<script defer src="' . $script->out() . '"></script>';
    return $content;
}
