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

    $examcourses = [
        'foundations' => ['exams' => 30, 'simulation' => 43],
        'pointlocation' => ['exams' => 34, 'simulation' => 40],
        'herbology' => ['simulation' => 41],
        'biomedicine' => ['exams' => 36, 'simulation' => 42],
        'cleanneedle' => ['exams' => 113, 'simulation' => 118],
    ];
    $actions = [];
    foreach ($examcourses as $area => $courseids) {
        $courses = [];
        foreach ($courseids as $resource => $courseid) {
            $course = $DB->get_record('course', ['id' => $courseid, 'visible' => 1]);
            if ($course && can_access_course($course, null, '', true)) {
                $courses[$resource] = $courseid;
            }
        }
        [$labels, $urls] = block_menu_dashboard_study_links($area, $courses);
        foreach ($labels as $key => $label) {
            $actions[$area][$key] = ['label' => $label, 'url' => isset($urls[$key]) ? $urls[$key]->out(false) : null];
        }
    }
    $script = new moodle_url('/blocks/menu/live-dashboard-study-actions.js', ['v' => 13]);
    $content->text .= '<span hidden data-live-dashboard-study-actions="' . s(json_encode($actions)) . '"></span>'
        . '<script defer src="' . $script->out() . '"></script>';
    return $content;
}
