<?php
// Study shortcuts for the five Board dashboard cards.

defined('MOODLE_INTERNAL') || die();

/**
 * Configure the common study controls for a Board dashboard card.
 *
 * @param string $area The Board area identifier.
 * @param array $courses Visible Moodle course IDs, indexed by resource.
 * @return array Labels and URLs indexed by resource.
 */
function block_menu_dashboard_study_links(string $area, array $courses): array {
    $guidepath = '/blocks/myprogress/study-guide.php';
    $guideparams = ['area' => $area];
    $spanish = preg_match('/^es(?:[_-]|$)/i', current_language()) === 1;
    $labels = [
        'guide' => 'Dash Board',
        'lecture' => $spanish ? 'Lección' : 'Lecture',
        'comparison' => $spanish ? 'Comparación' : 'Comparison',
        'summary' => $spanish ? 'Resumen' : 'Summary',
        'practice' => 'Flash Card',
        'quiz' => 'Quiz',
        'exams' => $spanish ? 'Examen clásico' : 'Classic Exam',
        'mock' => 'Mock Exam',
        'simulation' => $spanish ? 'Examen de simulación' : 'Simulation Exam',
        'history' => 'Exam History',
        'audio' => 'Audio Review',
        'score' => 'My Study Score',
        'tools' => 'Smart Study Tools',
    ];
    $urls = ['guide' => new moodle_url($guidepath, $guideparams)];
    foreach (['lecture', 'comparison', 'summary'] as $section) {
        $urls[$section] = new moodle_url($guidepath, $guideparams + ['view' => 'library'], 'board-' . $section);
    }
    foreach (['exams', 'simulation'] as $resource) {
        if (!empty($courses[$resource])) {
            $urls[$resource] = new moodle_url('/course/view.php', ['id' => $courses[$resource]]);
        }
    }

    if ($area === 'foundations') {
        $urls['practice'] = new moodle_url($guidepath, $guideparams + ['view' => 'practice']);
        $urls['quiz'] = new moodle_url($guidepath, $guideparams + ['view' => 'quiz']);
        $urls['mock'] = new moodle_url('/study-guide/foundations/case-histories' . ($spanish ? '-es' : '') . '.html');
        $urls['tools'] = new moodle_url($guidepath, $guideparams + ['view' => 'zangfutips']);
        if (!empty($courses['exams'])) {
            $urls['history'] = new moodle_url('/blocks/menu/foundations-exam-history.php');
        }
    }
    if ($area === 'pointlocation') {
        $urls['practice'] = new moodle_url($guidepath, $guideparams, 'module-library-practice');
        $urls['tools'] = new moodle_url('/blocks/myprogress/point-location-reference.php');
    }
    if ($area === 'herbology') {
        $urls['practice'] = new moodle_url('/study-guide/comparisons/herb-comparison-bank' . ($spanish ? '-es' : '') . '.html',
            ['mode' => 'flashcards']);
        foreach (['audio' => 'herbology-audio-review.php', 'score' => 'study-score.php'] as $resource => $file) {
            if (is_readable(__DIR__ . '/../myprogress/' . $file)) {
                $urls[$resource] = new moodle_url('/blocks/myprogress/' . $file);
            }
        }
    }

    return [$labels, $urls];
}

/**
 * Render the dashboard controls in the repository's Board layout.
 *
 * @param string $area The Board area identifier.
 * @param string $subject The visible name of the Board.
 * @param array $courses Visible Moodle course IDs, indexed by resource.
 * @return string
 */
function block_menu_dashboard_study_actions(string $area, string $subject, array $courses): string {
    [$labels, $urls] = block_menu_dashboard_study_links($area, $courses);
    $html = '<nav class="board-hub__study-actions" aria-label="' . s($subject . ' study actions') . '">';
    foreach ($labels as $id => $label) {
        $class = 'board-hub__action board-hub__action--' . $id;
        if ($id === 'guide') {
            $class .= ' study-guide-dashboard-link';
        }
        $attributes = '';
        if (in_array($id, ['lecture', 'comparison', 'summary'], true)) {
            $class .= ' board-hub__action--guide';
            $attributes = ' data-board-section-shortcut="' . $id . '"';
        }
        if (isset($urls[$id])) {
            $html .= '<a class="' . $class . '"' . $attributes . ' href="' . $urls[$id]->out() . '">' . s($label) . '</a>';
        } else {
            $html .= '<button type="button" class="' . $class . ' board-hub__action--pending" disabled>' . s($label) . '</button>';
        }
    }
    return $html . '</nav>';
}
