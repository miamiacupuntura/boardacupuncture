<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

$attempts = block_myprogress_foundations_attempt_history((int)$USER->id, $simulation ? 'simulation' : 'exams');
$casetitles = [];
if (!$simulation && is_readable(__DIR__ . '/foundations-clinical-lib.php')) {
    require_once(__DIR__ . '/foundations-clinical-lib.php');
    $publishedpath = $CFG->dataroot . '/foundations-question-drafts';
    $casetitles = array_map(static fn(array $case): array => $case['title'],
        block_myprogress_foundations_published_cases($publishedpath)
        + block_myprogress_foundations_published_cases($publishedpath, 'exams'));
}
?>
<section class="foundations-exams__history" aria-labelledby="foundations-student-exam-history">
    <h3 id="foundations-student-exam-history"><?php echo $simulation
        ? ($spanish ? 'Historial de simulaciones' : 'Simulation history')
        : ($spanish ? 'Historial de exámenes' : 'Exam history'); ?></h3>
    <?php if (!$attempts): ?>
        <p><?php echo $spanish ? 'Los intentos aparecerán aquí cuando empieces a responder.' : 'Your attempts will appear here once you start answering.'; ?></p>
    <?php else: ?>
        <div class="foundations-exams__table" tabindex="0" role="region" aria-labelledby="foundations-student-exam-history">
            <table>
                <caption><?php echo $spanish ? 'Últimos 10 intentos' : 'Last 10 attempts'; ?></caption>
                <thead><tr>
                    <th scope="col"><?php echo $spanish ? 'Fecha y hora' : 'Date and time'; ?></th>
                    <th scope="col"><?php echo $spanish ? 'Examen' : 'Exam'; ?></th>
                    <th scope="col"><?php echo $spanish ? 'Puntuación' : 'Score'; ?></th>
                    <th scope="col"><?php echo $spanish ? 'Estado' : 'Status'; ?></th>
                    <th scope="col"><?php echo $spanish ? 'Duración' : 'Duration'; ?></th>
                </tr></thead>
                <tbody>
                    <?php foreach ($attempts as $entry): ?>
                        <?php
                        $duration = max(0, (int)$entry->lastactivity - (int)$entry->timestarted);
                        $percent = $entry->total ? round(100 * $entry->score / $entry->total, 1) : 0;
                        $number = (int)$entry->examnumber;
                        $label = match ($entry->mode) {
                            'clinical' => $casetitles[$entry->casecode][$language] ?? ($spanish ? 'Caso clínico' : 'Clinical case'),
                            'named' => $casetitles[$entry->casecode][$language] ?? ($spanish ? 'Examen de Foundations' : 'Foundations exam'),
                            'adaptive' => $spanish ? "Examen $number · Adaptativo" : "Exam $number · Adaptive",
                            default => $spanish ? "Examen $number · Lineal" : "Exam $number · Linear",
                        };
                        ?>
                        <tr>
                            <td><?php echo s(userdate((int)$entry->timestarted, get_string('strftimedatetimeshort', 'langconfig'))); ?></td>
                            <th scope="row"><?php echo s($label); ?></th>
                            <td><?php echo (int)$entry->score . '/' . (int)$entry->total . " · $percent%"; ?></td>
                            <td><?php echo $entry->timecompleted ? ($spanish ? 'Completado' : 'Completed')
                                : ($spanish ? 'Incompleto' : 'Incomplete'); ?></td>
                            <td><?php echo intdiv($duration, 60) ? intdiv($duration, 60) . ' min ' : ''; ?><?php echo $duration % 60; ?> s</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
