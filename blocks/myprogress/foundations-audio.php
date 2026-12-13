<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

$audioparams = ['area' => 'foundations', 'view' => 'audio', 'lang' => $language];
$audiourl = new moodle_url($route, $audioparams);
$libraryurl->set_anchor($audiogroup['id']);

$categories = [];
foreach ($audiogroup['links'] as [$label, , $url]) {
    $categories[$url->get_param('section')] = [$label, $url];
}
$section = optional_param('section', '', PARAM_ALPHA);
$selected = $categories[$section] ?? null;
$title = $selected[0] ?? $audiogroup['title'];
if ($selected) {
    $audioparams['section'] = $section;
}
$languageurl = new moodle_url($route, array_replace($audioparams, ['lang' => $spanish ? 'en' : 'es']));

$PAGE->set_url(new moodle_url($route, $audioparams));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title($title);
$PAGE->set_heading($audiogroup['title']);
echo $OUTPUT->header();
?>
<style>
.foundations-audio{max-width:900px;margin:0 auto;padding:24px 0;color:#17364a}
.foundations-audio__nav{display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;margin-bottom:14px}
.foundations-audio__nav a{padding:6px 12px;border:1px solid #b9ccdd;border-radius:7px;background:#fff;font-weight:600}
.foundations-audio__nav a[hreflang]{margin-inline-start:auto;border-radius:999px;border-color:#f47f2a;color:#93410b}
.foundations-audio__panel{padding:18px;border:1px solid #bfd4df;border-top:4px solid #087d75;border-radius:12px;background:#fff}
.foundations-audio__panel h2{font-size:1.35rem;margin:0 0 12px}
.foundations-audio__status{margin:0;color:#48637a}
.foundations-audio__categories{display:grid;gap:7px;margin:0;padding:0;list-style:none}
.foundations-audio__categories a{display:flex;justify-content:space-between;gap:10px;padding:9px 10px;border:1px solid #c9d8e1;border-radius:8px;background:#f5f8fa;color:inherit;font-weight:700}
.foundations-audio__categories a:hover{background:#eaf6f4;border-color:#087d75;color:#075d56;text-decoration:none}
.foundations-audio a:focus-visible{outline:2px solid #087d75;outline-offset:3px}
@media(min-width:700px){.foundations-audio__categories{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
<section class="foundations-audio" lang="<?php echo s($language); ?>" aria-labelledby="foundations-audio-title">
    <nav class="foundations-audio__nav" aria-label="<?php echo $spanish ? 'Navegación' : 'Navigation'; ?>">
        <?php if ($selected): ?>
            <a href="<?php echo $audiourl->out(); ?>"><?php
                echo $spanish ? '← Todos los repasos en audio' : '← All Audio Reviews'; ?></a>
        <?php endif; ?>
        <a href="<?php echo $libraryurl->out(); ?>"><?php echo $spanish ? '← Guía de estudio' : '← Study Guide'; ?></a>
        <a href="<?php echo $languageurl->out(); ?>" hreflang="<?php echo $spanish ? 'en' : 'es'; ?>"
           lang="<?php echo $spanish ? 'en' : 'es'; ?>"><?php echo $spanish ? 'English' : 'Español'; ?></a>
    </nav>
    <div class="foundations-audio__panel">
        <h2 id="foundations-audio-title"><?php
            echo s($selected ? $title : ($spanish ? 'Elige una categoría' : 'Choose a category')); ?></h2>
        <?php if ($selected): ?>
            <p class="foundations-audio__status"><?php
                echo $spanish ? 'Aún no hay audios publicados en esta categoría.'
                    : 'No audio reviews are published in this category yet.'; ?></p>
        <?php else: ?>
            <ul class="foundations-audio__categories">
                <?php foreach ($categories as [$label, $url]): ?>
                    <li><a href="<?php echo $url->out(); ?>"><?php echo s($label); ?> <span aria-hidden="true">›</span></a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
<?php
echo $OUTPUT->footer();
