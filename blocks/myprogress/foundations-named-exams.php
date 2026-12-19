<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

$namedexamurl = new moodle_url($pageurl, $namedproject ? ['namedproject' => $namedcode] : [], 'foundations-named-exams');
$publishednamedexam = $namedproject ? ($clinicalpublished[$namedcode] ?? null) : null;
if ($namedproject && !$publishednamedexam) {
    $publishednamedexam = block_myprogress_foundations_published_cases($directory, 'exams')[$namedcode] ?? null;
}
?>
<section class="fom-bank__panel fom-bank__builder" id="foundations-named-exams" aria-labelledby="foundations-named-exam-title">
    <h3 id="foundations-named-exam-title"><?php echo s($copy('Named exams', 'Exámenes con nombre')); ?></h3>
    <form class="fom-bank__question fom-bank__form" method="post" action="<?php echo $namedexamurl->out(); ?>">
        <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
        <label class="fom-bank__field">
            <?php echo s($copy('Exam name', 'Nombre del examen')); ?>
            <input name="examname" required maxlength="100">
        </label>
        <button type="submit" name="action" value="createnamedexam"><?php echo s($copy('Create exam', 'Crear examen')); ?></button>
    </form>
    <?php if ($namedprojects): ?>
        <nav class="fom-bank__card-actions" aria-label="<?php echo s($copy('Named exams', 'Exámenes con nombre')); ?>">
            <?php foreach ($namedprojects as $projectcode => $project): ?>
                <a href="<?php echo (new moodle_url($pageurl, ['namedproject' => $projectcode], 'foundations-named-exams'))->out(); ?>"<?php
                    echo $projectcode === $namedcode ? ' aria-current="page"' : ''; ?>><?php echo s($project['name']); ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
    <?php if ($namedproject): ?>
        <article class="fom-bank__question">
            <h4><?php echo s($namedproject['name']); ?></h4>
            <?php if ($publishednamedexam): ?>
                <?php $clinicaldestination = $publishednamedexam['destination'] === 'clinical'; ?>
                <p><?php echo s($clinicaldestination
                    ? $copy('Published in Quiz → Clinical Cases', 'Publicado en Quiz → Casos clínicos')
                    : $copy('Published in Classic Exam', 'Publicado en Examen clásico')); ?></p>
                <a href="<?php echo (new moodle_url('/blocks/myprogress/foundations-exam-one.php', [
                    $clinicaldestination ? 'case' : 'named' => $namedcode, 'lang' => $lang,
                ]))->out(); ?>"><?php echo s($copy('Open exam', 'Abrir examen')); ?></a>
            <?php else: ?>
                <?php if ($namedproject['items']): ?>
                    <ol>
                        <?php foreach ($namedproject['items'] as $questionid): ?>
                            <li>
                                <?php echo s($allquestions[$questionid][$lang]['prompt'] ?? $questionid); ?>
                                <form class="fom-bank__card-actions" method="post" action="<?php echo $namedexamurl->out(); ?>">
                                    <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                                    <input type="hidden" name="sourcequestion" value="<?php echo s($questionid); ?>">
                                    <button type="submit" name="action" value="removenamedquestion"><?php
                                        echo s($copy('Remove', 'Quitar')); ?></button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
                <a href="<?php echo $readallquestionsurl->out(); ?>"><?php echo s($copy('Choose questions', 'Elegir preguntas')); ?></a>
                <form class="fom-bank__form mt-3" method="post" action="<?php echo $namedexamurl->out(); ?>">
                    <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                    <label class="fom-bank__field">
                        <?php echo s($copy('Publish in', 'Publicar en')); ?>
                        <select name="namedestination" required>
                            <option value=""><?php echo s($copy('Choose a destination', 'Elige una sección')); ?></option>
                            <option value="clinical"><?php echo s($copy('Quiz → Clinical Cases', 'Quiz → Casos clínicos')); ?></option>
                            <option value="exams"><?php echo s($copy('Classic Exam', 'Examen clásico')); ?></option>
                        </select>
                    </label>
                    <button type="submit" name="action" value="publishnamedexam"<?php echo $namedproject['items'] ? '' : ' disabled'; ?>>
                        <?php echo s($copy('Publish exam', 'Publicar examen')); ?></button>
                </form>
            <?php endif; ?>
        </article>
    <?php endif; ?>
</section>
