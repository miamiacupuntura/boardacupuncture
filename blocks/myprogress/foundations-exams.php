<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

$examparams = ['area' => 'foundations', 'view' => 'exams', 'lang' => $language];
$examsurl = new moodle_url($route, $examparams);
$languageurl = new moodle_url($route, array_replace($examparams, ['lang' => $spanish ? 'en' : 'es']));
$libraryurl->set_anchor('foundations-exams');

$modes = [];
foreach ($examgroup['links'] as [$label, $description, $url]) {
    $mode = $url->get_param('mode');
    if ($mode !== null) {
        $modes[$mode] = [$label, $description, $url];
    }
}
$mode = optional_param('mode', '', PARAM_ALPHA);
$selected = $modes[$mode] ?? null;
$title = $selected[0] ?? $examgroup['title'];
$emptystatus = $spanish ? 'Aún no hay exámenes publicados en esta modalidad.'
    : 'No exams are published for this format yet.';
if ($selected) {
    $examparams['mode'] = $mode;
    $languageurl->param('mode', $mode);
}

$PAGE->set_url(new moodle_url($route, $examparams));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title($title);
$PAGE->set_heading($title);
echo $OUTPUT->header();
?>
<style>
.foundations-exams{max-width:900px;margin:0 auto;padding:24px 0;color:#132e46}
.foundations-exams__nav{display:flex;flex-wrap:wrap;justify-content:space-between;gap:12px;margin-bottom:14px}
.foundations-exams__nav a{padding:6px 12px;border:1px solid #b9ccdd;border-radius:7px;background:#fff;font-weight:600}
.foundations-exams__nav a[hreflang]{margin-inline-start:auto;border-radius:999px;border-color:#f47f2a;color:#93410b}
.foundations-exams__panel{padding:18px;border:1px solid #c5d6e6;border-radius:12px;background:#fff;box-shadow:0 3px 14px #132e460d}
.foundations-exams__panel h2{font-size:1.35rem;margin:0 0 12px}
.foundations-exams__panel p{margin:0}
.foundations-exams__panel .foundations-exams__empty{margin-top:10px;color:#48637a;font-size:.9rem}
.foundations-exams__formats{display:grid;gap:10px;margin:0;padding:0;list-style:none}
.foundations-exams__formats li{display:flex;min-width:0}
.foundations-exams__card{display:block;width:100%;padding:12px 14px;border:1px solid #c5d6e6;border-top:3px solid #2463cf;border-radius:8px;background:#f5f8fa;color:inherit}
.foundations-exams__card--adaptive{background:#edf8f5;border-top-color:#087d75}
.foundations-exams__card:hover{background:#eaf2fc;color:#123d77;text-decoration:none}
.foundations-exams__card--adaptive:hover{background:#e0f3ed;color:#075d56}
.foundations-exams__card h3{display:flex;justify-content:space-between;gap:10px;font-size:1rem;margin:0 0 6px}
.foundations-exams a:focus-visible{outline:2px solid #185cca;outline-offset:3px}
@media(min-width:700px){.foundations-exams__formats{grid-template-columns:repeat(3,minmax(0,1fr))}}
</style>
<section class="foundations-exams" lang="<?php echo s($language); ?>" aria-labelledby="foundations-exams-title">
    <nav class="foundations-exams__nav" aria-label="<?php echo $spanish ? 'Navegación' : 'Navigation'; ?>">
        <?php if ($selected): ?>
            <a href="<?php echo $examsurl->out(); ?>"><?php echo $spanish ? '← Todos los exámenes' : '← All Exams'; ?></a>
        <?php endif; ?>
        <a href="<?php echo $libraryurl->out(); ?>"><?php echo $spanish ? '← Guía de estudio' : '← Study Guide'; ?></a>
        <a href="<?php echo $languageurl->out(); ?>" hreflang="<?php echo $spanish ? 'en' : 'es'; ?>"
           lang="<?php echo $spanish ? 'en' : 'es'; ?>"><?php echo $spanish ? 'English' : 'Español'; ?></a>
    </nav>
    <div class="foundations-exams__panel">
        <h2 id="foundations-exams-title"><?php
            echo s($selected ? $title : ($spanish ? 'Elige una modalidad de examen' : 'Choose an exam format')); ?></h2>
        <?php if ($selected): ?>
            <p><?php echo s($selected[1]); ?></p>
            <p class="foundations-exams__empty"><?php echo s($emptystatus); ?></p>
        <?php else: ?>
            <ul class="foundations-exams__formats">
                <?php foreach ($modes as $id => [$label, $description, $url]): ?>
                    <li>
                        <a class="foundations-exams__card<?php echo $id === 'adaptive' ? ' foundations-exams__card--adaptive' : ''; ?>"
                           href="<?php echo $url->out(); ?>">
                            <h3><?php echo s($label); ?> <span aria-hidden="true">›</span></h3>
                            <p><?php echo s($description); ?></p>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="foundations-exams__empty"><?php
                echo $spanish ? 'Aún no hay exámenes publicados.' : 'No exams are published yet.'; ?></p>
        <?php endif; ?>
    </div>
</section>
<?php
echo $OUTPUT->footer();
