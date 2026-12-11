<?php
// Topic links to the existing Foundations exam history.

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/course/lib.php');

$course = get_course(30);
require_login($course);

$spanish = preg_match('/^es(?:[_-]|$)/i', current_language()) === 1;
$title = $spanish ? 'Historial de exámenes de Foundations' : 'Foundations Exam History';
$PAGE->set_url(new moodle_url('/blocks/menu/foundations-exam-history.php'));
$PAGE->set_context(context_course::instance($course->id));
$PAGE->set_pagelayout('standard');
$PAGE->set_title($title);
$PAGE->set_heading($title);

$modinfo = get_fast_modinfo($course);
$sectionswithexams = [];
foreach ($modinfo->get_instances_of('scorm') as $cm) {
    if ($cm->uservisible) {
        $sectionswithexams[$cm->section] = true;
    }
}
$topics = [];
foreach ($modinfo->get_section_info_all() as $section) {
    if ($section->uservisible && isset($sectionswithexams[$section->id])) {
        $topics[] = [$section, new moodle_url('/mod/scorm/examhistory/', [
            'courseid' => $course->id,
            'sectionid' => $section->id,
        ])];
    }
}

echo $OUTPUT->header();
?>
<main class="container py-4">
    <a href="<?php echo (new moodle_url('/my/'))->out(); ?>">← <?php echo $spanish ? 'Panel principal' : 'Dashboard'; ?></a>
    <h2 class="mt-3"><?php echo s($title); ?></h2>
    <?php if ($topics): ?>
        <ul class="list-group mt-3">
            <?php foreach ($topics as [$section, $url]): ?>
                <li class="list-group-item">
                    <a href="<?php echo $url->out(); ?>"><?php echo get_section_name($course, $section); ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p><?php echo $spanish ? 'Todavía no hay exámenes disponibles.' : 'No exams are available yet.'; ?></p>
    <?php endif; ?>
</main>
<?php
echo $OUTPUT->footer();
