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
    $spanish = preg_match('/^es(?:[_-]|$)/i', current_language()) === 1;
    $languageparams = $spanish ? ['lang' => 'es'] : [];
    $guideparams = ['area' => $area] + $languageparams;
    $dashboardparams = ['level' => 'board', 'boardarea' => $area] + $languageparams;
    $cardid = 'board-level-' . $area;
    $returnurl = static fn(string $section): string =>
        (new moodle_url('/my/', $dashboardparams + ['boardsection' => $section], $cardid))->out(false);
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
            $urls[$resource] = new moodle_url('/course/view.php', [
                'id' => $courses[$resource], 'quizreturn' => $returnurl($resource),
            ] + $languageparams);
        }
    }

    if ($area === 'foundations') {
        $urls['lecture'] = new moodle_url($guidepath, $guideparams + [
            'view' => 'introduction', 'quizreturn' => $returnurl('lecture'),
        ]);
        $urls['comparison'] = new moodle_url($guidepath, $guideparams + [
            'view' => 'comparison', 'quizreturn' => $returnurl('comparison'),
        ]);
        $urls['summary'] = new moodle_url($guidepath, $guideparams + [
            'view' => 'secondary', 'quizreturn' => $returnurl('summary'),
        ]);
        foreach (['practice', 'quiz', 'mock', 'exams'] as $view) {
            $urls[$view] = new moodle_url($guidepath, $guideparams + [
                'view' => $view, 'quizreturn' => $returnurl($view),
            ]);
        }
        $urls['simulation'] ??= new moodle_url($guidepath, $guideparams + [
            'view' => 'simulation', 'quizreturn' => $returnurl('simulation'),
        ]);
        $urls['tools'] = new moodle_url($guidepath, $guideparams + ['view' => 'zangfutips']);
        if (!empty($courses['exams'])) {
            $urls['history'] = new moodle_url('/blocks/menu/foundations-exam-history.php');
        }
    }
    if (in_array($area, ['pointlocation', 'biomedicine', 'cleanneedle'], true)) {
        foreach (['practice', 'quiz', 'mock'] as $section) {
            $urls[$section] = new moodle_url($guidepath, $guideparams, 'module-library-' . $section);
        }
    }
    if ($area === 'pointlocation') {
        $urls['tools'] = new moodle_url('/blocks/myprogress/point-location-reference.php');
    }
    if ($area === 'herbology') {
        $urls['practice'] = new moodle_url('/study-guide/comparisons/herb-comparison-bank' . ($spanish ? '-es' : '') . '.html',
            ['mode' => 'flashcards', 'quizreturn' => $returnurl('practice')]);
        foreach (['quiz', 'mock', 'exams', 'simulation'] as $track) {
            $urls[$track] ??= new moodle_url('/blocks/menu/herbology-board.php', [
                'track' => $track, 'quizreturn' => $returnurl($track),
            ] + $languageparams);
        }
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
    $html = '<nav class="board-hub__study-actions" id="board-level-' . s($area)
        . '" aria-label="' . s($subject . ' study actions') . '">';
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
