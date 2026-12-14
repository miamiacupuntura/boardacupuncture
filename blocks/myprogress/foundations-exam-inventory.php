<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

$comparisongroups = [
    'domain' => [$copy('By domain', 'Por dominio'),
        $domains + ['total' => $copy('Total approved', 'Total aprobadas'), 'pending' => $copy('Pending', 'Pendientes')],
        'domainfilter', $quotas + ['total' => $examtotal]],
    'method' => [$copy('By assessment method', 'Por método de evaluación'),
        $methods + ['pulse' => $copy('Of palpation · Pulse', 'De palpación · Pulso')], 'methodfilter', $methodtargets],
    'outline' => [$copy('By NCBAHM topic and skill', 'Por tema y destreza del NCBAHM'), $alloutlineareas, 'outlinefilter', []],
    'topic' => [$copy('By exam topic', 'Por tópico del examen'), $topics, 'topicfilter', []],
    'chapter' => [$copy('By Maciocia chapter', 'Por capítulo de Maciocia'), $chapters, 'chapterfilter', []],
];
$comparisoncounts = [];
foreach ($examnumbers as $comparisonnumber) {
    $questions = $comparisonquestions[$comparisonnumber] ?? [];
    $examcoverage = ['domain' => ['total' => count($questions), 'pending' => max(0, $examtotal - count($questions))]];
    foreach ($questions as $question) {
        $groupcodes = [
            'domain' => $question['domain'],
            'method' => $assessmentbucket($question),
            'outline' => $outlinearea($question),
            'topic' => $question['category'] ?? '',
            'chapter' => block_myprogress_foundations_question_chapter($question, $candidates),
        ];
        foreach ($groupcodes as $group => $code) {
            if ($code !== '') {
                $examcoverage[$group][$code] = ($examcoverage[$group][$code] ?? 0) + 1;
            }
        }
    }
    $examcoverage['method']['palpation'] = ($examcoverage['method']['palpation'] ?? 0) + ($examcoverage['method']['pulse'] ?? 0);
    $comparisoncounts[$comparisonnumber] = $examcoverage;
}
?>
<section class="fom-bank__panel fom-bank__builder" aria-labelledby="foundations-inventory-comparison">
    <h3 id="foundations-inventory-comparison"><?php echo s($copy('Inventory across all exams', 'Inventario de todos los exámenes')); ?></h3>
    <?php foreach ($comparisongroups as $group => [$heading, $labels, $filtername, $targets]): ?>
        <details<?php echo $group === 'domain' ? ' open' : ''; ?>>
            <summary><?php echo s($heading); ?></summary>
            <div class="fom-bank__inventory" role="region" tabindex="0" aria-label="<?php echo s($heading); ?>">
                <table class="fom-bank__comparison">
                    <thead>
                        <tr>
                            <th scope="col"><?php echo s($copy('Coverage', 'Cobertura')); ?></th>
                            <?php foreach ($examnumbers as $comparisonnumber): ?>
                                <?php $comparisonurl = new moodle_url($route,
                                    ['lang' => $lang, 'panel' => 'exam', 'exam' => $comparisonnumber], 'foundations-exam-title'); ?>
                                <th scope="col"><a href="<?php echo $comparisonurl->out(); ?>"<?php
                                    echo $comparisonnumber === $examnumber ? ' aria-current="true"' : ''; ?>><?php
                                    echo s($copy("Exam $comparisonnumber", "Examen $comparisonnumber")); ?></a></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($labels as $code => $label): ?>
                            <tr>
                                <th scope="row"><?php echo s($label); ?></th>
                                <?php foreach ($examnumbers as $comparisonnumber): ?>
                                    <?php
                                    $quantity = $comparisoncounts[$comparisonnumber][$group][$code] ?? 0;
                                    $value = isset($targets[$code]) ? "$quantity / {$targets[$code]}" : (string)$quantity;
                                    $params = ['lang' => $lang, 'panel' => 'exam', 'exam' => $comparisonnumber];
                                    if ($code !== 'total') {
                                        $params[$filtername] = $code;
                                    }
                                    ?>
                                    <td class="<?php echo $comparisonnumber === $examnumber ? 'fom-bank__quota' : ''; ?>">
                                        <?php if ($quantity > 0 && $code !== 'pending'): ?>
                                            <a href="<?php echo (new moodle_url($route, $params, 'foundations-exam-questions'))->out(); ?>"><?php
                                                echo s($value); ?></a>
                                        <?php else: ?>
                                            <?php echo s($value); ?>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </details>
    <?php endforeach; ?>
</section>
